<?php

namespace App\Models;

use App\Support\WorkCalendar;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RecapRequest extends Model
{
    protected $fillable = [
        'user_id', 'year', 'month', 'status', 'reviewer_id', 'review_note',
        'signer_id', 'signer_name', 'signer_signature_path', 'signed_at', 'content_hash',
    ];
    protected $hidden = ['signer_signature_path', 'content_hash'];
    protected $casts = ['signed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForEmployees(Builder $query): Builder
    {
        return $query->whereHas('user', fn ($user) => $user->nonAsn());
    }

    public function matchesCurrentRecap(User $employee): bool
    {
        return $this->status === 'approved' && $this->content_hash === $this->recapFingerprint($employee);
    }

    public function signatureVersion(): string
    {
        return hash('sha256', serialize([
            $this->signed_at?->timestamp, $this->signer_id, $this->signer_signature_path, $this->content_hash,
        ]));
    }

    // Perubahan isi yang tercetak memerlukan persetujuan ulang.
    public function recapFingerprint(User $employee): string
    {
        $start = Carbon::create($this->year, $this->month, 1, 0, 0, 0, WorkCalendar::TIMEZONE);
        $end = $start->copy()->endOfMonth();
        $dates = [$start->toDateString(), $end->toDateString()];
        $attendance = Attendance::where('user_id', $employee->id)->whereBetween('date', $dates)
            ->orderBy('date')->orderBy('id')->get([
                'date', 'check_in_time', 'check_out_time', 'status', 'monev_activity', 'monev_obstacle', 'activity_photos',
            ]);
        $monev = MonevActivity::where('user_id', $employee->id)->whereBetween('date', $dates)
            ->orderBy('date')->orderBy('time')->orderBy('id')->get(['date', 'time', 'activity_description', 'obstacle', 'photos']);
        $profile = $employee->loadMissing('employee.role')->employee;

        return hash('sha256', serialize([
            $employee->name, $profile?->nik, $profile?->role?->name,
            WorkCalendar::holidays($start, $end)->keys()->all(),
            $attendance->map->getAttributes()->all(), $monev->map->getAttributes()->all(),
        ]));
    }
}
