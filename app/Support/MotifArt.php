<?php

namespace App\Support;

/** Pola ilustrasi dari prototipe, dipakai selama foto produk belum tersedia. */
class MotifArt
{
    private const WARNA = [
        'Black Series' => ['#17130f', '#b8862b'], 'Blue' => ['#1f3a5f', '#8fb3dc'],
        'Indigo' => ['#22305a', '#9aa7d6'], 'Jumputan' => ['#8a2f3a', '#f2c9a0'],
        'Lawasan' => ['#7a4b2a', '#e8cfa4'], 'Lereng' => ['#2f5d50', '#d8e8c8'],
        'Lurik' => ['#5a4632', '#e6d3b3'], 'Pastel' => ['#d9b8c4', '#fff3e8'],
    ];

    public static function svg(?string $motif): string
    {
        [$a, $b] = self::WARNA[$motif] ?? ['#777777', '#eeeeee'];
        $g = '';

        if ($motif === 'Jumputan') {
            for ($x = 0; $x < 5; $x++) {
                for ($y = 0; $y < 6; $y++) {
                    $cx = 22 + $x * 40 + ($y % 2 ? 20 : 0);
                    $cy = 22 + $y * 40;
                    foreach ([[15, $b], [10, $a], [4, $b]] as [$r, $w]) {
                        $g .= "<circle cx='$cx' cy='$cy' r='$r' fill='$w'/>";
                    }
                }
            }
        } elseif ($motif === 'Lurik') {
            for ($x = 0; $x < 11; $x++) {
                $g .= "<rect x='".($x * 20)."' width='".($x % 3 ? 4 : 9)."' height='240' fill='$b' opacity='.85'/>";
            }
        } elseif ($motif === 'Lereng') {
            for ($i = -4; $i < 9; $i++) {
                $g .= "<path d='M".($i * 30 - 40).' 260L'.($i * 30 + 160)." 0' stroke='$b' stroke-width='9' opacity='.8'/>";
            }
        } elseif ($motif === 'Pastel') {
            for ($i = 0; $i < 22; $i++) {
                $g .= "<circle cx='".(($i * 47) % 200)."' cy='".(($i * 83) % 240)."' r='".(12 + ($i % 4) * 7)."' fill='".($i % 2 ? $b : '#c9a3b3')."' opacity='.6'/>";
            }
        } else {
            for ($y = 0; $y < 9; $y++) {
                $g .= "<path d='M-10 ".($y * 28 + 10)."q25 -16 50 0t50 0t50 0t50 0t50 0' fill='none' stroke='$b' stroke-width='3'/>";
            }
        }

        return "<svg viewBox='0 0 200 240' preserveAspectRatio='xMidYMid slice' aria-hidden='true'><rect width='200' height='240' fill='$a'/>$g</svg>";
    }
}
