<?php

namespace App\Rules;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\MstAnggota;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MemberEligibilityRule implements ValidationRule
{
    public function __construct(private ?string $periode = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        $member = $this->getMember($value);

        if (! $member) {
            $fail('NIK tidak ditemukan atau tidak aktif');

            return;
        }

        if (! $member->tanggal_bergabung) {
            $fail('Tanggal bergabung belum diisi');

            return;
        }

        $this->validateEligibility($member, $fail);
    }

    private function getMember(string $nik): ?MstAnggota
    {
        return MstAnggota::where(MstAnggota::FIELD_NIK, $nik)
            ->where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();
    }

    private function validateEligibility(MstAnggota $member, Closure $fail): void
    {
        try {
            $joinDate = Carbon::parse($member->tanggal_bergabung)->startOfMonth();
            $checkDate = $this->getCheckDate();

            if ($joinDate->isAfter($checkDate)) {
                $fail("Anggota belum bergabung pada periode ini. Bergabung pada {$joinDate->format('M Y')}");

                return;
            }
            if ($checkDate->equalTo($joinDate)) {
                $fail("Anggota Baru dapat mengajukan pinjaman pada bulan berikutnya. pada bulan {$joinDate->copy()->addMonth()->format('M Y')}");

                return;
            }

            if ($checkDate->lessThan($joinDate)) {
                $fail("Belum memenuhi syarat (minimal 1 bulan setelah bergabung). Dapat mengajukan mulai {$joinDate->copy()->addMonth()->format('M Y')}");
            }
        } catch (\Exception $e) {
            $fail("Format tanggal bergabung tidak valid: {$member->tanggal_bergabung}");
        }
    }

    public static function parsePeriodeToDate(string $periode): Carbon
    {
        if (strlen($periode) !== 6) {
            throw new \InvalidArgumentException("Invalid periode format: {$periode}");
        }

        if (substr($periode, 0, 2) == '20') {
            $year = substr($periode, 0, 4);
            $month = substr($periode, 4, 2);
        } else {
            $month = substr($periode, 0, 2);
            $year = substr($periode, 2, 4);
        }

        return Carbon::createFromFormat('Y-m', "{$year}-{$month}")->startOfMonth();
    }

    public static function validateMemberEligibility($tanggalBergabung, string $periode): array
    {
        try {
            $joinDate = $tanggalBergabung instanceof Carbon
                ? $tanggalBergabung->startOfMonth()
                : Carbon::parse($tanggalBergabung)->startOfMonth();
            $checkDate = self::parsePeriodeToDate($periode);

            if ($joinDate->isAfter($checkDate)) {
                return [
                    'eligible' => false,
                    'reason' => "Anggota belum bergabung pada periode ini. Bergabung pada {$joinDate->format('M Y')}",
                    'type' => 'not_joined_yet',
                ];
            }

            if ($checkDate->equalTo($joinDate)) {
                return [
                    'eligible' => false,
                    'reason' => 'Bulan bergabung - akan mendapat Simpanan Pokok. Dapat mengajukan pinjaman mulai bulan berikutnya.',
                    'type' => 'join_month',
                ];
            }

            if ($checkDate->lessThan($joinDate)) {
                return [
                    'eligible' => false,
                    'reason' => "Belum memenuhi syarat (minimal 1 bulan setelah bergabung). Dapat mengajukan mulai {$joinDate->copy()->addMonth()->format('M Y')}",
                    'type' => 'too_early',
                ];
            }

            return [
                'eligible' => true,
                'reason' => 'Memenuhi syarat untuk pinjaman',
                'type' => 'eligible',
            ];
        } catch (\Exception $e) {
            return [
                'eligible' => false,
                'reason' => "Format tanggal bergabung tidak valid: {$tanggalBergabung}",
                'type' => 'invalid_date',
            ];
        }
    }

    private function getCheckDate(): Carbon
    {
        if (! $this->periode) {
            return Carbon::now()->startOfMonth();
        }

        try {
            return self::parsePeriodeToDate($this->periode);
        } catch (\Exception $e) {
            return Carbon::now()->startOfMonth();
        }
    }
}
