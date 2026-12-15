<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const USERNAME_RULE = 'regex:/\A[a-z0-9][a-z0-9._-]{2,39}\z/';

    public static function availableUsername(string $email): string
    {
        $localPart = strtolower(explode('@', $email, 2)[0]);
        $base = trim(preg_replace('/[^a-z0-9._-]+/', '-', $localPart), '.-_');
        $base = strlen($base) >= 3 ? substr($base, 0, 40) : 'akun' . ($base ? '-' . $base : '');
        $username = $base;
        for ($number = 2; static::where('username', $username)->exists(); $number++) {
            $suffix = '-' . $number;
            $username = substr($base, 0, 40 - strlen($suffix)) . $suffix;
        }
        return $username;
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (!$user->username && Schema::hasColumn('users', 'username')) {
                $user->username = static::availableUsername($user->email);
            }
        });
        $revokeResetLinks = fn (User $user) => DB::connection($user->getConnectionName())
            ->table(config('auth.passwords.users.table'))
            ->whereIn('email', array_unique([$user->getOriginal('email') ?? $user->email, $user->email]))
            ->delete();

        static::created($revokeResetLinks);
        static::deleted($revokeResetLinks);
        static::updated(function (User $user) use ($revokeResetLinks) {
            if ($user->wasChanged(['email', 'password'])) {
                $revokeResetLinks($user);
            }
        });
    }

    public function requiresEmailOtp(): bool
    {
        return $this->role === 'admin' || ($this->role === 'supervisor' && config('auth.staff_email_verification'));
    }

    public function emailOtpSessionKey(): string
    {
        return hash_hmac('sha256', json_encode([$this->id, $this->role, $this->email, $this->password, $this->access_version]), (string) config('app.key'));
    }

    public const ATTENDANCE_MONITORS = ['admin', 'supervisor', 'outsourcing'];

    public function canMonitorAttendance(): bool
    {
        return in_array($this->role, self::ATTENDANCE_MONITORS, true);
    }

    public function canSubmitAttendance(): bool
    {
        return $this->role === 'user';
    }

    public function scopeNonAsn(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('role', 'user');
    }

    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $viewer, ?string $date = null, ?string $end = null): \Illuminate\Database\Eloquent\Builder
    {
        if ($viewer->role !== 'outsourcing') {
            return $query;
        }

        $companyId = $viewer->employee?->outsourcing_company_id;
        if ($companyId === null) {
            return $query->whereRaw('1 = 0');
        }
        if ($date !== null) {
            return $query->nonAsn()->whereExists(fn ($placement) => $placement->selectRaw('1')->from('outsourcing_placements')
                ->whereColumn('outsourcing_placements.user_id', 'users.id')->where('outsourcing_company_id', $companyId)
                ->where('starts_on', '<=', $end ?? $date)->where(fn ($q) => $q->whereNull('ends_before')->orWhere('ends_before', '>', $date)));
        }

        return $query->nonAsn()->whereHas('employee', fn ($employee) => $employee->where('outsourcing_company_id', $companyId));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name', 
        'username',
        'email', 
        'password', 
        'role'
    ];    

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'supervisor_signature_path',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }
    public function administrations()
    {
        return $this->hasMany(Administration::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function monevActivities()
    {
        return $this->hasMany(MonevActivity::class);
    }
}
