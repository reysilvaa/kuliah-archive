<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KoperasiAuthSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Delete existing data first - hapus sys_auth dulu karena foreign key
        $koperasiMenus = ['KOP101', 'KOP102', 'KOP103', 'KOP201', 'KOP202', 'KOP301', 'KOP401', 'KOP402', 'KOP403', 'KOP404', 'KOP405', 'KOP601'];

        DB::table('sys_auth')->whereIn('dmenu', $koperasiMenus)->delete();
        DB::table('sys_auth')->where('idroles', 'anggot')->delete();
        DB::table('sys_auth')->where('idroles', 'kadmin')->delete();
        DB::table('sys_auth')->where('idroles', 'akredt')->delete();
        DB::table('sys_auth')->where('idroles', 'atrans')->delete();
        DB::table('sys_auth')->where('idroles', 'ketuum')->delete();
        DB::table('sys_auth')->where('gmenu', 'like', 'KOP%')->delete();
        DB::table('sys_roles')->whereIn('idroles', ['anggot', 'kadmin', 'akredt', 'atrans', 'ketuum'])->delete();

        // Insert sys_roles first - sesuai dengan activity diagram (5 roles)
        DB::table('sys_roles')->insert([
            [
                'idroles' => 'anggot',
                'name' => 'Anggota',
                'description' => 'Anggota Koperasi - Pengajuan Pinjaman dan Kelola Iuran',
            ],
            [
                'idroles' => 'kadmin',
                'name' => 'Ketua Admin',
                'description' => 'Ketua Admin/Admin Koperasi - Verifikasi, Kelola Data, Master Periode',
            ],
            [
                'idroles' => 'akredt',
                'name' => 'Admin Kredit',
                'description' => 'Ketua Panitia Kredit - Review Pengajuan, Analisis Kelayakan, Credit Scoring',
            ],
            [
                'idroles' => 'atrans',
                'name' => 'Admin Transfer',
                'description' => 'Admin Transfer - Proses Transfer Dana, Banking Integration, Pencairan',
            ],
            [
                'idroles' => 'ketuum',
                'name' => 'Ketua Umum',
                'description' => 'Ketua Umum - Final Approval, Dashboard Eksekutif, SHU, Strategic Planning',
            ],
        ]);

        // Dashboard authorization - semua role koperasi bisa akses dashboard
        DB::table('sys_auth')->insert([
            [
                'idroles' => 'anggot',
                'gmenu' => 'blankx',
                'dmenu' => 'dashbr',
                'add' => '0',
                'edit' => '0',
                'delete' => '0',
            ],
            [
                'idroles' => 'kadmin',
                'gmenu' => 'blankx',
                'dmenu' => 'dashbr',
                'add' => '1',
                'edit' => '1',
                'delete' => '1',
            ],
            [
                'idroles' => 'akredt',
                'gmenu' => 'blankx',
                'dmenu' => 'dashbr',
                'add' => '1',
                'edit' => '1',
                'delete' => '0',
            ],
            [
                'idroles' => 'atrans',
                'gmenu' => 'blankx',
                'dmenu' => 'dashbr',
                'add' => '1',
                'edit' => '1',
                'delete' => '0',
            ],
            [
                'idroles' => 'ketuum',
                'gmenu' => 'blankx',
                'dmenu' => 'dashbr',
                'add' => '1',
                'edit' => '1',
                'delete' => '1',
            ],
        ]);

        // Define menu items in scope (berdasarkan migration yang tersedia)
        $menuItems = [
            // Master Data
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP101'], // mst_anggota
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP102'], // paket_pinjaman (sys_enum)
            ['gmenu' => 'KOP001', 'dmenu' => 'KOP103'], // mst_periode

            // Pinjaman
            ['gmenu' => 'KOP002', 'dmenu' => 'KOP201'], // pengajuan_pinjaman
            ['gmenu' => 'KOP002', 'dmenu' => 'KOP202'], // pelunasan_manual
            // Konfigurasi
            ['gmenu' => 'KOP003', 'dmenu' => 'KOP301'], // pengaturan_sistem (sys_enum KOP_*)

            // Keuangan
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP401'], // trs_potongan
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP402'], // trs_cicilan
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP403'], // trs_shu
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP404'], // trs_debitkredit
            ['gmenu' => 'KOP004', 'dmenu' => 'KOP405'], // trs_pelunasan

            // Report
            ['gmenu' => 'KOP006', 'dmenu' => 'KOP601'],

            // Pengguna (users)
            // ['gmenu' => 'KOP005', 'dmenu' => 'KOP501'], // users

        ];

        // Authorization configurations based on activity diagram roles (5 roles)
        $authConfigs = [
            // Anggota - Limited access, mainly view and pengajuan pinjaman
            'anggot' => [
                'add' => '0',
                'edit' => '0',
                'delete' => '0',
                'approval' => '0',
                'print' => '0',
                'excel' => '0',
                'pdf' => '0',
                'value' => '1',
                'rules' => '0',
                'isactive' => '1',
            ],

            // Ketua Admin - Full access to all modules
            'kadmin' => [
                'add' => '1',
                'edit' => '1',
                'delete' => '1',
                'approval' => '1',
                'print' => '1',
                'excel' => '1',
                'pdf' => '1',
                'value' => '1',
                'rules' => '0',
                'isactive' => '1',
            ],

            // Admin Kredit - Credit analysis and approval focus (NO ADD/EDIT/DELETE)
            'akredt' => [
                'add' => '0',
                'edit' => '0',
                'delete' => '0',
                'approval' => '1',
                'print' => '1',
                'excel' => '1',
                'pdf' => '1',
                'value' => '1',
                'rules' => '0',
                'isactive' => '1',
            ],

            // Admin Transfer - Transfer and disbursement focus (CAN EDIT approved loans)
            'atrans' => [
                'add' => '0',
                'edit' => '1',  // Allow edit for approved loans
                'delete' => '0',
                'approval' => '1',
                'print' => '1',
                'excel' => '1',
                'pdf' => '1',
                'value' => '1',
                'rules' => '0',  // Disable rules filtering, use where clause instead
                'isactive' => '1',
            ],

            // Ketua Umum - Strategic and final approval
            'ketuum' => [
                'add' => '1',
                'edit' => '1',
                'delete' => '1',
                'approval' => '1',
                'print' => '1',
                'excel' => '1',
                'pdf' => '1',
                'value' => '1',
                'rules' => '0',
                'isactive' => '1',
            ],
        ];

        // Create authorization records with granular control per role and menu
        $authRecords = [];

        foreach ($menuItems as $menu) {
            $gmenu = $menu['gmenu'];
            $dmenu = $menu['dmenu'];

            // ANGGOT - Only Pengajuan Pinjaman and Pelunasan Manual
            if ($dmenu === 'KOP201' || $dmenu === 'KOP202') {
                $authRecords[] = [
                    'idroles' => 'anggot',
                    'gmenu' => $gmenu,
                    'dmenu' => $dmenu,
                    'add' => '1',
                    'edit' => '0',
                    'delete' => '0',
                    'approval' => '0',
                    'print' => '0',
                    'excel' => '0',
                    'pdf' => '0',
                    'value' => '1',
                    'rules' => '0',
                    'isactive' => '1',
                ];
            }

            // KADMIN - Full access to all menus (except KOP202)
            if (!in_array($dmenu, ['KOP202'])) {
                // KOP401 dan KOP403 punya permission khusus
                if ($dmenu === 'KOP401') {
                    $authRecords[] = [
                        'idroles' => 'kadmin',
                        'gmenu' => $gmenu,
                        'dmenu' => $dmenu,
                        'add' => '1',
                        'edit' => '0',
                        'delete' => '0',
                        'approval' => '1',
                        'print' => '0',
                        'excel' => '0',
                        'pdf' => '0',
                        'value' => '1',
                        'rules' => '0',
                        'isactive' => '1',
                    ];
                } elseif ($dmenu === 'KOP403') {
                    $authRecords[] = [
                        'idroles' => 'kadmin',
                        'gmenu' => $gmenu,
                        'dmenu' => $dmenu,
                        'add' => '1',
                        'edit' => '1',
                        'delete' => '1',
                        'approval' => '1',
                        'print' => '0',
                        'excel' => '0',
                        'pdf' => '0',
                        'value' => '1',
                        'rules' => '0',
                        'isactive' => '1',
                    ];
                } else if ($dmenu === 'KOP404') {
                    $authRecords[] = [
                        'idroles' => 'kadmin',
                        'gmenu' => $gmenu,
                        'dmenu' => $dmenu,
                        'add' => '1',
                        'edit' => '1',
                        'delete' => '1',
                        'approval' => '1',
                        'print' => '0',
                        'excel' => '0',
                        'pdf' => '0',
                        'value' => '1',
                        'rules' => '0',
                        'isactive' => '1',
                    ];
                } else if ($dmenu === 'KOP402') {
                    $authRecords[] = [
                        'idroles' => 'kadmin',
                        'gmenu' => $gmenu,
                        'dmenu' => $dmenu,
                        'add' => '0',
                        'edit' => '0',
                        'delete' => '0',
                        'approval' => '0',
                        'print' => '0',
                        'excel' => '0',
                        'pdf' => '0',
                        'value' => '1',
                        'rules' => '0',
                        'isactive' => '1',
                    ];
                } else {
                    // Default full access untuk menu lainnya
                    $authRecords[] = [
                        'idroles' => 'kadmin',
                        'gmenu' => $gmenu,
                        'dmenu' => $dmenu,
                        'add' => '1',
                        'edit' => '1',
                        'delete' => '1',
                        'approval' => '1',
                        'print' => '1',
                        'excel' => '1',
                        'pdf' => '1',
                        'value' => '1',
                        'rules' => '0',
                        'isactive' => '1',
                    ];
                }
            }

            // AKREDT - No Master Data, only Pinjaman, Keuangan (Cicilan), Report

            if ($dmenu ==='KOP401') {
                $authRecords[] = [
                    'idroles' => 'akredt',
                    'gmenu' => $gmenu,
                    'dmenu' => $dmenu,
                    'add' => '1',
                    'edit' => '0',
                    'delete' => '0',
                    'approval' => '1',
                    'print' => '0',
                    'excel' => '0',
                    'pdf' => '0',
                    'value' => '1',
                    'rules' => '0',
                    'isactive' => '1',
                ];
            }

            if ($dmenu === 'KOP201') {
                $authRecords[] = [
                    'idroles'=> 'akredt',
                    'gmenu'=> $gmenu,
                    'dmenu'=> $dmenu,
                    'add'=> '1',
                    'edit'=> '1',
                    'delete'=> '0',
                    'approval'=> '1',
                    'print'=> '1',
                    'excel'=> '1',
                    'pdf'=> '1',
                    'value'=> '1',
                    'rules'=> '0',
                    'isactive'=> '1',
                ];
            }

            if ($dmenu === 'KOP402') {
                $authRecords[] = [
                    'idroles'=> 'akredt',
                    'gmenu'=> $gmenu,
                    'dmenu'=> $dmenu,
                    'add'=> '0',
                    'edit'=> '0',
                    'delete'=> '0',
                    'approval'=> '0',
                    'print'=> '0',
                    'excel'=> '0',
                    'pdf'=> '0',
                    'value'=> '1',
                    'rules'=> '0',
                    'isactive'=> '1',
                ];
            }

            if ($dmenu === 'KOP601') {
                $authRecords[] = [
                    'idroles' => 'akredt',
                    'gmenu' => $gmenu,
                    'dmenu' => $dmenu,
                    'add' => '0',
                    'edit' => '0',
                    'delete' => '0',
                    'approval' => '1',
                    'print' => '1',
                    'excel' => '1',
                    'pdf' => '1',
                    'value' => '1',
                    'rules' => '0',
                    'isactive' => '1',
                ];
            }
                

            // ATRANS - Data Anggota (Value only), Pinjaman (edit+approval), Report
            if ($dmenu === 'KOP101') {
                $authRecords[] = [
                    'idroles' => 'atrans',
                    'gmenu' => $gmenu,
                    'dmenu' => $dmenu,
                    'add' => '0',
                    'edit' => '0',
                    'delete' => '0',
                    'approval' => '0',
                    'print' => '0',
                    'excel' => '0',
                    'pdf' => '0',
                    'value' => '1',
                    'rules' => '0',
                    'isactive' => '1',
                ];
            } elseif (in_array($dmenu, ['KOP201', 'KOP601'])) {
                $authRecords[] = [
                    'idroles' => 'atrans',
                    'gmenu' => $gmenu,
                    'dmenu' => $dmenu,
                    'add' => '0',
                    'edit' => '1',
                    'delete' => '0',
                    'approval' => '1',
                    'print' => '1',
                    'excel' => '1',
                    'pdf' => '1',
                    'value' => '1',
                    'rules' => '0',
                    'isactive' => '1',
                ];
            }

            // KETUUM - Keuangan (Cicilan, Debit Kredit, Pelunasan) and Report
            if (in_array($dmenu, ['KOP201', 'KOP601'])) {
                $authRecords[] = [
                    'idroles' => 'ketuum',
                    'gmenu' => $gmenu,
                    'dmenu' => $dmenu,
                    'add' => '1',
                    'edit' => '1',
                    'delete' => '1',
                    'approval' => '1',
                    'print' => '1',
                    'excel' => '1',
                    'pdf' => '1',
                    'value' => '1',
                    'rules' => '0',
                    'isactive' => '1',
                ];
            }
        }

        // Insert all records at once
        DB::table('sys_auth')->insert($authRecords);
    }
}