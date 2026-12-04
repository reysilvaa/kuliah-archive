# Ringkasan

## MSJKoperasi - MSJ Framework

#### Sistem Manajemen Koperasi Modern & Terintegrasi

[![PHP Version](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square\&logo=php\&logoColor=white)](https://php.net) [![Laravel Version](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square\&logo=laravel\&logoColor=white)](https://laravel.com) [![License](https://img.shields.io/badge/License-MIT-green.svg?style=flat-square)](LICENSE/) [![Contributions Welcome](https://img.shields.io/badge/contributions-welcome-brightgreen.svg?style=flat-square)](CONTRIBUTING.md)

Sistem manajemen koperasi end-to-end yang dibangun menggunakan Laravel 12 dengan MSJ Framework untuk mengelola seluruh aspek operasional koperasi secara digital dan efisien.

[Features](./#fitur-utama) • [Installation](./#quick-start) • [Documentation](./#dokumentasi) • [Contributing](./#contributing)

***

### Overview Sistem

**MSJKoperasi** adalah aplikasi web yang dirancang khusus untuk mengelola operasional koperasi dengan fitur-fitur lengkap dan workflow yang terintegrasi. Sistem ini menyediakan solusi end-to-end mulai dari manajemen anggota hingga laporan keuangan.

#### Fitur Utama

<table data-header-hidden><thead><tr><th valign="top"></th><th valign="top"></th></tr></thead><tbody><tr><td valign="top"><p><strong>Manajemen Anggota</strong></p><ul><li>Pendaftaran &#x26; profil anggota</li><li>Status keanggotaan</li><li>Integrasi dengan user system</li><li>Histori transaksi lengkap</li></ul><p><strong>Pengajuan Pinjaman</strong></p><ul><li>Multi-level approval workflow</li><li>Auto-detection jenis pinjaman</li><li>Tracking real-time status</li><li>Notifikasi otomatis</li></ul><p><strong>Sistem Cicilan</strong></p><ul><li>Perhitungan otomatis</li><li>Pelacakan pembayaran</li><li>Generate jadwal cicilan</li><li>Alert jatuh tempo</li></ul><p><strong>Pelunasan Otomatis</strong></p><ul><li>Pelunasan manual &#x26; otomatis</li><li>Approval system terintegrasi</li><li>Upload bukti pembayaran</li><li>Auto-update status</li></ul></td><td valign="top"><p><strong>Potongan Gaji</strong></p><ul><li>Generate potongan bulanan</li><li>Auto-detect cicilan jatuh tempo</li><li>Export ke Excel/PDF</li><li>Integrasi payroll</li></ul><p><strong>SHU (Sisa Hasil Usaha)</strong></p><ul><li>Perhitungan distribusi SHU</li><li>Berdasarkan simpanan &#x26; bunga</li><li>Laporan transparan</li><li>Audit trail lengkap</li></ul><p><strong>Debit Kredit</strong></p><ul><li>Transaksi keuangan</li><li>Auto-update stock paket</li><li>Audit trail lengkap</li><li>Reconciliation system</li></ul><p><strong>Dashboard &#x26; Laporan</strong></p><ul><li>Analytics real-time</li><li>Laporan keuangan komprehensif</li><li>Visualisasi data dengan charts</li><li>Custom report builder</li></ul></td></tr></tbody></table>

#### Target Pengguna

| Role                 | Level | Description      | Permissions                              |
| -------------------- | ----- | ---------------- | ---------------------------------------- |
| **Anggota Koperasi** | 0     | Anggota Koperasi | View own data, Submit applications       |
| **Ketua Admin**      | 1     | Ketua Admin      | Master data management, Reports          |
| **Admin Kredit**     | 2     | Admin Kredit     | Review loan applications, First approval |
| **Ketua Umum**       | 3     | Ketua Umum       | Final approval, Financial oversight      |
| **Admin Transfer**   | 4     | Admin Transfer   | Process fund transfers, Upload proofs    |

***

### Quick Start

#### Prerequisites

| <p><strong>Required:</strong></p><ul><li>PHP 8.2 or higher</li><li>Composer</li><li>MySQL 5.7+ / PostgreSQL 10+</li><li>Node.js 16+ &#x26; NPM</li></ul> | <p><strong>Recommended:</strong></p><ul><li>Laravel Valet / Herd</li><li>Redis (for caching)</li><li>Git</li><li>VS Code with PHP extensions</li></ul> |
| -------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ |

#### Installation

```bash
# 1. Clone repository
git clone <repository-url>
cd msj-koperasi

# 2. Install PHP dependencies
composer install

# 3. Install Node dependencies
npm install

# 4. Setup environment
cp .env.example .env
php artisan key:generate

# 5. Configure database in .env, then migrate
php artisan migrate --seed

# 6. Build frontend assets
npm run build  # Production
# OR
npm run dev    # Development with hot reload

# 7. Start development server
php artisan serve
```

**Done!** Buka browser dan akses `http://localhost:8000`

> **Note:** Untuk development, jalankan `npm run dev` di terminal terpisah agar perubahan frontend ter-reload otomatis.

***

### Arsitektur Sistem

#### Technology Stack

| Layer               | Technology                                                                                                                                                                                                   | Description                               |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------------------- |
| **Backend**         | ![Laravel](https://img.shields.io/badge/Laravel_12-FF2D20?style=for-the-badge\&logo=laravel\&logoColor=white)                                                                                                | Framework PHP modern dengan MSJ Framework |
| **Database**        | ![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge\&logo=mysql\&logoColor=white)                                                                                                         | Relational database dengan Eloquent ORM   |
| **Frontend**        | ![Bootstrap](https://img.shields.io/badge/Bootstrap_5-7952B3?style=for-the-badge\&logo=bootstrap\&logoColor=white)                                                                                           | Responsive UI framework                   |
| **Charts**          | ![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?style=for-the-badge\&logo=chartdotjs\&logoColor=white)                                                                                              | Data visualization library                |
| **Auth**            | ![Sanctum](https://img.shields.io/badge/Sanctum-FF2D20?style=for-the-badge\&logo=laravel\&logoColor=white)                                                                                                   | API authentication                        |
| **Package Manager** | ![Composer](https://img.shields.io/badge/Composer-885630?style=for-the-badge\&logo=composer\&logoColor=white) ![NPM](https://img.shields.io/badge/NPM-CB3837?style=for-the-badge\&logo=npm\&logoColor=white) | Dependency management                     |

#### Design Patterns

```
Architecture Overview
├─ MVC Pattern
│  ├─ Controllers → Request handling & routing
│  ├─ Models → Data structure & relationships
│  └─ Views → Blade templates & UI
├─ Helper Pattern → Business logic separation
├─ Repository Pattern → Data access layer
├─ Factory Pattern → Auto-generation system
└─ Observer Pattern → Event logging & audit
```

<table data-header-hidden><thead><tr><th valign="top"></th><th valign="top"></th></tr></thead><tbody><tr><td valign="top"><p><strong>Core Patterns:</strong></p><ul><li><strong>MVC Architecture</strong> - Standard Laravel MVC untuk separation of concerns</li><li><strong>Helper Pattern</strong> - Business logic terorganisir dalam helper classes</li></ul></td><td valign="top"><p><strong>Supporting Patterns:</strong></p><ul><li><strong>Factory Pattern</strong> - ID generation dan data creation otomatis</li><li><strong>Observer Pattern</strong> - Event logging dan audit trail terintegrasi</li><li><strong>Service Pattern</strong> - Complex business logic encapsulation</li></ul></td></tr></tbody></table>

***

### Dokumentasi

<table data-header-hidden><thead><tr><th valign="top"></th><th valign="top"></th></tr></thead><tbody><tr><td valign="top"><h4><a href="documentation.md">DOCUMENTATION.md</a></h4><p><strong>Dokumentasi teknis lengkap:</strong></p><ul><li>Gambaran Umum sistem</li><li>Arsitektur &#x26; Design Patterns</li><li>Detail 11 Controllers</li><li>20+ Helper Classes</li><li>Workflow Diagrams (Mermaid)</li><li>API Endpoints &#x26; AJAX</li><li>Database Schema &#x26; Relations</li></ul></td><td valign="top"><h4><a href="how.md">HOW.md</a></h4><p><strong>Panduan praktis penggunaan:</strong></p><ul><li>Custom Validation Rules</li><li>Tutorial Helper Classes</li><li>Generator Classes Usage</li><li>Business Logic Implementation</li><li>Report Generation</li><li>Controller Templates</li><li>Frontend Integration (AJAX)</li><li>Constants &#x26; Model Relations</li></ul></td></tr></tbody></table>

***

### User Roles & Permissions

| Role     | Level | Description      | Permissions                         |
| -------- | ----- | ---------------- | ----------------------------------- |
| `anggot` | 0     | Anggota Koperasi | View own data, Submit applications  |
| `kadmin` | 1     | Ketua Admin      | Master data management, Reports     |
| `akredt` | 2     | Admin Kredit     | Review loans, First approval        |
| `ketuum` | 3     | Ketua Umum       | Final approval, Financial oversight |
| `atrans` | 4     | Admin Transfer   | Process transfers, Upload proofs    |

***

### Database Overview

#### Database Structure

<table data-header-hidden><thead><tr><th valign="top"></th><th valign="top"></th><th valign="top"></th></tr></thead><tbody><tr><td valign="top"><p><strong>Master Tables</strong></p><ul><li><code>mst_anggota</code> - Data anggota</li><li><code>mst_karyawan</code> - Master karyawan</li><li><code>mst_periode</code> - Periode pencairan</li></ul></td><td valign="top"><p><strong>Transaction Tables</strong></p><ul><li><code>trs_pinjaman</code> - Pengajuan pinjaman</li><li><code>trs_cicilan</code> - Jadwal cicilan</li><li><code>trs_potongan</code> - Potongan gaji</li><li><code>trs_shu</code> - Sisa Hasil Usaha</li><li><code>trs_debitkredit</code> - Transaksi keuangan</li><li><code>trs_pelunasan</code> - Pengajuan pelunasan</li></ul></td><td valign="top"><p><strong>System Tables (MSJ)</strong></p><ul><li><code>sys_table</code> - Form config</li><li><code>sys_id</code> - ID generation</li><li><code>sys_enum</code> - Master data</li><li><code>sys_counter</code> - Auto-increment</li></ul></td></tr></tbody></table>

#### Key Relationships

```
mst_anggota (1) ──< (N) trs_pinjaman
trs_pinjaman (1) ──< (N) trs_cicilan
trs_pinjaman (1) ──< (1) trs_pelunasan
trs_cicilan (N) ──> (1) mst_periode
```

***

### Testing

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit


# Run specific test file
php artisan test tests/Feature/Controllers/PinjamanControllerTest.php
```

***

### Performance & Monitoring

<table data-header-hidden><thead><tr><th valign="top"></th><th valign="top"></th></tr></thead><tbody><tr><td valign="top"><p><strong>Performance Features:</strong></p><ul><li><strong>Database Indexing</strong> - Optimized queries</li><li><strong>Eager Loading</strong> - Prevent N+1 queries</li><li><strong>Caching</strong> - Session-based caching</li><li><strong>File Management</strong> - Organized uploads</li></ul></td><td valign="top"><p><strong>Monitoring &#x26; Logging:</strong></p><ul><li><strong>Audit Trail</strong> - Complete transaction logs</li><li><strong>Error Tracking</strong> - Detailed error logs</li><li><strong>Performance Metrics</strong> - Query optimization</li><li><strong>Security Logs</strong> - Access &#x26; auth logs</li></ul></td></tr></tbody></table>

***

### Configuration

#### Environment Variables

```env
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=msj_koperasi
DB_USERNAME=root
DB_PASSWORD=

# MSJ Framework
MSJ_FRAMEWORK_ENABLED=true
MSJ_BASE_URL=http://localhost:8000

# File Upload
UPLOAD_MAX_SIZE=2048
ALLOWED_EXTENSIONS=jpg,jpeg,png,pdf

# Mail Configuration (Optional)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
```

***

### Contributing

Kami menerima kontribusi dari siapa saja! Berikut cara berkontribusi:

#### Steps to Contribute

```bash
# 1. Fork the repository
# 2. Clone your fork
git clone https://github.com/YOUR-USERNAME/msj-koperasi.git
cd msj-koperasi

# 3. Create feature branch
git checkout -b feature/AmazingFeature

# 4. Make your changes and commit
git add .
git commit -m 'Add some AmazingFeature'

# 5. Push to your fork
git push origin feature/AmazingFeature

# 6. Open a Pull Request
```

#### Development Guidelines

| <p><strong>Do's:</strong></p><ul><li>Follow PSR-12 coding standards</li><li>Write tests for new features</li><li>Update documentation</li><li>Use meaningful commit messages</li><li>Comment complex logic</li></ul> | <p><strong>Don'ts:</strong></p><ul><li>Don't commit directly to master</li><li>Don't skip tests</li><li>Don't use deprecated functions</li><li>Don't hardcode credentials</li><li>Don't ignore code style</li></ul> |
| -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |

#### Commit Message Convention

```
feat: Add new feature
fix: Fix bug
docs: Update documentation
style: Format code
refactor: Refactor code
test: Add tests
perf: Improve performance
```

***

### Support

Butuh bantuan? Kami siap membantu!

| <h4>Documentation</h4><p>Baca dokumentasi lengkap di:</p><ul><li><a href="documentation.md">DOCUMENTATION.md</a></li><li><a href="how.md">HOW.md</a></li></ul> | <h4>Community</h4><p>Diskusi &#x26; bantuan:</p><ul><li><a href="issues/">Issues</a> - Bug reports</li><li><a href="discussions/">Discussions</a> - Q&#x26;A</li></ul> |
| :------------------------------------------------------------------------------------------------------------------------------------------------------------: | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------: |

***

### Credits

#### Development Team

| <p><a href="https://github.com/reysilvaa"><img src="https://github.com/reysilvaa.png" alt="Reynald Silva"><br><sub>Reynald Silva</sub><br><sub>Lead Developer</sub></a><br><a href="https://github.com/reysilvaa"><img src="https://img.shields.io/badge/GitHub-100000?style=flat-square&#x26;logo=github&#x26;logoColor=white" alt="GitHub"></a></p> | <p><a href="https://github.com/FaiqRN"><img src="https://github.com/FaiqRN.png" alt="Faiq Ramzy"><br><sub>Faiq Ramzy</sub><br><sub>Core Developer</sub></a><br><a href="https://github.com/FaiqRN"><img src="https://img.shields.io/badge/GitHub-100000?style=flat-square&#x26;logo=github&#x26;logoColor=white" alt="GitHub"></a></p> |
| :---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------: | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------: |

#### Special Thanks

Terima kasih kepada semua yang telah berkontribusi dalam pengembangan MSJKoperasi!

***

**MSJKoperasi** - Digitalisasi operasional koperasi dengan

Made with Laravel & MSJ Framework

[⬆ Back to Top](./#msjkoperasi---msj-framework)
