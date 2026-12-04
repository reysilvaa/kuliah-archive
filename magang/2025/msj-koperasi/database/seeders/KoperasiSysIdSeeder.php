<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KoperasiSysIdSeeder extends Seeder
{
    /**
     * Seed sys_id untuk konfigurasi auto generate nomor pinjaman KOP301
     * Format: tahunbulanPNJ$count (contoh: 202508PNJ001)
     */
    public function run(): void
    {
        $this->command->info('🔢 Creating Koperasi Sys_ID Configuration...');

        // Hapus konfigurasi KOP301 yang sudah ada
        DB::table('sys_id')->where('dmenu', 'KOP301')->delete();
        DB::table('sys_counter')->where('character', 'LIKE', 'PNJ%')->delete();

        // Konfigurasi sys_id untuk KOP301 - Format: PNJ + Counter(3) + MMYYYY
        $sysIdData = [
            // Prefix "PNJ"
            [
                'dmenu' => 'KOP201',
                'source' => 'ext',  // external text
                'internal' => '-',
                'external' => 'PNJ',
                'urut' => 1,
                'length' => 3,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Counter (3 digit dengan leading zero)
            [
                'dmenu' => 'KOP201',
                'source' => 'cnt',  // counter
                'internal' => '-',
                'external' => '0',
                'urut' => 2,
                'length' => 3,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Bulan (MM)
            [
                'dmenu' => 'KOP201',
                'source' => 'bln',
                'internal' => '-',
                'external' => '0',
                'urut' => 3,
                'length' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Tahun (YYYY - 4 digit)
            [
                'dmenu' => 'KOP201',
                'source' => 'th4',
                'internal' => '-',
                'external' => '0',
                'urut' => 4,
                'length' => 4,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Insert konfigurasi sys_id
        DB::table('sys_id')->insert($sysIdData);

        $this->command->info('   ✓ Created sys_id configuration for KOP201');
        $this->command->info('📝 Format: PNJ + Counter(3) + MMYYYY (contoh: PNJ002112025)');

        // ================== KONFIGURASI DEBIT KREDIT KOP404 ==================
        $this->command->info('🔢 Creating Debit Kredit Sys_ID Configuration...');

        // Hapus konfigurasi KOP404 yang sudah ada
        DB::table('sys_id')->where('dmenu', 'KOP404')->delete();
        DB::table('sys_counter')->where('character', 'LIKE', 'DEB-%')->orWhere('character', 'LIKE', 'KRE-%')->delete();

        // Konfigurasi sys_id untuk KOP404 - Format: DEB/KRE + Counter + MMYYYY
        // Note: Prefix (DEB/KRE) akan di-handle secara dinamis di GenerateId helper
        $debitKreditSysIdData = [
            // Counter (3 digit dengan leading zero)
            [
                'dmenu' => 'KOP404',
                'source' => 'cnt',
                'internal' => '-',
                'external' => '0',
                'urut' => 1,
                'length' => 3,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Bulan (MM)
            [
                'dmenu' => 'KOP404',
                'source' => 'bln',
                'internal' => '-',
                'external' => '0',
                'urut' => 2,
                'length' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Tahun (YYYY - 4 digit)
            [
                'dmenu' => 'KOP404',
                'source' => 'th4',
                'internal' => '-',
                'external' => '0',
                'urut' => 3,
                'length' => 4,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Insert konfigurasi sys_id untuk Debit Kredit
        DB::table('sys_id')->insert($debitKreditSysIdData);

        $this->command->info('   ✓ Created sys_id configuration for KOP404');
        $this->command->info('✅ Debit Kredit Sys_ID configuration created successfully!');
        $this->command->info('📝 Format: DEB/KRE + Counter(3) + MMYYYY');
        $this->command->info('   - Debit: DEB002112025');
        $this->command->info('   - Kredit: KRE002112025');

        // ================== KONFIGURASI PERIODE KOP103 ==================
        $this->command->info('🔢 Creating Periode Master Sys_ID Configuration...');

        // Hapus konfigurasi KOP103 (Master Periode) yang sudah ada
        DB::table('sys_id')->where('dmenu', 'KOP103')->delete();
        DB::table('sys_counter')->where('character', 'LIKE', 'PER%')->delete();

        // Konfigurasi sys_id untuk KOP103 - Format: PER + MMYYYY
        $periodeMasterSysIdData = [
            // Prefix "PER"
            [
                'dmenu' => 'KOP103',
                'source' => 'ext',  // external text
                'internal' => '-',
                'external' => 'PER',
                'urut' => 1,
                'length' => 3,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Bulan (2 digit)
            [
                'dmenu' => 'KOP103',
                'source' => 'bln',  // bulan 2 digit
                'internal' => '-',
                'external' => '0',
                'urut' => 2,
                'length' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Tahun (4 digit)
            [
                'dmenu' => 'KOP103',
                'source' => 'th4',  // tahun 4 digit
                'internal' => '-',
                'external' => '0',
                'urut' => 3,
                'length' => 4,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Insert konfigurasi sys_id untuk periode master
        DB::table('sys_id')->insert($periodeMasterSysIdData);

        $this->command->info('   ✓ Created sys_id configuration for KOP103 (Master Periode)');
        $this->command->info('✅ Master Periode Sys_ID configuration created successfully!');
        $this->command->info('📝 Format: PERMMYYYY (contoh: PER102024)');

        // ================== KONFIGURASI PERIODE KOP401 ==================
        $this->command->info('🔢 Creating Periode Sys_ID Configuration...');

        // Hapus konfigurasi KOP401 (Potongan) yang sudah ada
        DB::table('sys_id')->where('dmenu', 'KOP401')->delete();
        DB::table('sys_counter')->where('character', 'LIKE', '%PERIODE%')->delete();

        // Konfigurasi sys_id untuk KOP401 - Format: YYYYMM (Periode)
        $periodeSysIdData = [
            // Tahun (4 digit)
            [
                'dmenu' => 'KOP401',
                'source' => 'th4',  // tahun 4 digit
                'internal' => '-',
                'external' => '0',
                'urut' => 1,
                'length' => 4,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Bulan (2 digit)
            [
                'dmenu' => 'KOP401',
                'source' => 'bln',  // bulan 2 digit
                'internal' => '-',
                'external' => '0',
                'urut' => 2,
                'length' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Insert konfigurasi sys_id untuk periode
        DB::table('sys_id')->insert($periodeSysIdData);

        $this->command->info('   ✓ Created sys_id configuration for KOP401 (Periode)');
        $this->command->info('✅ Periode Sys_ID configuration created successfully!');
        $this->command->info('📝 Format: YYYYMM (contoh: 202510)');

        // ================== KONFIGURASI PERIODE UNTUK CICILAN KOP402 ==================
        $this->command->info('🔢 Creating Cicilan Periode Sys_ID Configuration...');

        // Hapus konfigurasi KOP402 (Cicilan) yang sudah ada
        DB::table('sys_id')->where('dmenu', 'KOP402')->delete();

        // Konfigurasi sys_id untuk KOP402 - Format: YYYYMM (sama dengan KOP401)
        $cicilanPeriodeSysIdData = [
            // Tahun (4 digit)
            [
                'dmenu' => 'KOP402',
                'source' => 'th4',  // tahun 4 digit
                'internal' => '-',
                'external' => '0',
                'urut' => 1,
                'length' => 4,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Bulan (2 digit)
            [
                'dmenu' => 'KOP402',
                'source' => 'bln',  // bulan 2 digit
                'internal' => '-',
                'external' => '0',
                'urut' => 2,
                'length' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Insert konfigurasi sys_id untuk cicilan periode
        DB::table('sys_id')->insert($cicilanPeriodeSysIdData);

        $this->command->info('   ✓ Created sys_id configuration for KOP402 (Cicilan Periode)');
        $this->command->info('✅ Cicilan Periode Sys_ID configuration created successfully!');

        $this->command->info('   ✓ Created sys_id configuration for KOP402 (Cicilan Periode)');
        $this->command->info('✅ Cicilan Periode Sys_ID configuration created successfully!');

        // ================== KONFIGURASI PELUNASAN KOP202 ==================
        $this->command->info('🔢 Creating Pelunasan Sys_ID Configuration...');

        // Hapus konfigurasi KOP202 (Pelunasan) yang sudah ada
        DB::table('sys_id')->where('dmenu', 'KOP202')->delete();
        DB::table('sys_counter')->where('character', 'LIKE', 'LNS%')->delete();

        // Konfigurasi sys_id untuk KOP202 - Format: LNS + Counter(3) + MMYYYY
        $pelunasanSysIdData = [
            // Prefix "LNS" (Pelunasan)
            [
                'dmenu' => 'KOP405',
                'source' => 'ext',  // external text
                'internal' => '-',
                'external' => 'LNS',
                'urut' => 1,
                'length' => 3,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Counter (3 digit dengan leading zero)
            [
                'dmenu' => 'KOP405',
                'source' => 'cnt',  // counter
                'internal' => '-',
                'external' => '0',
                'urut' => 2,
                'length' => 3,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Bulan (MM)
            [
                'dmenu' => 'KOP405',
                'source' => 'bln',
                'internal' => '-',
                'external' => '0',
                'urut' => 3,
                'length' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Tahun (YYYY - 4 digit)
            [
                'dmenu' => 'KOP405',
                'source' => 'th4',
                'internal' => '-',
                'external' => '0',
                'urut' => 4,
                'length' => 4,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Insert konfigurasi sys_id untuk pelunasan
        DB::table('sys_id')->insert($pelunasanSysIdData);

        $this->command->info('   ✓ Created sys_id configuration for KOP202 (Pelunasan)');
        $this->command->info('✅ Pelunasan Sys_ID configuration created successfully!');
        $this->command->info('📝 Format: LNS + Counter(3) + MMYYYY (contoh: LNS001102025)');

        // ================== KONFIGURASI DEPOSITO KOP406 ==================
        $this->command->info('🔢 Creating Deposito Sys_ID Configuration...');

        // Hapus konfigurasi KOP406 (Deposito) yang sudah ada
        DB::table('sys_id')->where('dmenu', 'KOP406')->delete();
        DB::table('sys_counter')->where('character', 'LIKE', 'DEP%')->delete();

        // Konfigurasi sys_id untuk KOP406 - Format: DEP + Counter(3) + MMYYYY
        $depositoSysIdData = [
            // Prefix "DEP" (Deposito)
            [
                'dmenu' => 'KOP406',
                'source' => 'ext',  // external text
                'internal' => '-',
                'external' => 'DEP',
                'urut' => 1,
                'length' => 3,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Tahun (YY - 2 digit)
            [
                'dmenu' => 'KOP406',
                'source' => 'th2',
                'internal' => '-',
                'external' => '0',
                'urut' => 2,
                'length' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Bulan (MM)
            [
                'dmenu' => 'KOP406',
                'source' => 'bln',
                'internal' => '-',
                'external' => '0',
                'urut' => 3,
                'length' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Counter (3 digit dengan leading zero)
            [
                'dmenu' => 'KOP406',
                'source' => 'cnt',  // counter
                'internal' => '-',
                'external' => '0',
                'urut' => 4,
                'length' => 3,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            // Bulan (MM)
        ];

        // Insert konfigurasi sys_id untuk deposito
        DB::table('sys_id')->insert($depositoSysIdData);

        $this->command->info('   ✓ Created sys_id configuration for KOP406 (Deposito)');
        $this->command->info('✅ Deposito Sys_ID configuration created successfully!');
        $this->command->info('📝 Format: DEP + Counter(3) + MMYYYY (contoh: DEP001122025)');

        $this->command->info('✅ All Koperasi Sys_ID Configurations seeded successfully!');
    }
}
