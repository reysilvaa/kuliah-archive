<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KoperasiTableSeeder extends Seeder
{
    public function run(): void
    {
        // Delete existing data - sesuai menu structure yang baru
        $menuToDelete = [
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP101'],
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP102'],
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP103'],
            ['gmenu' => 'KOP002', 'dmenu' => 'KOP201'],
            ['gmenu' => 'KOP002', 'dmenu' => 'KOP202'],
            ['gmenu' => 'KOP003', 'dmenu' => 'KOP301'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP401'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP402'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP403'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP404'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP405'],
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP406'], // Deposito
            ['gmenu' => 'KOP006', 'dmenu' => 'KOP601'], // Report Rekap
            // ['gmenu' => 'KOP004', 'dmenu' => 'KOP405'],
            // ['gmenu' => 'KOP005', 'dmenu' => 'KOP501'],
        ];

        foreach ($menuToDelete as $menu) {
            DB::table('sys_table')->where($menu)->delete();
        }

        // Define table configurations with compact structure
        $configs = [
            // KOP101 - Data Anggota
            'KOP101' => [
                'gmenu' => 'KOP001',
                'fields' => [
                    ['field' => 'nik', 'alias' => 'NIK (No Induk Karyawan)', 'type' => 'search', 'length' => '16', 'validate' => 'required|unique:mst_anggota,nik', 'primary' => '1', 'position' => '3', 'query' => "select nik as value, concat(nik, ' - ', nama_lengkap) as name from mst_karyawan where isactive = '1' order by nama_lengkap"],
                    ['field' => 'user_id', 'alias' => 'User', 'type' => 'enum', 'length' => '11', 'validate' => 'nullable|unique:mst_anggota,user_id', 'query' => 'select id as value, email as name from users', 'position' => '4'],
                    ['field' => 'nama_lengkap', 'alias' => 'Nama Lengkap', 'type' => 'string', 'length' => '100', 'validate' => 'required', 'position' => '3', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'jenis_kelamin', 'alias' => 'Jenis Kelamin', 'type' => 'string', 'length' => '1', 'validate' => 'required', 'query' => "select 'L' as value, 'Laki-laki' as name union select 'P' as value, 'Perempuan' as name", 'position' => '3', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'tanggal_lahir', 'alias' => 'Tanggal Lahir', 'type' => 'date', 'validate' => 'nullable', 'position' => '3', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'no_telp', 'alias' => 'No Telp', 'type' => 'string', 'length' => '15', 'validate' => 'nullable', 'position' => '3', 'filter' => '1'],
                    ['field' => 'email', 'alias' => 'Email', 'type' => 'string', 'length' => '255', 'validate' => 'nullable|email', 'position' => '3', 'filter' => '0'],
                    ['field' => 'alamat', 'alias' => 'Alamat', 'type' => 'text', 'length' => '255', 'validate' => 'nullable', 'position' => '3', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'tanggal_bergabung', 'alias' => 'Tanggal Bergabung', 'type' => 'date', 'validate' => 'nullable', 'default' => 'now()', 'position' => '3', 'filter' => '1'],
                    ['field' => 'departemen', 'alias' => 'Departemen', 'type' => 'string', 'length' => '50', 'validate' => 'nullable', 'position' => '4', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'jabatan', 'alias' => 'Jabatan', 'type' => 'string', 'length' => '50', 'validate' => 'nullable', 'position' => '4', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'bagian', 'alias' => 'Bagian', 'type' => 'string', 'length' => '255', 'validate' => 'nullable', 'position' => '4', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'no_rekening', 'alias' => 'No Rekening', 'type' => 'string', 'length' => '20', 'validate' => 'nullable', 'position' => '4', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'nama_bank', 'alias' => 'Nama Bank', 'type' => 'string', 'length' => '50', 'validate' => 'nullable', 'position' => '4', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'nama_pemilik_rekening', 'alias' => 'Nama Pemilik Rekening', 'type' => 'string', 'length' => '100', 'validate' => 'nullable', 'position' => '4', 'class' => 'readonly', 'filter' => '0'],
                    ['field' => 'foto_ktp', 'alias' => 'Foto KTP', 'type' => 'image', 'length' => '2048', 'validate' => 'nullable|mimes:png,PNG,jpg,JPG,jpeg,JPEG|file|max:2048', 'default' => 'noimage.png', 'position' => '4'],
                    ['field' => 'create_user_access', 'alias' => 'Buat Akses Login', 'type' => 'checkbox', 'validate' => 'nullable|in:0,1', 'position' => '4', 'list' => '0', 'show' => '0'],
                    $this->getActiveField(),
                ],
            ],

            // KOP102 - Master Karyawan (dari mst_karyawan)
            'KOP102' => [
                'gmenu' => 'KOP001',
                'fields' => [
                    ['field' => 'nik', 'alias' => 'NIK', 'type' => 'string', 'length' => '25', 'validate' => 'required', 'primary' => '1', 'default' => 'KOP_paket', 'show' => '0'],
                    ['field' => 'nama_lengkap', 'alias' => 'Nama Lengkap', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'jenis_kelamin', 'alias' => 'Jenis Kelamin', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'tanggal_lahir', 'alias' => 'Tanggal Lahir', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'alamat', 'alias' => 'Alamat', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'departemen', 'alias' => 'Departemen', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'jabatan', 'alias' => 'Jabatan', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'bagian', 'alias' => 'Bagian', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'no_rekening', 'alias' => 'No Rekening', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'nama_bank', 'alias' => 'Nama Bank', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'nama_pemilik_rekening', 'alias' => 'Nama Pemilik Rekening', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'no_ktp', 'alias' => 'No KTP', 'type' => 'string', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'foto_ktp', 'alias' => 'Foto KTP', 'type' => 'image', 'length' => '10', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'email', 'alias' => 'Email', 'type' => 'string', 'length' => '255', 'validate' => 'nullable|email', 'position' => '5'],
                    $this->getActiveField(),
                ],
            ],

            // KOP103 - Periode Pencairan
            'KOP103' => [
                'gmenu' => 'KOP001',
                'fields' => [
                    ['field' => 'id', 'alias' => 'ID Periode', 'type' => 'string', 'length' => '255', 'validate' => 'unique:mst_periode,id', 'primary' => '1', 'list' => '0', 'show' => '0'],
                    ['field' => 'tahun', 'alias' => 'Tahun', 'type' => 'number', 'length' => '4', 'validate' => 'required|numeric|max:2100', 'default' => date('Y'), 'list' => '1', 'show' => '1', 'position' => '3'],
                    ['field' => 'periode_pencairan', 'alias' => 'Periode Pencairan', 'type' => 'string', 'length' => '6', 'validate' => 'nullable', 'list' => '1', 'show' => '1'],
                    $this->getActiveField(),
                ],
            ],

            // KOP201 - Pengajuan Pinjaman (Layout Manual)
            'KOP201' => [
                'gmenu' => 'KOP002',
                'fields' => [
                    ['field' => 'nomor_pinjaman', 'alias' => 'Nomor Pinjaman', 'type' => 'string', 'length' => '255', 'validate' => 'required|unique:trs_pinjaman,nomor_pinjaman', 'primary' => '1'],
                    ['field' => 'nik', 'alias' => 'NIK Anggota', 'type' => 'search', 'length' => '255', 'validate' => 'required', 'query' => "select nik as value, concat(nik, ' - ', nama_lengkap) as name from mst_anggota where isactive = '1'", 'position' => '3'],
                    ['field' => 'nik', 'alias' => 'Nama Anggota', 'type' => 'join', 'length' => '100', 'validate' => 'nullable', 'list' => '1', 'show' => '1', 'filter' => '0', 'query' => "select nama_lengkap from mst_anggota where nik = ", 'position' => '3'],
                    ['field' => 'status', 'alias' => 'Status', 'type' => 'enum', 'length' => '2', 'validate' => 'required', 'default' => '0', 'list' => '1', 'query' => "select '0' as value, 'Pending' as name union select '1' as value, 'Approved Admin 1' as name union select '2' as value, 'Approved Admin 2' as name union select '3' as value, 'Approved Ketua Umum' as name union select '4' as value, 'Sudah di Transfer' as name union select '5' as value, 'Pinjaman Selesai' as name union select '-1' as value, 'Ditolak' as name", 'position' => '4'],
                    ['field' => 'periode_pencairan', 'alias' => 'Periode Pencairan', 'type' => 'search', 'length' => '255', 'validate' => 'required', 'query' => "select periode_pencairan as value, concat(substring(periode_pencairan, 1, 2), '/', substring(periode_pencairan, 3, 4), ' - ', case substring(periode_pencairan, 1, 2) when '01' then 'Januari' when '02' then 'Februari' when '03' then 'Maret' when '04' then 'April' when '05' then 'Mei' when '06' then 'Juni' when '07' then 'Juli' when '08' then 'Agustus' when '09' then 'September' when '10' then 'Oktober' when '11' then 'November' when '12' then 'Desember' end, ' ', substring(periode_pencairan, 3, 4)) as name from mst_periode where isactive = '1' order by periode_pencairan asc", 'position' => '3'],
                    ['field' => 'tenor_pinjaman', 'alias' => 'Tenor Pinjaman', 'type' => 'enum', 'length' => '50', 'validate' => 'required', 'query' => "select name as value, value as name from sys_enum where idenum = 'KOP_tenor' and isactive = '1' order by cast(substring_index(name, ' ', 1) as unsigned)", 'position' => '3'],
                    ['field' => 'jumlah_paket_dipilih', 'alias' => 'Jumlah Paket Dipilih', 'type' => 'number', 'length' => '11', 'validate' => 'required|min:1', 'position' => '3'],
                    ['field' => 'nominal_pinjaman', 'alias' => 'Nominal Pinjaman', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'show' => '1', 'list' => '0', 'position' => '4'],
                    ['field' => 'bunga_pinjaman', 'alias' => 'Bunga Pinjaman', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'show' => '1', 'list' => '0', 'position' => '4'],
                    ['field' => 'total_pinjaman', 'alias' => 'Total Pinjaman', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'show' => '1', 'list' => '0', 'position' => '4'],
                    ['field' => 'tujuan_pinjaman', 'alias' => 'Tujuan Pinjaman', 'type' => 'text', 'length' => '500', 'validate' => 'required', 'position' => '3'],
                    ['field' => 'jenis_pengajuan', 'alias' => 'Jenis Pengajuan', 'type' => 'enum', 'length' => '10', 'validate' => 'required', 'default' => 'baru', 'query' => "select 'baru' as value, 'Pinjaman Baru' as name union select 'top_up' as value, 'Top Up' as name", 'position' => '4'],
                    ['field' => 'catatan_approval', 'alias' => 'Catatan Approval', 'type' => 'text', 'length' => '500', 'validate' => 'nullable', 'show' => '0', 'list' => '0'],
                    ['field' => 'tanggal_pengajuan', 'alias' => 'Tanggal Pengajuan', 'type' => 'datetime', 'validate' => 'required', 'default' => 'now()', 'position' => '4'],
                    ['field' => 'tanggal_approval', 'alias' => 'Tanggal Approval', 'type' => 'datetime', 'validate' => 'nullable'],
                    // Transfer-related fields for Admin Transfer role (show view only)
                    ['field' => 'nominal_transfer', 'alias' => 'Nominal Pencairan', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'show' => '1', 'list' => '0', 'position' => '4'],
                    ['field' => 'bukti_transfer', 'alias' => 'Bukti Transfer', 'type' => 'image', 'length' => '255', 'validate' => 'nullable|mimes:png,PNG,jpg,JPG,jpeg,JPEG,pdf,PDF|file|max:2048', 'show' => '0', 'list' => '0'],
                    ['field' => 'tanggal_transfer', 'alias' => 'Tanggal Transfer', 'type' => 'datetime', 'validate' => 'nullable', 'show' => '0', 'list' => '0'],
                    ['field' => 'kesalahan_bukti_transfer', 'alias' => 'Bukti Transfer (Upload Ulang)', 'type' => 'image', 'length' => '2048', 'validate' => 'nullable|mimes:png,PNG,jpg,JPG,jpeg,JPEG|file|max:2048', 'show' => '0', 'list' => '0'],
                    ['field' => 'tanggal_salah_transfer', 'alias' => 'Tanggal Upload Ulang', 'type' => 'datetime', 'validate' => 'nullable', 'show' => '0', 'list' => '0'],
                    $this->getActiveField(),
                ],
            ],

            // KOP202 - Pelunasan Manual (Layout Manual - menggunakan data dari trs_pinjaman)
            'KOP202' => [
                'gmenu' => 'KOP002',
                'fields' => [
                    // Primary key
                    ['field' => 'nomor_pinjaman', 'alias' => 'Nomor Pinjaman', 'type' => 'string', 'length' => '255', 'validate' => 'required', 'primary' => '1', 'list' => '1', 'show' => '1', 'filter' => '1', 'position' => '3'],
                    // Position 3 - Left Column (Informasi Anggota)
                    ['field' => 'nik', 'alias' => 'NIK Anggota', 'type' => 'string', 'length' => '255', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '1', 'position' => '3'],
                    ['field' => 'periode_pencairan', 'alias' => 'Periode Pencairan', 'type' => 'string', 'length' => '255', 'validate' => 'nullable', 'list' => '1', 'show' => '1', 'filter' => '1', 'position' => '3'],
                    ['field' => 'tenor_pinjaman', 'alias' => 'Tenor Pinjaman', 'type' => 'enum', 'length' => '50', 'validate' => 'required', 'list' => '0', 'show' => '1', 'filter' => '0', 'query' => "select name as value, value as name from sys_enum where idenum = 'KOP_tenor' and isactive = '1' order by cast(substring_index(name, ' ', 1) as unsigned)", 'position' => '3'],
                    ['field' => 'status', 'alias' => 'Status Pinjaman', 'type' => 'enum', 'length' => '2', 'validate' => 'required', 'default' => '0', 'list' => '1', 'show' => '1', 'query' => "select '0' as value, 'Pending' as name union select '1' as value, 'Approved Admin 1' as name union select '2' as value, 'Approved Admin 2' as name union select '3' as value, 'Approved Ketua Umum' as name union select '4' as value, 'Pinjaman Berjalan' as name union select '5' as value, 'Pinjaman Lunas' as name union select '-1' as value, 'Ditolak' as name", 'position' => '3'],
                    // Position 4 - Right Column (Detail Pinjaman)
                    ['field' => 'nominal_pinjaman', 'alias' => 'Nominal Pinjaman', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '4'],
                    ['field' => 'bunga_pinjaman', 'alias' => 'Bunga Pinjaman', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'list' => '0', 'show' => '1', 'filter' => '0', 'position' => '4'],
                    ['field' => 'total_pinjaman', 'alias' => 'Total Pinjaman', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '4'],
                    // Additional fields for list view
                    ['field' => 'tanggal_pengajuan', 'alias' => 'Tanggal Pengajuan', 'type' => 'datetime', 'validate' => 'required', 'default' => 'now()', 'list' => '1', 'show' => '0', 'filter' => '1'],
                    // Hidden fields (not displayed but may be needed)
                    ['field' => 'jumlah_paket_dipilih', 'alias' => 'Jumlah Paket Dipilih', 'type' => 'number', 'length' => '11', 'validate' => 'required|min:1', 'list' => '0', 'show' => '0', 'filter' => '0'],
                    ['field' => 'tujuan_pinjaman', 'alias' => 'Tujuan Pinjaman', 'type' => 'text', 'length' => '500', 'validate' => 'required', 'list' => '0', 'show' => '0', 'filter' => '0'],
                    ['field' => 'jenis_pengajuan', 'alias' => 'Jenis Pengajuan', 'type' => 'enum', 'length' => '10', 'validate' => 'required', 'default' => 'baru', 'query' => "select 'baru' as value, 'Pinjaman Baru' as name union select 'top_up' as value, 'Top Up' as name", 'list' => '0', 'show' => '0', 'filter' => '0'],
                    $this->getActiveField(),
                ],
            ],

            // KOP401 - Potongan
            'KOP401' => [
                'gmenu' => 'KOP004',
                'fields' => [
                    ['field' => 'periode', 'alias' => 'Periode', 'type' => 'text', 'length' => '7', 'validate' => 'required'],
                    ['field' => 'nik', 'alias' => 'NIK Anggota', 'type' => 'enum', 'length' => '16', 'validate' => 'required', 'query' => "select nik as value, concat(nik, ' - ', nama_lengkap) as name from mst_anggota where isactive = '1'"],
                    ['field' => 'nik', 'alias' => 'Nama Anggota', 'type' => 'join', 'length' => '100', 'validate' => 'nullable', 'list' => '1', 'query' => "select nama_lengkap from mst_anggota where nik = "],
                    ['field' => 'angsuran_ke', 'alias' => 'Angsuran Ke', 'type' => 'number', 'length' => '3', 'default' => '1', 'validate' => 'required|min:1'],
                    ['field' => 'simpanan', 'alias' => 'Simpanan', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'default' => '0'],
                    ['field' => 'cicilan_pinjaman', 'alias' => 'Cicilan Pinjaman', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'default' => '0'],
                    ['field' => 'total_potongan', 'alias' => 'Total Potongan', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required'],
                    ['field' => 'keterangan', 'alias' => 'Keterangan', 'type' => 'text', 'length' => '255', 'validate' => 'nullable'],
                    $this->getActiveField(),
                ],
            ],

            // KOP402 - Cicilan (System Layout)
            'KOP402' => [
                'gmenu' => 'KOP004',
                'fields' => [
                    // Position 1 - Header (Bagian Kiri): Nomor Pinjaman dan NIK
                    ['field' => 'nomor_pinjaman', 'alias' => 'Nomor Pinjaman', 'type' => 'string', 'length' => '20', 'validate' => 'required', 'primary' => '1', 'position' => '1', 'list' => '1', 'show' => '1', 'filter' => '1', 'query' => "SELECT DISTINCT p.nomor_pinjaman, p.nik, a.nama_lengkap FROM trs_pinjaman p JOIN mst_anggota a ON p.nik = a.nik JOIN trs_cicilan c ON c.nomor_pinjaman = p.nomor_pinjaman AND c.nik = p.nik WHERE p.status = '3' OR p.status = '4' OR p.status='5'AND p.isactive = '1' AND c.isactive = '1' ORDER BY p.nomor_pinjaman ASC LIMIT 0, 25"],
                    ['field' => 'nik', 'alias' => 'NIK', 'type' => 'string', 'length' => '16', 'validate' => 'required', 'primary' => '1', 'position' => '1', 'list' => '1', 'show' => '1', 'filter' => '1'],

                    // Position 2 - Detail (Bagian Kanan): Detail Cicilan
                    ['field' => 'periode', 'alias' => 'Periode', 'type' => 'string', 'length' => '7', 'validate' => 'required', 'primary' => '1', 'position' => '2', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'angsuran_ke', 'alias' => 'Angsuran Ke', 'type' => 'number', 'length' => '3', 'validate' => 'required|min:1', 'position' => '2', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'nominal_pokok', 'alias' => 'Nominal Pokok', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'position' => '2', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'bunga_rp', 'alias' => 'Bunga (Rp)', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'position' => '2', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'isbayar', 'alias' => 'Status Bayar', 'type' => 'enum', 'length' => '1', 'default' => '0', 'validate' => 'required', 'position' => '2', 'list' => '1', 'show' => '1', 'filter' => '1', 'query' => "select name as value, value as name from sys_enum where idenum = 'KOP_isbayar' and isactive = '1'"],
                    array_merge($this->getActiveField(), ['type' => 'hidden', 'position' => '2']),
                ],
            ],

            // KOP403 - SHU (Layout Manual - menggunakan data dari trs_shu)
            'KOP403' => [
                'gmenu' => 'KOP004',
                'fields' => [
                    // Primary key (composite: periode|nik)
                    ['field' => 'periode', 'alias' => 'Periode', 'type' => 'string', 'length' => '7', 'validate' => 'required', 'primary' => '1', 'list' => '1', 'show' => '1', 'filter' => '1', 'position' => '3'],
                    ['field' => 'nik', 'alias' => 'NIK Anggota', 'type' => 'enum', 'length' => '16', 'validate' => 'required', 'primary' => '1', 'list' => '1', 'show' => '1', 'filter' => '1', 'query' => "select nik as value, concat(nik, ' - ', nama_lengkap) as name from mst_anggota where isactive = '1'", 'position' => '3'],
                    // Position 3 - Left Column (Informasi Anggota)
                    ['field' => 'simpanan_total', 'alias' => 'Total Simpanan', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'default' => '0', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '3'],
                    ['field' => 'bunga_total', 'alias' => 'Total Bunga', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'default' => '0', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '3'],
                    // Position 4 - Right Column (Detail SHU)
                    ['field' => 'hasil_persen_simpanan', 'alias' => 'Hasil % Simpanan', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '4'],
                    ['field' => 'hasil_persen_bunga', 'alias' => 'Hasil % Bunga', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '4'],
                    ['field' => 'total_shu', 'alias' => 'Total SHU', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '4'],
                    // Hidden fields (not displayed but may be needed)
                    ['field' => 'id', 'alias' => 'ID', 'type' => 'primarykey', 'length' => '11', 'primary' => '0', 'list' => '0', 'show' => '0', 'filter' => '0'],
                    $this->getActiveField(),
                ],
            ],

            // KOP404 - Debit Kredit
            'KOP404' => [
                'gmenu' => 'KOP004',
                'fields' => [
                    ['field' => 'id_transaksi', 'alias' => 'ID Transaksi', 'type' => 'text', 'length' => '20', 'validate' => '', 'primary' => '1', 'generateid' => '1', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'tanggal', 'alias' => 'Tanggal', 'type' => 'date', 'validate' => 'required|date', 'default' => 'now()', 'position' => '3', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'type', 'alias' => 'Tipe Transaksi', 'type' => 'enum', 'length' => '10', 'validate' => 'required|in:debit,kredit', 'query' => "select 'debit' as value, 'Debit - Pemasukan' as name union select 'kredit' as value, 'Kredit - Pengeluaran' as name", 'position' => '3', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'nominal', 'alias' => 'Nominal', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required|numeric|min:1|max:1000000000', 'position' => '3', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'keterangan', 'alias' => 'Keterangan', 'type' => 'text', 'length' => '500', 'validate' => 'required|string|min:10|max:500', 'position' => '4', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'bukti_foto', 'alias' => 'Bukti Dokumen', 'type' => 'file', 'length' => '3072', 'validate' => 'nullable|mimes:png,PNG,jpg,JPG,jpeg,JPEG,pdf,PDF|file|max:3072', 'position' => '4', 'list' => '0', 'show' => '1', 'filter' => '0'],
                    $this->getActiveField(),
                ],
            ],

            // KOP405 - Pelunasan (Layout Manual - menggunakan data dari trs_pelunasan)
            'KOP405' => [
                'gmenu' => 'KOP004',
                'fields' => [
                    // Primary key
                    ['field' => 'id_transaksi', 'alias' => 'ID Transaksi', 'type' => 'string', 'length' => '255', 'validate' => 'required', 'primary' => '1', 'list' => '1', 'show' => '1', 'filter' => '1', 'position' => '3'],
                    // Position 3 - Left Column (Informasi Anggota)
                    ['field' => 'nomor_pinjaman', 'alias' => 'Nomor Pinjaman', 'type' => 'string', 'length' => '255', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '1', 'position' => '3'],
                    ['field' => 'nik', 'alias' => 'NIK Anggota', 'type' => 'string', 'length' => '255', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '1', 'position' => '3'],
                    ['field' => 'nik', 'alias' => 'Nama Anggota', 'type' => 'join', 'length' => '100', 'validate' => 'nullable', 'list' => '1', 'query' => "select nama_lengkap from mst_anggota where nik = "],

                    ['field' => 'periode', 'alias' => 'Periode', 'type' => 'string', 'length' => '255', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '1', 'position' => '3'],
                    ['field' => 'sts', 'alias' => 'Status Pelunasan', 'type' => 'enum', 'length' => '20', 'validate' => 'required', 'default' => 'pending', 'list' => '1', 'show' => '1', 'query' => "select 'pending' as value, 'Menunggu Persetujuan' as name union select 'approve' as value, 'Disetujui' as name union select 'rejected' as value, 'Ditolak' as name", 'position' => '3'],
                    // Position 4 - Right Column (Detail Pelunasan)
                    ['field' => 'nominal', 'alias' => 'Nominal Pelunasan', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'sub' => 'Rp.', 'validate' => 'required', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '4'],
                    ['field' => 'bukti', 'alias' => 'Bukti Pembayaran', 'type' => 'image', 'length' => '255', 'validate' => 'nullable', 'list' => '1', 'show' => '1', 'filter' => '0', 'position' => '4'],
                    ['field' => 'created_at', 'alias' => 'Tanggal Pengajuan', 'type' => 'datetime', 'validate' => 'required', 'default' => 'now()', 'list' => '0', 'show' => '1', 'filter' => '0'],
                    // Hidden fields (not displayed but may be needed)
                    ['field' => 'updated_at', 'alias' => 'Tanggal Update', 'type' => 'datetime', 'validate' => 'nullable', 'list' => '0', 'show' => '0', 'filter' => '0'],
                    ['field' => 'user_create', 'alias' => 'User Create', 'type' => 'string', 'length' => '255', 'validate' => 'nullable', 'list' => '0', 'show' => '0', 'filter' => '0'],
                    ['field' => 'user_update', 'alias' => 'User Update', 'type' => 'string', 'length' => '255', 'validate' => 'nullable', 'list' => '0', 'show' => '0', 'filter' => '0'],
                    $this->getActiveField(),
                ],
            ],
            // KOP301 - Pengaturan Sistem (sys_enum KOP_*) - Layout System
            'KOP301' => [
                'gmenu' => 'KOP003',
                'fields' => [
                    // Position 1 - Header (Bagian Kiri): List Kategori Enum
                    ['field' => 'idenum', 'alias' => 'Kategori', 'type' => 'char', 'length' => '25', 'validate' => 'required', 'primary' => '1', 'position' => '1', 'list' => '1', 'show' => '1', 'filter' => '1', 'query' => "select distinct idenum, concat(idenum, ' (', count(*), ')') as name from sys_enum where idenum LIKE 'KOP_%' group by idenum order by idenum"],

                    // Position 2 - Detail (Bagian Kanan): Detail per Kategori + ID Generate Preview
                    ['field' => 'value', 'alias' => 'Value', 'type' => 'string', 'length' => '255', 'validate' => 'required', 'primary' => '1', 'position' => '2', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    ['field' => 'name', 'alias' => 'Name', 'type' => 'string', 'length' => '255', 'validate' => 'required', 'position' => '2', 'list' => '1', 'show' => '1', 'filter' => '1'],
                    array_merge($this->getActiveField(), ['type' => 'enum', 'position' => '2']),
                ],
            ],

            // KOP601 - Report Rekap Headers (Debit Kredit)
            'KOP601' => [
                'gmenu' => 'KOP006',
                'fields' => [
                    ['field' => 'id_transaksi', 'alias' => 'ID Transaksi', 'type' => 'text', 'position' => '1', 'note' => 'debitkredit'],
                    ['field' => 'tanggal_formatted', 'alias' => 'Tanggal', 'type' => 'text', 'position' => '1', 'note' => 'debitkredit'],
                    ['field' => 'type', 'alias' => 'Jenis', 'type' => 'text', 'position' => '1', 'note' => 'debitkredit'],
                    ['field' => 'nominal', 'alias' => 'Nominal', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'debitkredit'],
                    ['field' => 'keterangan', 'alias' => 'Keterangan', 'type' => 'text', 'position' => '1', 'note' => 'debitkredit'],
                    ['field' => 'user_create', 'alias' => 'User Create', 'type' => 'text', 'position' => '1', 'note' => 'debitkredit'],
                    ['field' => 'created_at_formatted', 'alias' => 'Dibuat Pada', 'type' => 'text', 'position' => '1', 'note' => 'debitkredit'],

                    // Pinjaman Headers
                    ['field' => 'nomor_pinjaman', 'alias' => 'Nomor Pinjaman', 'type' => 'text', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'periode_formatted', 'alias' => 'Periode', 'type' => 'text', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'tanggal_pengajuan', 'alias' => 'Tanggal Pengajuan', 'type' => 'date', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'nik', 'alias' => 'NIK', 'type' => 'text', 'position' => '1', 'note' => 'pinjaman,potongan,shu'],
                    ['field' => 'nama_lengkap', 'alias' => 'Nama Lengkap', 'type' => 'text', 'position' => '1', 'note' => 'pinjaman,potongan,shu'],
                    ['field' => 'no_rekening', 'alias' => 'No Rekening', 'type' => 'text', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'nama_pemilik_rekening', 'alias' => 'Nama Pemilik Rekening', 'type' => 'text', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'nama_bank', 'alias' => 'Nama Bank', 'type' => 'text', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'jumlah_paket', 'alias' => 'Jumlah Paket Dipilih', 'type' => 'number', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'nominal_transfer', 'alias' => 'Nominal Transfer', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'bunga_pinjaman', 'alias' => 'Bunga Pinjaman', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'total_pinjaman', 'alias' => 'Total Pinjaman', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'status', 'alias' => 'Status', 'type' => 'text', 'position' => '1', 'note' => 'pinjaman'],
                    ['field' => 'tanggal_transfer', 'alias' => 'Tanggal Transfer', 'type' => 'date', 'position' => '1', 'note' => 'pinjaman'],

                    // Potongan Headers
                    ['field' => 'periode_formatted', 'alias' => 'Periode', 'type' => 'text', 'position' => '1', 'note' => 'potongan'],
                    ['field' => 'simpanan', 'alias' => 'Simpanan', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'potongan'],
                    ['field' => 'cicilan_pinjaman', 'alias' => 'Cicilan Pinjaman', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'potongan'],
                    ['field' => 'total_potongan', 'alias' => 'Total Potongan', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'potongan'],

                    // SHU Headers
                    ['field' => 'periode_formatted', 'alias' => 'Periode', 'type' => 'text', 'position' => '1', 'note' => 'shu'],
                    ['field' => 'simpanan_total', 'alias' => 'Simpanan Total', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'shu'],
                    ['field' => 'bunga_total', 'alias' => 'Bunga Total', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'shu'],
                    ['field' => 'hasil_persen_simpanan', 'alias' => 'Hasil % Simpanan', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'shu'],
                    ['field' => 'hasil_persen_bunga', 'alias' => 'Hasil % Bunga', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'shu'],
                    ['field' => 'total_shu', 'alias' => 'Total SHU', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'shu'],

                    // Transfer Headers (Pinjaman dengan Status 3 - Sudah Ditransfer)
                    ['field' => 'nomor_pinjaman', 'alias' => 'Nomor Pinjaman', 'type' => 'text', 'position' => '1', 'note' => 'transfer'],
                    ['field' => 'periode_pencairan', 'alias' => 'Periode', 'type' => 'text', 'position' => '1', 'note' => 'transfer'],
                    ['field' => 'nik', 'alias' => 'NIK', 'type' => 'text', 'position' => '1', 'note' => 'transfer'],
                    ['field' => 'nama', 'alias' => 'Nama Lengkap', 'type' => 'text', 'position' => '1', 'note' => 'transfer'],
                    ['field' => 'no_rekening', 'alias' => 'No Rekening', 'type' => 'text', 'position' => '1', 'note' => 'transfer'],
                    ['field' => 'nama_pemilik_rekening', 'alias' => 'Nama Pemilik Rekening', 'type' => 'text', 'position' => '1', 'note' => 'transfer'],
                    ['field' => 'nama_bank', 'alias' => 'Nama Bank', 'type' => 'text', 'position' => '1', 'note' => 'transfer'],
                    ['field' => 'nominal_transfer', 'alias' => 'Nominal Transfer', 'type' => 'currency', 'decimals' => '0', 'sub' => 'Rp.', 'position' => '1', 'note' => 'transfer'],
                    ['field' => 'tanggal_transfer', 'alias' => 'Tanggal Transfer', 'type' => 'date', 'position' => '1', 'note' => 'transfer'],
                ],
            ],

            // KOP406 - Deposito
            'KOP406' => [
                'gmenu' => 'KOP004',
                'fields' => [
                    ['field' => 'id_deposito', 'alias' => 'ID Deposito', 'type' => 'string', 'length' => '36', 'validate' => 'required|unique:trs_deposito,id_deposito', 'primary' => '1', 'generateid' => 'KOP406'],
                    ['field' => 'bank', 'alias' => 'Bank', 'type' => 'enum', 'length' => '2', 'decimals' => '2', 'validate' => 'required', 'position' => '3', 'query' => "select value, name from sys_enum where idenum = 'KOP_bank' and isactive = '1'", 'filter' => '1'],
                    ['field' => 'tanggal', 'alias' => 'Tanggal Deposito', 'type' => 'date', 'validate' => 'required|date', 'default' => 'now()', 'position' => '3', 'filter' => '1'],
                    ['field' => 'deskripsi', 'alias' => 'Deskripsi', 'type' => 'text', 'length' => '255', 'validate' => 'required|max:255', 'position' => '4'],
                    ['field' => 'nominal', 'alias' => 'Nominal Deposito', 'type' => 'currency', 'length' => '15', 'decimals' => '2', 'validate' => 'required|numeric|min:0', 'position' => '4', 'sub' => 'Rp.'],
                    $this->getActiveField(),
                ],
            ],

        ];
        // Insert all configurations
        foreach ($configs as $dmenu => $config) {
            $this->insertTableConfig($dmenu, $config);
        }
    }

    private function insertTableConfig($dmenu, $config)
    {
        $urut = 1;
        foreach ($config['fields'] as $field) {
            $data = array_merge([
                'gmenu' => $config['gmenu'],
                'dmenu' => $dmenu,
                'urut' => $urut++,
                'decimals' => '0',
                'default' => '',
                'validate' => '',
                'primary' => '0',
                'filter' => '1',
                'list' => '1',
                'show' => '1',
                'position' => '2',
                'sub' => '',
                'query' => '',
            ], $field);

            // Set defaults for primary key fields
            if ($field['type'] === 'primarykey') {
                $data = array_merge($data, [
                    'filter' => '0',
                    'list' => '0',
                    'show' => '0',
                    'position' => '1',
                ]);
            }

            DB::table('sys_table')->insert($data);
        }
    }

    private function getActiveField()
    {
        return [
            'field' => 'isactive',
            'alias' => 'Status Aktif',
            'type' => 'enum',
            'length' => '1',
            'default' => '1',
            'filter' => '1',
            'list' => '1',
            'show' => '1',
            'query' => "select value, name from sys_enum where idenum = 'isactive' and isactive = '1'",
        ];
    }
}
