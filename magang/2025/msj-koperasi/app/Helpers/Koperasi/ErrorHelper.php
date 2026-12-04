<?php

namespace App\Helpers\Koperasi;

class ErrorHelper
{
    private const ERROR_MESSAGES = [
        'database' => [
            'truncated' => 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi atau hubungi administrator jika masalah berlanjut.',
            'enum' => 'Data yang dimasukkan tidak sesuai dengan format yang ditentukan. Silakan periksa kembali semua field yang diisi.',
            'nominal' => 'Nilai nominal yang dimasukkan tidak valid. Silakan periksa kembali jumlah yang diinput.',
            'system' => 'Terjadi kesalahan pada sistem. Mohon hubungi administrator untuk memperbaiki masalah ini.',
        ],
        'constraint' => 'Data tidak dapat dihapus karena masih digunakan di tempat lain.',
        'duplicate' => 'Data yang Anda masukkan sudah ada di sistem. Silakan gunakan data yang berbeda.',
        'not_found' => 'Data yang Anda cari tidak ditemukan.',
        'unauthorized' => 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
    ];

    public static function format(\Exception $exception): string
    {
        $message = $exception->getMessage();

        if (self::isDatabaseError($message)) {
            return self::formatDatabaseError($message);
        }

        if (self::isConstraintError($message)) {
            return self::ERROR_MESSAGES['constraint'];
        }

        if (self::isDuplicateError($message)) {
            return self::ERROR_MESSAGES['duplicate'];
        }

        if (self::isNotFoundError($message)) {
            return self::ERROR_MESSAGES['not_found'];
        }

        if (self::isUnauthorizedError($message)) {
            return self::ERROR_MESSAGES['unauthorized'];
        }

        return $message;
    }

    private static function isDatabaseError(string $message): bool
    {
        return strpos($message, 'SQLSTATE') !== false || strpos($message, 'Data truncated') !== false;
    }

    private static function formatDatabaseError(string $message): string
    {
        if (strpos($message, 'level_approval') !== false) {
            return self::ERROR_MESSAGES['database']['system'];
        }

        if (strpos($message, 'nominal') !== false || strpos($message, 'amount') !== false) {
            return self::ERROR_MESSAGES['database']['nominal'];
        }

        if (strpos($message, 'enum') !== false || strpos($message, 'invalid') !== false) {
            return self::ERROR_MESSAGES['database']['enum'];
        }

        return self::ERROR_MESSAGES['database']['truncated'];
    }

    private static function isConstraintError(string $message): bool
    {
        return strpos($message, 'foreign key') !== false || strpos($message, 'constraint') !== false;
    }

    private static function isDuplicateError(string $message): bool
    {
        return strpos($message, 'duplicate entry') !== false || strpos($message, 'unique') !== false;
    }

    private static function isNotFoundError(string $message): bool
    {
        return strpos($message, 'not found') !== false;
    }

    private static function isUnauthorizedError(string $message): bool
    {
        return strpos($message, 'permission') !== false || strpos($message, 'unauthorized') !== false;
    }
}
