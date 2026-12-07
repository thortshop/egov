<?php

namespace App\Modules\Licensing\Services;

use Illuminate\Support\Carbon;

/**
 * Mengelola jam simulasi (Time Travel) berbasis session untuk pengujian dampak SLA.
 */
class SimulatorClock
{
    public const SESSION_KEY = 'simulation_date';

    /**
     * Ambil waktu simulasi aktif (atau waktu sistem saat ini jika belum disimulasikan).
     */
    public function now(): Carbon
    {
        $stored = session(self::SESSION_KEY);

        if (is_string($stored) && $stored !== '') {
            return Carbon::parse($stored);
        }

        return now()->copy();
    }

    /**
     * Periksa apakah waktu simulasi sedang berada pada mode Time Travel.
     */
    public function isSimulated(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    /**
     * Majukan waktu simulasi sebanyak hari dan/atau jam tertentu.
     */
    public function advance(int $days = 0, int $hours = 0): Carbon
    {
        $next = $this->now()->addDays($days)->addHours($hours);

        session([self::SESSION_KEY => $next->toIso8601String()]);

        return $next;
    }

    /**
     * Kembalikan waktu simulasi ke waktu aktual sistem.
     */
    public function reset(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Format data waktu simulasi untuk dibagikan ke Inertia frontend.
     *
     * @return array{iso: string, formatted: string, is_simulated: bool}
     */
    public function payload(): array
    {
        $current = $this->now();

        return [
            'iso' => $current->toIso8601String(),
            'formatted' => $current->format('Y-m-d H:i'),
            'is_simulated' => $this->isSimulated(),
        ];
    }
}
