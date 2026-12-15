<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Administration extends Model
{
    use HasFactory;

    protected $table = 'administrations'; // Pastikan ini sesuai dengan nama tabel di database
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    protected $fillable = [
        'user_id',
        'leave_category',
        'lama_hari_cuti',
        'approved_work_dates',
        'start_date',
        'end_date',
        'description',
        'bring_laptop',
        'contacted',
        'status',
        'approver_id',
        'approver_note',
        'attachment',
        'signer_id',
        'signer_name',
        'signer_signature_path',
        'signed_at',
    ];

    protected $hidden = ['signer_signature_path'];

    protected $casts = ['approved_work_dates' => 'array'];

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }


}

