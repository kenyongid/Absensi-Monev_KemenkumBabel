<?php

namespace App\Support;

use App\Models\Administration;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\MonevActivity;
use App\Models\RecapRequest;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class EmployeeAccountDeletion
{
    // AWAL Penghapusan akun dan data miliknya
    public function delete(int $userId, string $username, int $actorId): bool
    {
        abort_if($actorId === $userId, 403, 'Akun Admin yang sedang digunakan tidak dapat dihapus.');

        $files = DB::transaction(function () use ($userId, $username, $actorId) {
            // Kunci kedua akun dengan urutan yang sama agar dua Admin tidak saling menghapus.
            $accounts = User::whereKey([$actorId, $userId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $accounts->get($actorId);
            abort_unless($actor?->role === 'admin' && !$actor->disabled_at, 403);
            $user = $accounts->get($userId);
            abort_unless($user, 404);
            if ($username !== $user->username) {
                throw ValidationException::withMessages([
                    'username_confirmation' => 'Username konfirmasi tidak cocok dengan akun yang dipilih.',
                ]);
            }

            $files = $this->accountFiles($user);
            // Simpan nama pemberi persetujuan pada surat lama yang masih memakai relasi akun.
            Administration::where('approver_id', $userId)->where('user_id', '!=', $userId)
                ->where('status', 'approved')->whereNull('signer_name')->update(['signer_name' => $user->name]);
            $user->tokens()->delete();
            // Foreign key menghapus data milik akun. Event User mencabut tautan reset sandi.
            $user->delete();

            return $files;
        }, 3);

        Log::notice('account.deleted', ['actor_id' => $actorId, 'user_id' => $userId]);

        // Bersihkan berkas setelah transaksi selesai agar kegagalan database tidak menghilangkan foto.
        try {
            $unused = $this->withoutSharedFiles($files);
            if (Storage::disk('employee-files')->delete($unused->all())) {
                return true;
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        Log::warning('account.deleted_files_remaining', ['user_id' => $userId, 'files' => ($unused ?? $files)->all()]);

        return false;
    }
    // AKHIR Penghapusan akun dan data miliknya

    // AWAL Inventaris dan pemeriksaan berkas privat yang masih direferensikan
    private function accountFiles(User $user): Collection
    {
        $attendanceFiles = $user->attendances()->select(['check_in_photo', 'check_out_photo', 'activity_photos'])
            ->cursor()->flatMap(fn (Attendance $record) => [
                $record->check_in_photo, $record->check_out_photo, ...(array) $record->activity_photos,
            ]);
        $monevFiles = $user->monevActivities()->select('photos')->cursor()
            ->flatMap(fn (MonevActivity $record) => (array) $record->photos);

        return Employee::where('user_id', $user->id)->pluck('photo')
            ->concat($user->administrations()->pluck('attachment'))
            ->concat($attendanceFiles)->concat($monevFiles)
            ->push($user->supervisor_signature_path)
            ->filter(fn ($path) => is_string($path) && preg_match(
                '~\A(users-image|attendance_checkin|attendance_checkout|monev_activity_photos|leave_attachments|supervisor-signatures)/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp|pdf)\z~i',
                $path,
            ))->unique()->values();
    }

    private function withoutSharedFiles(Collection $files): Collection
    {
        foreach ($files->chunk(250) as $batch) {
            $referenced = Employee::whereIn('photo', $batch)->pluck('photo')
                ->concat(Administration::whereIn('attachment', $batch)->pluck('attachment'))
                ->concat(Attendance::whereIn('check_in_photo', $batch)->pluck('check_in_photo'))
                ->concat(Attendance::whereIn('check_out_photo', $batch)->pluck('check_out_photo'));
            $files = $files->diff($referenced);
        }

        $signatures = $files->filter(fn ($path) => str_starts_with($path, 'supervisor-signatures/'));
        if ($signatures->isNotEmpty()) {
            $referenced = User::whereIn('supervisor_signature_path', $signatures)->pluck('supervisor_signature_path')
                ->concat(Administration::whereIn('signer_signature_path', $signatures)->pluck('signer_signature_path'))
                ->concat(RecapRequest::whereIn('signer_signature_path', $signatures)->pluck('signer_signature_path'));
            $files = $files->diff($referenced);
        }

        $activityFiles = $files->filter(fn ($path) => str_starts_with($path, 'monev_activity_photos/'))->flip();
        if ($activityFiles->isEmpty()) {
            return $files;
        }

        $legacyPhotos = Attendance::select(['id', 'activity_photos'])->whereNotNull('activity_photos')->lazyById()
            ->flatMap(fn (Attendance $row) => (array) $row->activity_photos);
        $currentPhotos = MonevActivity::select(['id', 'photos'])->whereNotNull('photos')->lazyById()
            ->flatMap(fn (MonevActivity $row) => (array) $row->photos);
        $referenced = $currentPhotos->concat($legacyPhotos)
            ->filter(fn ($path) => is_string($path) && $activityFiles->has($path));

        return $files->diff($referenced->all());
    }
    // AKHIR Inventaris dan pemeriksaan berkas privat yang masih direferensikan
}
