<?php

namespace App\Helpers;

/**
 * Helper warna & predikat skor untuk peta sebaran Indeks KIP.
 *
 * Pengelompokan wilayah (rata-rata skor per kelompok kabkot) sudah dihapus:
 * setiap kabkot di peta diwarnai dari skornya sendiri, dan kabkot yang belum
 * dinilai ditampilkan abu-abu "Belum Dinilai".
 */
class RegionMapHelper
{
    /**
     * Resolve hex color for a given score.
     * @param float $score
     * @return string hex color
     */
    public static function scoreToColor(float $score): string
    {
        if ($score <= 0)    return '#94a3b8'; // belum dinilai
        if ($score >= 90)   return '#388E3C'; // hijau tua  — Informatif
        if ($score >= 80)   return '#90CC93'; // hijau muda — Menuju Informatif
        if ($score >= 60)   return '#F7B750'; // kuning     — Cukup Informatif
        if ($score >= 40)   return '#EB891B'; // oranye     — Kurang Informatif
        return '#B71C1C';                      // merah      — Tidak Informatif
    }

    /**
     * Resolve predikat label for a given score.
     */
    public static function scoreToStatus(float $score): string
    {
        if ($score <= 0)    return 'BELUM DINILAI';
        if ($score >= 90)   return 'Informatif';
        if ($score >= 80)   return 'Menuju Informatif';
        if ($score >= 60)   return 'Cukup Informatif';
        if ($score >= 40)   return 'Kurang Informatif';
        return 'Tidak Informatif';
    }
}
