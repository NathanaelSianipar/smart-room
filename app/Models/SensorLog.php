<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorLog extends Model
{
    // Tabel hanya punya created_at (tanpa updated_at)
    public const UPDATED_AT = null;

    protected $fillable = [
        'temperature',
        'humidity',
        'motion_detected',
        'room_status',
        'condition_status',
        'led_status',
    ];

    protected $casts = [
        'temperature'     => 'float',
        'humidity'        => 'float',
        'motion_detected' => 'boolean',
        'created_at'      => 'datetime',
    ];

    /**
     * Aturan status. HARUS sama dengan logika LED lokal di ESP32.
     *
     *  Kondisi (berdasarkan suhu):  >= 30 Panas | 27 - 29.9 Hangat | < 27 Nyaman
     *  LED:  Merah  = Panas
     *        Kuning = Hangat ATAU ada gerakan
     *        Hijau  = selain itu
     */
    public static function evaluate(float $temperature, bool $motion): array
    {
        if ($temperature >= 30) {
            $condition = 'Panas';
        } elseif ($temperature >= 27) {
            $condition = 'Hangat';
        } else {
            $condition = 'Nyaman';
        }

        $led = match (true) {
            $condition === 'Panas'                    => 'Merah',
            $condition === 'Hangat' || $motion        => 'Kuning',
            default                                   => 'Hijau',
        };

        return [
            'room_status'      => $motion ? 'Terdeteksi Gerakan' : 'Kosong',
            'condition_status' => $condition,
            'led_status'       => $led,
        ];
    }
}
