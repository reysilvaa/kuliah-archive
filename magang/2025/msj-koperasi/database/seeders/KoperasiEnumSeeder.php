<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KoperasiEnumSeeder extends Seeder
{
    /**
     * Run the database seeds untuk semua enum koperasi.
     */
    public function run(): void
    {
        $this->command->info('📦 Creating Koperasi Enum Data...');

        // Hapus enum lama untuk idenum terkait agar tidak duplikat
        DB::table('sys_enum')->whereIn('idenum', [
            'KOP_simpanan',
            'KOP_shuprs',
            'KOP_shuprs_bunga',
            'KOP_isbayar',
            'KOP_paket',
            'KOP_tenor',
            'KOP_bank',
            'KOP_jenis_pengajuan',
            'KOP_jenis_kelamin',
            'KOP_nominal_per_paket',
            'KOP_bunga_per_bulan',
            'KOP_final_approval_level',
            'KOP_approval_roles',
            'KOP_max_topup_cicilan',
            'KOP_max_topup_cicilan_adm',
            'KOP_max_paket_anggota',
        ])->delete();

        // Data paket pinjaman
        // NOTE: name = identifier (disimpan di DB), value = label (ditampilkan, max 10 char)
        $paketData = [
            [
                'idenum' => 'KOP_paket',
                'name' => '0',
                'value' => 'Auto Gen',
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Data tenor pinjaman
        // NOTE: name = nilai yang dikirim ke backend, value = label yang ditampilkan di frontend
        $tenorData = [
            [
                'idenum' => 'KOP_tenor',
                'name' => '6',
                'value' => '6 Bulan',
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            [
                'idenum' => 'KOP_tenor',
                'name' => '10',
                'value' => '10 Bulan',
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            [
                'idenum' => 'KOP_tenor',
                'name' => '12',
                'value' => '12 Bulan',
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Hapus data lama sebelum insert yang baru
        DB::table('sys_enum')->where('idenum', 'KOP_tenor')->delete();

        // Data jenis pengajuan
        // NOTE: name = nilai yang dikirim ke backend, value = label yang ditampilkan di frontend
        $jenisData = [
            [
                'idenum' => 'KOP_jenis_pengajuan',
                'name' => 'baru',
                'value' => 'Baru',
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            [
                'idenum' => 'KOP_jenis_pengajuan',
                'name' => 'top_up',
                'value' => 'Top Up',
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Hapus data lama sebelum insert yang baru
        DB::table('sys_enum')->where('idenum', 'KOP_jenis_pengajuan')->delete();

        // Data jenis kelamin
        $jenisKelaminData = [
            [
                'idenum' => 'KOP_jenis_kelamin',
                'name' => 'L',
                'value' => 'Laki-laki',
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
            [
                'idenum' => 'KOP_jenis_kelamin',
                'name' => 'P',
                'value' => 'Perempuan',
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
                'user_create' => 'seeder',
                'user_update' => 'seeder',
            ],
        ];

        // Data enum lainnya
        // NOTE: name = identifier (disimpan di DB), value = label (ditampilkan, max 10 char)
        $enumLainnya = [
            // simpanan
            ['idenum' => 'KOP_simpanan', 'name' => '25000', 'value' => 'Wajib', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['idenum' => 'KOP_simpanan', 'name' => '50000', 'value' => 'Pokok', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // shuprs (proporsi SHU - simpanan)
            ['idenum' => 'KOP_shuprs', 'name' => '35.00', 'value' => 'SHU 35%', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // shuprs_bunga (proporsi SHU - bunga)
            ['idenum' => 'KOP_shuprs_bunga', 'name' => '40.00', 'value' => 'Bunga 40%', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // isbayar
            ['idenum' => 'KOP_isbayar', 'name' => '1', 'value' => 'Bayar', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['idenum' => 'KOP_isbayar', 'name' => '0', 'value' => 'Belum', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // nominal_per_paket
            ['idenum' => 'KOP_nominal_per_paket', 'name' => '500000', 'value' => '500K', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // bunga_per_bulan
            ['idenum' => 'KOP_bunga_per_bulan', 'name' => '1.0', 'value' => '1%', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // final_approval_level
            ['idenum' => 'KOP_final_approval_level', 'name' => '3', 'value' => 'Level 3', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // approval_roles
            ['idenum' => 'KOP_approval_roles', 'name' => 'kadmin', 'value' => 'Ketua Adm', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['idenum' => 'KOP_approval_roles', 'name' => 'akredt', 'value' => 'Adm Kredit', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['idenum' => 'KOP_approval_roles', 'name' => 'ketuum', 'value' => 'Ketua Umum', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // max_topup_cicilan
            ['idenum' => 'KOP_max_topup_cicilan', 'name' => '2', 'value' => 'Max 2x', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['idenum' => 'KOP_max_topup_cicilan_adm', 'name' => '3', 'value' => 'Max 3x', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // max_paket_anggota (max paket yang bisa dipilih anggota di form pengajuan)
            ['idenum' => 'KOP_max_paket_anggota', 'name' => '40', 'value' => '40 Paket', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // bank
            ['idenum' => 'KOP_bank', 'name' => 'BCA', 'value' => '01', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['idenum' => 'KOP_bank', 'name' => 'BRI', 'value' => '02', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['idenum' => 'KOP_bank', 'name' => 'Mandiri', 'value' => '03', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
        ];

        // Insert semua data
        DB::table('sys_enum')->insert(array_merge($paketData, $tenorData, $jenisData, $jenisKelaminData, $enumLainnya));

        $this->command->info('   ✓ Created '.count($paketData).' paket pinjaman enum');
        $this->command->info('   ✓ Created '.count($tenorData).' tenor pinjaman enum');
        $this->command->info('   ✓ Created '.count($jenisData).' jenis pengajuan enum');
        $this->command->info('   ✓ Created '.count($jenisKelaminData).' jenis kelamin enum');
        $this->command->info('   ✓ Created '.count($enumLainnya).' enum lainnya (simpanan, shuprs, isbayar, max_topup_cicilan)');
        $this->command->info('✅ Koperasi Enum Data seeded successfully!');
    }
}
