<?php

namespace Database\Factories;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\MstAnggota;
use App\Models\TrsPinjaman;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrsPinjaman>
 */
class TrsPinjamanFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TrsPinjaman::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Berdasarkan sys_enum nominal_per_paket = 500000
        $nominalPerPaket = 500000;
        $jumlahPaketDipilih = $this->faker->numberBetween(1, 20);
        $nominalPinjaman = $jumlahPaketDipilih * $nominalPerPaket;

        // Get available tenor options from sys_enum
        $tenorOptions = ['6', '10', '12']; // Available values in sys_enum
        $tenorPinjaman = $this->faker->randomElement($tenorOptions);

        // Get actual tenor value from enum
        $bungaRate = 0.01; // 1% per bulan dari sys_enum
        $tenorBulan = \App\Helpers\Koperasi\Constants\EnumValues::get('tenor_value', $tenorPinjaman);

        // Hitung bunga total menggunakan rumus flat rate:
        // Total Bunga = (Jumlah Pinjaman × Bunga Rate) × Tenor
        $bungaPerBulan = $nominalPinjaman * $bungaRate; // Bunga per bulan (flat)
        $bungaPinjaman = $bungaPerBulan * $tenorBulan; // Total bunga untuk seluruh tenor
        $totalPinjaman = $nominalPinjaman + $bungaPinjaman;

        $tanggalPengajuan = $this->faker->dateTimeBetween('-6 months', 'now');
        $periodePencairan = Carbon::instance($tanggalPengajuan)->format('my');

        return [
            'nomor_pinjaman' => 'PNJ'.date('Y').$this->faker->unique()->numerify('######'),
            'nik' => MstAnggota::factory(),
            'status' => KoperasiConstants::STATUS_PENDING, // Default status
            'tenor_pinjaman' => $tenorPinjaman,
            'jumlah_paket_dipilih' => $jumlahPaketDipilih,
            'nominal_pinjaman' => $nominalPinjaman,
            'bunga_pinjaman' => $bungaPinjaman,
            'total_pinjaman' => $totalPinjaman,
            'tujuan_pinjaman' => $this->faker->randomElement([
                'Modal Usaha Warung/Toko',
                'Modal Usaha Kuliner',
                'Modal Usaha Online Shop',
                'Renovasi Rumah',
                'Biaya Pendidikan Anak',
                'Biaya Kuliah',
                'Biaya Pengobatan/Kesehatan',
                'Pembelian Kendaraan Bermotor',
                'Pembelian Elektronik',
                'Biaya Pernikahan',
                'Modal Usaha Pertanian',
                'Investasi Properti',
                'Biaya Umroh/Haji',
                'Konsumtif Kebutuhan Sehari-hari',
            ]),
            'jenis_pengajuan' => $this->faker->randomElement(['baru', 'top_up']),
            'catatan_approval' => null,
            'tanggal_pengajuan' => $tanggalPengajuan,
            'tanggal_approval' => null,
            'periode_pencairan' => $periodePencairan,
            'nominal_transfer' => null,
            'bukti_transfer' => null,
            'tanggal_transfer' => null,
            'isactive' => '1',
            'user_create' => 'system',
            'user_update' => null,
        ];
    }

    /**
     * Indicate that the loan is pending approval.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => KoperasiConstants::STATUS_PENDING,
            'tanggal_approval' => null,
            'catatan_approval' => null,
        ]);
    }

    /**
     * Indicate that the loan is approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => KoperasiConstants::STATUS_APPROVED_ADMIN_1, // Fixed to match enum in migration
            'tanggal_approval' => $this->faker->dateTimeBetween($attributes['tanggal_pengajuan'], 'now'),
            'catatan_approval' => 'Disetujui sesuai ketentuan',
        ]);
    }

    /**
     * Indicate that the loan is rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => KoperasiConstants::STATUS_REJECTED,
            'tanggal_approval' => $this->faker->dateTimeBetween($attributes['tanggal_pengajuan'], 'now'),
            'catatan_approval' => 'Tidak memenuhi persyaratan',
        ]);
    }

    /**
     * Set specific approval level (0-3).
     */
    public function atLevel(int $level): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $level,
        ]);
    }

    /**
     * Create top up loan application.
     */
    public function topUp(): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis_pengajuan' => 'top_up',
        ]);
    }

    /**
     * Create loan for specific member.
     */
    public function forMember(MstAnggota $anggota): static
    {
        return $this->state(fn (array $attributes) => [
            'nik' => $anggota->nik,
        ]);
    }

    /**
     * Create loan with specific amount.
     */
    public function withAmount(float $amount): static
    {
        return $this->state(function (array $attributes) use ($amount) {
            $tenorBulan = \App\Helpers\Koperasi\Constants\EnumValues::get('tenor_value', $attributes['tenor_pinjaman']);
            $bungaRate = 0.01; // 1% per bulan (flat)

            // Hitung bunga menggunakan rumus flat rate
            $bungaPerBulan = $amount * $bungaRate;
            $bungaPinjaman = $bungaPerBulan * $tenorBulan;
            $totalPinjaman = $amount + $bungaPinjaman;

            return [
                'nominal_pinjaman' => $amount,
                'bunga_pinjaman' => $bungaPinjaman,
                'total_pinjaman' => $totalPinjaman,
            ];
        });
    }

    /**
     * Create loan with specific tenor.
     */
    public function withTenor(string $tenorValue): static
    {
        return $this->state(fn (array $attributes) => [
            'tenor_pinjaman' => $tenorValue, // Should be sys_enum name like '6', '10', '12'
        ]);
    }
}
