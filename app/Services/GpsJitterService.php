<?php
namespace App\Services;

class GpsJitterService
{
    public function jitter(float $lat, float $lng): array
    {
        $deg = 0.009; // ~1km
        return [
            'latitude'  => round($lat + (mt_rand(-1000, 1000) / 1000) * $deg, 6),
            'longitude' => round($lng + (mt_rand(-1000, 1000) / 1000) * $deg, 6),
        ];
    }
}
