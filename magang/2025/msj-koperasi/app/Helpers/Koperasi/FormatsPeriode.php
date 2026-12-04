<?php

namespace App\Helpers\Koperasi;

trait FormatsPeriode
{
    protected static function formatPeriode(string $periode): string
    {
        if (! $periode) {
            return '-';
        }

        try {
            if (strlen($periode) === 6) {
                $year = substr($periode, 0, 4);
                $month = substr($periode, 4, 2);

                if (intval($month) > 12 || intval($month) < 1) {
                    $month = substr($periode, 0, 2);
                    $year = substr($periode, 2, 6);
                }

                $monthNames = [
                    '',
                    'Jan',
                    'Feb',
                    'Mar',
                    'Apr',
                    'Mei',
                    'Jun',
                    'Jul',
                    'Agt',
                    'Sep',
                    'Okt',
                    'Nov',
                    'Des',
                ];

                $monthInt = intval($month);
                if ($monthInt >= 1 && $monthInt <= 12) {
                    return $monthNames[$monthInt].' '.$year;
                }
            }

            return $periode;
        } catch (\Exception $e) {
            return $periode;
        }
    }
}
