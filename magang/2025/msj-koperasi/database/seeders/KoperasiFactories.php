<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsPinjaman;
use Carbon\Carbon;

class KoperasiFactories extends Seeder
{
    private $faker;

    public function __construct()
    {
        $this->faker = \Faker\Factory::create('id_ID'); // Indonesian locale
    }

    /**
     * Generate dummy data using factories sesuai alur bisnis koperasi MSJ Framework
     *
     * CATATAN PENTING:
     * - Data anggota (MstAnggota) TIDAK dibuat otomatis oleh factory
     * - Data anggota harus diinput manual satu per satu dari master karyawan (MstKaryawan)
     * - Factory MstKaryawan tetap aktif untuk menyediakan data master karyawan
     * - Proses input anggota dilakukan melalui interface KOP101 (Data Anggota)
     */
    public function run()
    {
        $this->command->info('🏭 Generating dummy data sesuai alur bisnis koperasi MSJ Framework...');
        $this->command->info('📝 CATATAN: Data anggota tidak dibuat otomatis - input manual dari master karyawan diperlukan');

        // 2. Create Member Users (anggota koperasi) - DISABLED
        // Data anggota harus diinput manual satu per satu dari master karyawan
        $this->command->info('   👥 Skipping Member Users creation - manual input required...');
        // $memberUsers = \App\Models\User::factory()->member()->count(25)->create();

        // 3. Create Anggota dengan masa bergabung yang realistis - DISABLED
        // Data anggota akan diinput manual berdasarkan data dari mst_karyawan
        $this->command->info('   📋 Skipping Anggota creation - manual input from mst_karyawan required...');
        $anggotaList = [];

        // COMMENTED OUT: Automatic anggota creation
        /*
        foreach ($memberUsers as $index => $user) {
            // Anggota lama (bergabung 6 bulan - 5 tahun lalu) - eligible untuk pinjaman
            $tanggalBergabung = $index < 20
                ? $this->faker->dateTimeBetween('-5 years', '-6 months')
                : $this->faker->dateTimeBetween('-5 months', '-1 month'); // Anggota baru - belum eligible

            $anggota = \App\Models\MstAnggota::factory()->create([
                'user_id' => $user->id,
                'nama_lengkap' => $user->firstname.' '.$user->lastname,
                'tanggal_bergabung' => $tanggalBergabung,
            ]);
            $anggotaList[] = $anggota;
        }
        */

        // Ambil data anggota yang sudah ada (jika ada) untuk proses selanjutnya
        $anggotaList = \App\Models\MstAnggota::where('isactive', '1')->get();

        if ($anggotaList->count() < 10) {
            $this->command->warn('   ⚙️  Belum ada cukup anggota aktif - membuat dummy anggota otomatis untuk kebutuhan data uji...');

            \App\Models\MstAnggota::factory()
                ->count(max(10, 20 - $anggotaList->count()))
                ->state(fn () => [
                    'tanggal_bergabung' => now()->subMonths(rand(8, 60)),
                ])
                ->create();

            $anggotaList = \App\Models\MstAnggota::where('isactive', '1')->get();
        }

        // 4. Create Karyawan (staff koperasi) - TETAP AKTIF
        // Factory MstKaryawan tetap dijalankan untuk menyediakan data master karyawan
        // Data karyawan ini akan digunakan sebagai sumber untuk input manual data anggota
        $this->command->info('   👷 Creating Karyawan (Staff Koperasi) - sumber data untuk anggota...');
        $karyawan = \App\Models\MstKaryawan::factory()->count(15)->create();

        // 4. Create Periode
        $this->command->info('   📅 Creating Periode...');
        $currentPeriode = \App\Models\MstPeriode::factory()->currentMonth()->create();
        $nextPeriode = \App\Models\MstPeriode::factory()->nextMonth()->create();

        // Create beberapa periode lainnya
        \App\Models\MstPeriode::factory()->forMonthYear(1, 2025)->create();
        \App\Models\MstPeriode::factory()->forMonthYear(2, 2025)->create();
        \App\Models\MstPeriode::factory()->forMonthYear(3, 2025)->create();
        \App\Models\MstPeriode::factory()->forMonthYear(4, 2025)->create();
        \App\Models\MstPeriode::factory()->forMonthYear(5, 2025)->create();
        \App\Models\MstPeriode::factory()->forMonthYear(6, 2025)->create();
        \App\Models\MstPeriode::factory()->forMonthYear(7, 2025)->create();

        // 6. Create Pinjaman sesuai alur bisnis dan workflow approval
        // CATATAN: Bagian ini akan dijalankan hanya jika sudah ada data anggota yang diinput manual
        $this->command->info('   💰 Creating Pinjaman sesuai workflow approval...');
        $pinjamanList = [];

        // Hanya anggota yang eligible (bergabung > 6 bulan) yang bisa mengajukan pinjaman
        $eligibleAnggota = $anggotaList
            ->filter(function ($anggota) {
                if (! $anggota->tanggal_bergabung) {
                    return false;
                }

                return Carbon::parse($anggota->tanggal_bergabung)->lte(now()->subMonths(6));
            })
            ->values()
            ->take(40);

        // Cek apakah ada data anggota untuk membuat transaksi
        if ($eligibleAnggota->isEmpty()) {
            $this->command->warn('     ⚠️  Tidak ada data anggota - melewati pembuatan transaksi pinjaman, cicilan, potongan, dan SHU');
            $this->command->info('     💡 Silakan input data anggota terlebih dahulu melalui interface KOP101');
        } else {
            // 1. Pinjaman baru yang masih pending (level 0) - 8 buah
            $this->command->info('     📝 Creating pending loan applications...');
            for ($i = 0; $i < 8 && $eligibleAnggota->count() > 0; $i++) {
                $anggota = $eligibleAnggota->random();
                $pinjaman = \App\Models\TrsPinjaman::factory()
                    ->pending()
                    ->forMember($anggota)
                    ->create([
                        'status' => KoperasiConstants::STATUS_PENDING, // Belum ada approval
                        'tanggal_pengajuan' => $this->faker->dateTimeBetween('-1 month', 'now'),
                    ]);
                $pinjamanList[] = $pinjaman;
            }

            // 2. Pinjaman di level 1 (Ketua Admin) - 6 buah
            $this->command->info('     ⏳ Creating loans at Ketua Admin level...');
            for ($i = 0; $i < 6 && $eligibleAnggota->count() > 0; $i++) {
                $anggota = $eligibleAnggota->random();
                $pinjaman = \App\Models\TrsPinjaman::factory()
                    ->pending()
                    ->forMember($anggota)
                    ->create([
                        'status' => KoperasiConstants::STATUS_APPROVED_ADMIN_1,
                        'tanggal_pengajuan' => $this->faker->dateTimeBetween('-3 weeks', '-1 week'),
                        'catatan_approval' => 'Menunggu review Admin Kredit',
                    ]);
                $pinjamanList[] = $pinjaman;
            }

            // 3. Pinjaman di level 2 (Admin Kredit) - 4 buah
            $this->command->info('     ⏳ Creating loans at Admin Kredit level...');
            for ($i = 0; $i < 4 && $eligibleAnggota->count() > 0; $i++) {
                $anggota = $eligibleAnggota->random();
                $pinjaman = \App\Models\TrsPinjaman::factory()
                    ->pending()
                    ->forMember($anggota)
                    ->create([
                        'status' => KoperasiConstants::STATUS_APPROVED_ADMIN_2,
                        'tanggal_pengajuan' => $this->faker->dateTimeBetween('-2 weeks', '-5 days'),
                        'catatan_approval' => 'Menunggu persetujuan Ketua Umum',
                    ]);
                $pinjamanList[] = $pinjaman;
            }

            // 4. Pinjaman yang sudah fully approved (level 3) - 15 buah
            $this->command->info('     ✅ Creating fully approved loans...');
            for ($i = 0; $i < 15 && $eligibleAnggota->count() > 0; $i++) {
                $anggota = $eligibleAnggota->random();
                $tanggalPengajuan = $this->faker->dateTimeBetween('-6 months', '-1 month');
                $tanggalApproval = $this->faker->dateTimeBetween($tanggalPengajuan, '-2 weeks');

                $pinjaman = \App\Models\TrsPinjaman::factory()
                    ->approved()
                    ->forMember($anggota)
                    ->create([
                        'status' => KoperasiConstants::STATUS_APPROVED_KETUA_UMUM, // Final approval
                        'tanggal_pengajuan' => $tanggalPengajuan,
                        'tanggal_approval' => $tanggalApproval,
                        'catatan_approval' => 'Disetujui sesuai ketentuan koperasi',
                        // Beberapa sudah ditransfer
                        'nominal_transfer' => $i < 10 ? null : $this->faker->numberBetween(1000000, 10000000),
                        'tanggal_transfer' => $i < 10 ? null : $this->faker->dateTimeBetween($tanggalApproval, 'now'),
                        'bukti_transfer' => $i < 10 ? null : 'transfer_'.$this->faker->uuid().'.jpg',
                    ]);
                $pinjamanList[] = $pinjaman;
            }

            // 5. Pinjaman yang ditolak di berbagai level - 5 buah
            $this->command->info('     ❌ Creating rejected loans...');
            $rejectionReasons = [
                'Dokumen tidak lengkap',
                'Tidak memenuhi kriteria kredit',
                'Melebihi batas maksimal pinjaman',
            ];
            for ($i = 0; $i < 5 && $eligibleAnggota->count() > 0; $i++) {
                $anggota = $eligibleAnggota->random();
                $statusRejection = $this->faker->randomElement(['-1', '5', '5']);
                $reasonMessage = $statusRejection === '-1'
                    ? $this->faker->randomElement($rejectionReasons)
                    : 'Disetujui sesuai ketentuan koperasi';

                $pinjaman = \App\Models\TrsPinjaman::factory()
                    ->rejected()
                    ->forMember($anggota)
                    ->create([
                        'status' => KoperasiConstants::STATUS_REJECTED,
                        'tanggal_pengajuan' => $this->faker->dateTimeBetween('-2 months', '-2 weeks'),
                        'tanggal_approval' => $this->faker->dateTimeBetween('-2 weeks', 'now'),
                        'catatan_approval' => $reasonMessage,
                    ]);
                $pinjamanList[] = $pinjaman;
            }

            // 6. Top-up pinjaman (hanya untuk anggota yang sudah punya pinjaman aktif) - 3 buah
            $this->command->info('     🔄 Creating top-up loans...');
            $approvedPinjaman = array_filter($pinjamanList, fn ($p) => $p->{TrsPinjaman::FIELD_STATUS} === KoperasiConstants::STATUS_APPROVED_ADMIN_1);
            $anggotaWithLoans = collect($approvedPinjaman)->pluck('nik')->unique();

            for ($i = 0; $i < 3 && $anggotaWithLoans->count() > 0; $i++) {
                $nikAnggota = $anggotaWithLoans->random();
                $anggota = $anggotaList->firstWhere('nik', $nikAnggota);

                if ($anggota) {
                    $pinjaman = \App\Models\TrsPinjaman::factory()
                        ->topUp()
                        ->approved()
                        ->forMember($anggota)
                        ->create([
                            'status' => KoperasiConstants::STATUS_APPROVED_KETUA_UMUM,
                            'tanggal_pengajuan' => $this->faker->dateTimeBetween('-1 month', 'now'),
                            'tanggal_approval' => $this->faker->dateTimeBetween('-2 weeks', 'now'),
                            'catatan_approval' => 'Top-up disetujui',
                        ]);
                    $pinjamanList[] = $pinjaman;
                }
            }

            // 7. Create Cicilan untuk pinjaman yang approved dan sudah ditransfer
            $this->command->info('   📊 Creating Cicilan dengan pola pembayaran realistis...');
            $approvedPinjaman = array_filter($pinjamanList, function ($p) {
                return $p->{TrsPinjaman::FIELD_STATUS} === KoperasiConstants::STATUS_APPROVED_ADMIN_1 && ! is_null($p->{TrsPinjaman::FIELD_TANGGAL_TRANSFER});
            });

            foreach ($approvedPinjaman as $pinjaman) {
                $tenorBulan = \App\Helpers\Koperasi\Constants\EnumValues::get('tenor_value', $pinjaman->tenor_pinjaman);
                $tanggalTransfer = $pinjaman->tanggal_transfer;

                // Hitung berapa bulan sejak transfer
                $bulanSejakTransfer = now()->diffInMonths($tanggalTransfer);
                $maxCicilanTerbayar = min($bulanSejakTransfer, $tenorBulan);

                for ($angsuranKe = 1; $angsuranKe <= $tenorBulan; $angsuranKe++) {
                    // Periode cicilan dimulai dari bulan setelah transfer
                    $cicilanDate = \Carbon\Carbon::parse($tanggalTransfer)->addMonths($angsuranKe);
                    $periode = str_pad($cicilanDate->format('m'), 2, '0', STR_PAD_LEFT).$cicilanDate->format('Y');

                    // Skip jika cicilan dengan kombinasi ini sudah ada
                    $existingCicilan = \App\Models\TrsCicilan::where([
                        'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
                        'nik' => $pinjaman->nik,
                        'periode' => $periode,
                    ])->first();

                    if ($existingCicilan) {
                        continue; // Skip cicilan yang sudah ada
                    }

                    // Pola pembayaran realistis:
                    // - 80% anggota bayar tepat waktu
                    // - 15% telat 1-2 bulan
                    // - 5% belum bayar sama sekali
                    $isOnTime = $this->faker->boolean(80);
                    $isLate = ! $isOnTime && $this->faker->boolean(75); // 75% dari yang tidak on-time

                    $isPaid = false;

                    if ($angsuranKe <= $maxCicilanTerbayar) {
                        if ($isOnTime) {
                            $isPaid = true;
                        } elseif ($isLate) {
                            $isPaid = true;
                        }
                    }

                    $cicilan = \App\Models\TrsCicilan::factory()
                        ->forLoan($pinjaman)
                        ->installmentNumber($angsuranKe)
                        ->forPeriod($periode)
                        ->create([
                            'isbayar' => $isPaid ? '1' : '0',
                        ]);
                }
            }

            // 8. Create Potongan Gaji sesuai dengan pola koperasi
            $this->command->info('   ✂️ Creating Potongan Gaji dengan pola realistis...');
            foreach ($anggotaList as $anggota) {
                // Potongan 6 bulan terakhir untuk anggota aktif
                for ($monthBack = 0; $monthBack < 6; $monthBack++) {
                    $periodeDate = now()->subMonths($monthBack);
                    $periode = $periodeDate->format('m').$periodeDate->format('Y');

                    // Cek apakah anggota punya cicilan di periode ini
                    $hasCicilan = \App\Models\TrsCicilan::where('nik', $anggota->nik)
                        ->where('periode', $periode)
                        ->where('isbayar', '0') // Belum bayar, jadi dipotong gaji
                        ->exists();

                    if ($hasCicilan) {
                        // Potongan simpanan + cicilan
                        \App\Models\TrsPotongan::factory()
                            ->forMember($anggota)
                            ->forPeriod($periode)
                            ->withLoanInstallment()
                            ->create();
                    } else {
                        // Potongan simpanan saja
                        \App\Models\TrsPotongan::factory()
                            ->forMember($anggota)
                            ->forPeriod($periode)
                            ->simpananOnly()
                            ->create();
                    }
                }
            }

            // 9. Create SHU untuk anggota (tahun lalu dan 2 tahun lalu)
            $this->command->info('   💎 Creating SHU dengan perhitungan realistis...');
            foreach ($anggotaList as $anggota) {
                // SHU tahun lalu (hanya untuk anggota yang sudah bergabung)
                if ($anggota->tanggal_bergabung <= now()->subYear()) {
                    \App\Models\TrsShu::factory()
                        ->forMember($anggota)
                        ->forPeriod('12'.(date('Y') - 1))
                        ->create();
                }

                // SHU 2 tahun lalu (untuk anggota lama)
                if ($anggota->tanggal_bergabung <= now()->subYears(2)) {
                    \App\Models\TrsShu::factory()
                        ->forMember($anggota)
                        ->forPeriod('12'.(date('Y') - 2))
                        ->create();
                }
            }

            // 10. Create Pelunasan untuk anggota yang ingin melunasi lebih cepat
            $this->command->info('   💳 Creating Pelunasan...');
            $unpaidCicilan = \App\Models\TrsCicilan::where('isbayar', '0')->take(8)->get();
            foreach ($unpaidCicilan as $cicilan) {
                $status = $this->faker->randomElement(['pending', 'approve', 'rejected']);

                \App\Models\TrsPelunasan::factory()
                    ->forLoan($cicilan->nomor_pinjaman)
                    ->create([
                        'nomor_pinjaman' => $cicilan->nomor_pinjaman,
                        'nik' => $cicilan->nik,
                        'periode' => $cicilan->periode, // Gunakan periode dari cicilan yang sama
                        'nominal' => $cicilan->total_angsuran * $this->faker->numberBetween(3, 12), // Sisa cicilan
                    ]);
            }
        } // End of if (!empty($eligibleAnggota))

        // 11. Create Transaksi Debit Kredit sesuai operasional koperasi
        // Transaksi ini tidak bergantung pada data anggota, jadi tetap dijalankan
        $this->command->info('   💰 Creating Transaksi Debit Kredit operasional...');

        // Debit transactions (penerimaan) - dari berbagai sumber
        for ($i = 0; $i < 20; $i++) {
            \App\Models\TrsDebitKredit::factory()->debit()->create([
                'tanggal' => $this->faker->dateTimeBetween('-6 months', 'now'),
                'nominal' => $this->faker->randomElement([
                    $this->faker->numberBetween(500000, 2000000), // Angsuran pinjaman
                    $this->faker->numberBetween(25000, 100000),   // Simpanan anggota
                    $this->faker->numberBetween(5000000, 50000000), // Modal tambahan
                ]),
            ]);
        }

        // Credit transactions (pengeluaran) - operasional koperasi
        for ($i = 0; $i < 15; $i++) {
            \App\Models\TrsDebitKredit::factory()->credit()->create([
                'tanggal' => $this->faker->dateTimeBetween('-6 months', 'now'),
                'nominal' => $this->faker->randomElement([
                    $this->faker->numberBetween(1000000, 10000000), // Pencairan pinjaman
                    $this->faker->numberBetween(100000, 1000000),   // Biaya operasional
                    $this->faker->numberBetween(500000, 5000000),   // Pembayaran SHU
                ]),
            ]);
        }

        $this->command->info('✅ Dummy data generated successfully!');
        $this->command->info('   📊 Summary:');
        $this->command->info('      - Users: '.\App\Models\User::count());
        $this->command->info('      - Anggota: '.\App\Models\MstAnggota::count());
        $this->command->info('      - Karyawan: '.\App\Models\MstKaryawan::count());
        $this->command->info('      - Periode: '.\App\Models\MstPeriode::count());
        $this->command->info('      - Pinjaman: '.\App\Models\TrsPinjaman::count());
        $this->command->info('      - Cicilan: '.\App\Models\TrsCicilan::count());
        $this->command->info('      - Potongan: '.\App\Models\TrsPotongan::count());
        $this->command->info('      - SHU: '.\App\Models\TrsShu::count());
        $this->command->info('      - Pelunasan: '.\App\Models\TrsPelunasan::count());
        $this->command->info('      - Debit Kredit: '.\App\Models\TrsDebitKredit::count());
    }
}
