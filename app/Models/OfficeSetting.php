<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfficeSetting extends Model
{
    use HasFactory;

    public const REGULAR_HOURS = [
        'check_in_start' => '06:30:00',
        'check_in_end' => '07:30:00',
        'check_out_start' => '16:30:00',
    ];

    protected $fillable = [
        'office_name',
        'latitude',
        'longitude',
        'radius_meters',
        'check_in_start',
        'check_in_end', // Batas tepat waktu. Absen masuk setelahnya tetap dicatat sebagai terlambat.
        'check_out_start',
    ];

    /**
     * Get or create the default office setting
     */
    public static function getActive()
    {
        $setting = static::first();
        if (!$setting) {
            $setting = static::create([
                'office_name' => 'Kanwil Kemenkumham Kepulauan Bangka Belitung',
                'latitude' => -2.1516954,
                'longitude' => 106.1568149,
                'radius_meters' => 500,
                ...self::REGULAR_HOURS,
            ]);
        }
        return $setting;
    }
}
