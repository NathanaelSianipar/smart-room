<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SensorLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SensorApiController extends Controller
{
    /** Jika selang antar data > nilai ini (detik), alat dianggap sempat mati dan selang tidak dihitung penuh. */
    private const MAX_GAP_SECONDS = 15;

    /** Alat dianggap offline bila data terakhir lebih tua dari ini (detik). */
    private const OFFLINE_AFTER_SECONDS = 20;

    /** POST /api/sensor-data  (dipanggil ESP32) */
    public function store(Request $request): JsonResponse
    {
        $expected = (string) config('services.iot.api_key');

        if ($expected === '' || ! hash_equals($expected, (string) $request->input('api_key'))) {
            return response()->json(['success' => false, 'message' => 'API key tidak valid.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'temperature' => ['required', 'numeric', 'between:-40,85'],
            'humidity'    => ['required', 'numeric', 'between:0,100'],
            'motion'      => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $temperature = (float) $request->input('temperature');
        $humidity    = (float) $request->input('humidity');
        $motion      = filter_var($request->input('motion'), FILTER_VALIDATE_BOOLEAN);

        $log = SensorLog::create([
            'temperature'     => $temperature,
            'humidity'        => $humidity,
            'motion_detected' => $motion,
        ] + SensorLog::evaluate($temperature, $motion));

        return response()->json([
            'success'          => true,
            'id'               => $log->id,
            'condition_status' => $log->condition_status,
            'led_status'       => $log->led_status,
        ], 201);
    }

    /** GET /api/dashboard-data  (dipanggil dashboard via fetch) */
    public function dashboard(): JsonResponse
    {
        $latest = SensorLog::orderByDesc('id')->first();

        $chartRows = SensorLog::orderByDesc('id')->limit(20)->get()->reverse()->values();
        $recent    = SensorLog::orderByDesc('id')->limit(10)->get();

        $activeSeconds = $this->activeSecondsToday();

        return response()->json([
            'latest'    => $latest ? $this->present($latest) : null,
            'is_online' => $latest ? $latest->created_at->diffInSeconds(now(), true) <= self::OFFLINE_AFTER_SECONDS : false,
            'chart'     => [
                'labels'      => $chartRows->map(fn ($r) => $r->created_at->format('H:i:s'))->all(),
                'temperature' => $chartRows->pluck('temperature')->all(),
                'humidity'    => $chartRows->pluck('humidity')->all(),
            ],
            'active_today' => [
                'seconds' => $activeSeconds,
                'minutes' => round($activeSeconds / 60, 1),
                'human'   => $this->humanDuration($activeSeconds),
            ],
            'recent_logs' => $recent->map(fn ($r) => $this->present($r))->all(),
            'server_time' => now()->format('H:i:s'),
        ]);
    }

    private function present(SensorLog $log): array
    {
        return [
            'id'               => $log->id,
            'temperature'      => $log->temperature,
            'humidity'         => $log->humidity,
            'motion_detected'  => $log->motion_detected,
            'room_status'      => $log->room_status,
            'condition_status' => $log->condition_status,
            'led_status'       => $log->led_status,
            'time'             => $log->created_at->format('H:i:s'),
            'datetime'         => $log->created_at->format('d/m/Y H:i:s'),
        ];
    }

    /**
     * Total detik ruangan "aktif" hari ini: tiap data bergerak = selang waktu
     * sampai data berikutnya (maks MAX_GAP_SECONDS agar tidak membengkak saat alat mati).
     */
    private function activeSecondsToday(): int
    {
        $rows = SensorLog::query()
            ->where('created_at', '>=', now()->startOfDay())
            ->orderBy('id')
            ->toBase()
            ->get(['created_at', 'motion_detected'])
            ->values();

        $total = 0;
        $count = $rows->count();
        $now   = now()->getTimestamp();

        for ($i = 0; $i < $count; $i++) {
            if (! $rows[$i]->motion_detected) {
                continue;
            }
            $start = strtotime($rows[$i]->created_at);
            $end   = $i + 1 < $count ? strtotime($rows[$i + 1]->created_at) : $now;
            $total += max(0, min($end - $start, self::MAX_GAP_SECONDS));
        }

        return $total;
    }

    private function humanDuration(int $seconds): string
    {
        $hours   = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return "{$hours} jam {$minutes} menit";
        }
        return $minutes > 0 ? "{$minutes} menit" : "{$seconds} detik";
    }
}
