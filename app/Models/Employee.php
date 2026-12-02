<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    public const OUTSOURCING_STATUS = 'Outsourcing';

    protected $fillable = [
        'user_id',
        'role_id',
        'outsourcing_company_id',
        'work_email',
        'photo',
        'bio',
        'nik',
        'status',
        'status_employee',
        'birth_date',
        'phone_number',
        'telegram_link',
        'address',
        'join_date',
        'education',
    ];
    protected $casts = [
        'status_employee' => 'string', // untuk memastikan kolom ini diperlakukan sebagai string
    ];
    public static function getStatuses()
    {
        return ['Kontrak', 'Freelance', 'Tetap', 'Tenaga Ahli', self::OUTSOURCING_STATUS];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function outsourcingCompany()
    {
        return $this->belongsTo(OutsourcingCompany::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'project_employees', 'project_id', 'user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeNonAsn(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereHas('user', fn ($user) => $user->nonAsn());
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_employees');
    }
    public function administration()
    {
        return $this->hasMany(Administration::class, 'user_id');
    }


    
}
