<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    // AWAL Baca dan ubah profil sendiri
    // Simpan perubahan profil sesuai identitas pengguna yang sedang masuk.
    /**
     * Show the form for editing the specified resource.
     */
    public function show()
    {
        $user = auth()->user()->load('employee.role');
        return view('users.show', [
            'title' => 'Profil Saya',
            'active' => 'users',
            'user' => $user,
        ]);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $account = $request->user();
        $employee = $account->employee;

        $validated = $request->validate([
            'role' => 'prohibited',
            'system_role' => 'prohibited',
            'role_id' => 'prohibited',
            'name' => 'sometimes|required|string|max:255',
            'work_email' => ['nullable', 'email', 'max:255', Rule::unique('employees')->ignore($employee?->id)],
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'bio' => 'nullable|string|max:1000',
            'birth_date' => 'nullable|date|before_or_equal:today',
            'phone_number' => 'nullable|string|max:15',
            'telegram_link' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'education' => 'nullable|string|max:255',
        ], [
            'photo.uploaded' => 'Foto gagal diunggah. Pilih file JPG, PNG, atau WebP hingga 5 MB.',
            'photo.image' => 'Pilih file foto yang valid.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $profile = Arr::except($validated, ['name', 'photo']);
        $newPhoto = null;
        if ($request->hasFile('photo')) {
            $newPhoto = $request->file('photo')->store('users-image', 'employee-files');
            if ($newPhoto === false) {
                throw ValidationException::withMessages(['photo' => 'Foto gagal ditulis ke penyimpanan.']);
            }
            $profile['photo'] = $newPhoto;
        }

        try {
            $previousPhoto = DB::transaction(function () use ($account, $profile, $validated) {
                $current = User::lockForUpdate()->findOrFail($account->id);
                $employee = $current->employee()->lockForUpdate()->first();
                $previousPhoto = $employee?->photo;

                if ($profile) {
                    $employee ??= $current->employee()->make();
                    $employee->fill($profile)->save();
                }

                if (isset($validated['name'])) {
                    $current->update(['name' => $validated['name']]);
                }

                return $previousPhoto;
            });
        } catch (\Throwable $exception) {
            if ($newPhoto) {
                Storage::disk('employee-files')->delete($newPhoto);
            }
            throw $exception;
        }

        if ($newPhoto && $previousPhoto) {
            Storage::disk('employee-files')->delete($previousPhoto);
        }

        return redirect()->route('users.profile')->with('profile_saved', 'Profil berhasil disimpan.');
    }
    // AKHIR Baca dan ubah profil sendiri

    // AWAL Ganti kata sandi dari profil
    // Validasi kata sandi saat ini sebelum menyimpan yang baru.
    public function updatePassword(Request $request)
    {
        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|max:72|confirmed',
            'role' => 'prohibited',
            'system_role' => 'prohibited',
            'role_id' => 'prohibited',
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini.',
            'password.required' => 'Masukkan kata sandi baru.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.max' => 'Kata sandi baru maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru harus sama.',
        ]);

        DB::transaction(function () use ($request, $validated) {
            $account = User::lockForUpdate()->findOrFail($request->user()->id);
            if (!Hash::check($validated['current_password'], $account->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Kata sandi saat ini salah.',
                ])->errorBag('passwordUpdate');
            }

            $account->update(['password' => $validated['password']]);
        });

        $request->session()->forget('password_hash_web');
        return redirect()->route('users.profile')->with('password_saved', 'Kata sandi berhasil diganti.');
    }
    // AKHIR Ganti kata sandi dari profil

}
