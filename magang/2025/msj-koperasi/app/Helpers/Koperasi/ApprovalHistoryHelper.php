<?php

namespace App\Helpers\Koperasi;

use Illuminate\Support\Collection;

class ApprovalHistoryHelper
{
    public static function format(Collection $logs): Collection
    {
        return $logs->map(function ($log) {
            $formatted = clone $log;

            if (! empty($log->firstname) || ! empty($log->lastname)) {
                $formatted->user_display_name = trim(($log->firstname ?? '').' '.($log->lastname ?? ''));
            } else {
                $formatted->user_display_name = $log->username ?? 'Unknown User';
            }

            $formatted->formatted_created_at = date('d M Y H:i:s', strtotime($log->created_at));

            if (stripos($log->description, 'approved') !== false || stripos($log->description, 'disetujui') !== false) {
                $formatted->approval_color = 'success';
            } elseif (stripos($log->description, 'rejected') !== false || stripos($log->description, 'ditolak') !== false) {
                $formatted->approval_color = 'danger';
            } elseif (stripos($log->description, 'reupload') !== false) {
                $formatted->approval_color = 'warning';
            } elseif (stripos($log->description, 'transfer') !== false || $log->tipe === 'U') {
                $formatted->approval_color = 'info';
            } else {
                $formatted->approval_color = 'warning';
            }

            $nomorPinjaman = null;
            if (preg_match('/([A-Z]{3}\d{9})/i', $log->description, $matches)) {
                $nomorPinjaman = $matches[1];
            }

            $action = 'Unknown Action';
            $catatan = null;

            if (stripos($log->description, 'approved') !== false || stripos($log->description, 'disetujui') !== false) {
                $action = 'Menyetujui Pengajuan';
            } elseif (stripos($log->description, 'rejected') !== false || stripos($log->description, 'ditolak') !== false) {
                $action = 'Menolak Pengajuan';
            } elseif (stripos($log->description, 'created') !== false || stripos($log->description, 'ditambahkan') !== false) {
                $action = 'Membuat Pengajuan';
            } elseif (stripos($log->description, 'reupload') !== false) {
                $action = 'Upload Ulang Bukti Transfer';
            } elseif (stripos($log->description, 'transfer') !== false || $log->tipe === 'U') {
                $action = 'Transfer Dana';
            }

            if (preg_match('/- Catatan: (.+)$/', $log->description, $matches)) {
                $catatan = trim($matches[1]);
            }

            $formatted->clean_action = $action;
            $formatted->nomor_pinjaman = $nomorPinjaman;
            $formatted->catatan_approval = $catatan;

            return $formatted;
        });
    }
}
