<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KoperasiMenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Delete existing data first (urutan penting karena foreign key)
        $koperasiMenus = ['KOP101', 'KOP102', 'KOP103', 'KOP201', 'KOP202', 'KOP301', 'KOP302', 'KOP303', 'KOP401', 'KOP402', 'KOP403', 'KOP404', 'KOP405', 'KOP406', 'KOP601'];

        DB::table('sys_auth')->whereIn('dmenu', $koperasiMenus)->delete();
        DB::table('sys_table')->whereIn('dmenu', $koperasiMenus)->delete();
        DB::table('sys_dmenu')->whereIn('dmenu', $koperasiMenus)->delete();

        $koperasiGmenus = ['KOP001', 'KOP002', 'KOP003', 'KOP004', 'KOP006'];
        DB::table('sys_gmenu')->whereIn('gmenu', $koperasiGmenus)->delete();

        // Insert sys_gmenu (Group Menu) - sesuai struktur yang benar
        $gmenus = [
            ['gmenu' => 'KOP001', 'name' => 'Master Data', 'icon' => 'fas fa-database', 'urut' => 2, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP002', 'name' => 'Pinjaman', 'icon' => 'fas fa-money-bill-wave', 'urut' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP003', 'name' => 'Konfigurasi', 'icon' => 'fas fa-cogs', 'urut' => 4, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP004', 'name' => 'Keuangan', 'icon' => 'fas fa-coins', 'urut' => 5, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            // ['gmenu' => 'KOP005', 'name' => 'Pengguna', 'icon' => 'fas fa-users-cog', 'urut' => 6, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP006', 'name' => 'Report', 'icon' => 'fas fa-chart-bar', 'urut' => 6, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
        ];

        DB::table('sys_gmenu')->insert($gmenus);

        // Insert sys_dmenu (Detail Menu) - sesuai struktur yang benar
        $dmenus = [
            // KOP001 - Master Data
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP101', 'js' => '1', 'name' => 'Data Anggota', 'layout' => 'manual', 'url' => 'anggota', 'tabel' => 'mst_anggota', 'where' => null, 'icon' => 'fas fa-user-friends', 'urut' => 1, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP102', 'js' => '1', 'name' => 'Master Karyawan', 'layout' => 'master', 'url' => 'karyawan', 'tabel' => 'mst_karyawan', 'where' => null, 'icon' => 'fas fa-box', 'urut' => 2, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP103', 'js' => '1', 'name' => 'Periode Pencairan', 'layout' => 'manual', 'url' => 'periode', 'tabel' => 'mst_periode', 'where' => null, 'icon' => 'fas fa-calendar-alt', 'urut' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // KOP002 - Pinjaman
            ['gmenu' => 'KOP002', 'dmenu' => 'KOP201', 'js' => '1', 'name' => 'Pengajuan Pinjaman', 'layout' => 'manual', 'url' => 'pengajuanPinjaman', 'tabel' => 'trs_pinjaman', 'where' => null, 'icon' => 'fas fa-file-signature', 'urut' => 1, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP002', 'dmenu' => 'KOP202', 'js' => '1', 'name' => 'Pelunasan Manual', 'layout' => 'manual', 'url' => 'pelunasanmanual', 'tabel' => 'trs_pelunasan', 'where' => null, 'icon' => 'fas fa-file-invoice-dollar', 'urut' => 2, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // KOP003 - Konfigurasi
            ['gmenu' => 'KOP003', 'dmenu' => 'KOP301', 'js' => '1', 'name' => 'Pengaturan Sistem', 'layout' => 'system', 'url' => 'konfigurasi', 'tabel' => 'sys_enum', 'where' => "where idenum LIKE 'KOP_%'", 'icon' => 'fas fa-tools', 'urut' => 1, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // KOP004 - Keuangan
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP401', 'js' => '1', 'name' => 'Potongan', 'layout' => 'manual', 'url' => 'potongan', 'tabel' => 'trs_potongan', 'where' => null, 'icon' => 'fas fa-cut', 'urut' => 1, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP402', 'js' => '1', 'name' => 'Cicilan', 'layout' => 'system', 'url' => 'cicilan', 'tabel' => 'trs_cicilan', 'where' => null, 'icon' => 'fas fa-hand-holding-usd', 'urut' => 2, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP403', 'js' => '1', 'name' => 'SHU', 'layout' => 'manual', 'url' => 'shu', 'tabel' => 'trs_shu', 'where' => null, 'icon' => 'fas fa-trophy', 'urut' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP404', 'js' => '1', 'name' => 'Debit Kredit', 'layout' => 'manual', 'url' => 'debitkredit', 'tabel' => 'trs_debitkredit', 'where' => null, 'icon' => 'fas fa-exchange-alt', 'urut' => 4, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP405', 'js' => '1', 'name' => 'Pelunasan', 'layout' => 'manual', 'url' => 'pelunasan', 'tabel' => 'trs_pelunasan', 'where' => null, 'icon' => 'fas fa-check-circle', 'urut' => 5, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP406', 'js' => '0', 'name' => 'Deposito', 'layout' => 'master', 'url' => 'deposito', 'tabel' => 'trs_deposito', 'where' => null, 'icon' => 'fas fa-piggy-bank', 'urut' => 6, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // KOP005 - Pengguna
            // ['gmenu' => 'KOP005', 'dmenu' => 'KOP501', 'js' => '0', 'name' => 'Users', 'layout' => 'master', 'url' => 'users', 'tabel' => 'users', 'where' => null, 'icon' => 'fas fa-user', 'urut' => 1, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],

            // KOP006 - Report
            ['gmenu' => 'KOP006', 'dmenu' => 'KOP601', 'js' => '1', 'name' => 'Report Rekap', 'layout' => 'manual', 'url' => 'reportrekap', 'tabel' => null, 'where' => null, 'icon' => 'fas fa-file-alt', 'urut' => 1, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'seeder', 'user_update' => 'seeder'],
        ];

        DB::table('sys_dmenu')->insert($dmenus);
    }
}
