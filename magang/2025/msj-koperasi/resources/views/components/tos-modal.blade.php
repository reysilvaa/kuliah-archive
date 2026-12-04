<div class="modal fade" id="tosModal" tabindex="-1" aria-labelledby="tosModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="tosModalLabel">
                    <i class="fas fa-file-contract me-2"></i>
                    Formulir Permohonan Paket Pinjaman
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="formulir-container bg-white p-4"
                    style="font-family: 'Times New Roman', serif; line-height: 1.4;">

                    <div class="text-center mb-4 border-bottom pb-3">
                        <div class="d-flex align-items-center justify-content-center mb-2">
                            <div class="logo-placeholder me-3 d-flex align-items-center justify-content-center"
                                style="width: 60px; height: 60px; border: 2px solid #000; border-radius: 50%;">
                                <i class="fas fa-building text-primary fs-4"></i>
                            </div>
                            <div class="text-start">
                                <h5 class="mb-1 fw-bold">KOPKAR "MULTI GUNA SEJAHTERA"</h5>
                                <h6 class="mb-1">PT. MULTI SPUNINDO JAYA</h6>
                                <p class="mb-0 small">
                                    Desa Jabaran, Kec. Balongbendo, Krian, Kab. Sidoarjo, Jawa Timur, Indonesia<br>
                                    Telp. 62-31-8975555, Email: multispunindo@gmail.com
                                </p>
                            </div>
                        </div>
                        <div class="mt-3">
                            <h6 class="fw-bold mb-1">FORMULIR PERMOHONAN PAKET PINJAMAN</h6>
                            <h6 class="fw-bold text-primary">KOPKAR MULTI GUNA SEJAHTERA</h6>
                        </div>
                    </div>

                    <div class="formulir-body">
                        <div class="mb-3">
                            <p class="mb-1">Kepada Yth,</p>
                            <p class="mb-1">Panitia Kredit KOPKAR MGS</p>
                            <p class="mb-0">Di PT Multi Spunindo Jaya</p>
                        </div>

                        <div class="mb-4">
                            <p class="mb-3">Yang bertandatangan di bawah ini:</p>

                            <table class="table table-borderless" style="font-size: 14px;">
                                <tr>
                                    <td width="25%" class="py-1">Nama</td>
                                    <td width="5%" class="py-1">:</td>
                                    <td class="py-1">
                                        <span id="tos-nama">
                                            {{ isset($currentAnggota) ? $currentAnggota->nama_lengkap : '' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-1">Alamat</td>
                                    <td class="py-1">:</td>
                                    <td class="py-1">
                                        <span id="tos-alamat">
                                            {{ isset($currentAnggota) ? $currentAnggota->alamat : '' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-1">Tempat, Tgl Lahir</td>
                                    <td class="py-1">:</td>
                                    <td class="py-1">
                                        <span id="tos-ttl">
                                            {{ isset($currentAnggota) ? $currentAnggota->tempat_lahir . ', ' . \Carbon\Carbon::parse($currentAnggota->tanggal_lahir)->format('d F Y') : '' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-1">Bulan Pencairan</td>
                                    <td class="py-1">:</td>
                                    <td class="py-1">
                                        <span id="tos-bulan">
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-1">Cicilan</td>
                                    <td class="py-1">:</td>
                                    <td class="py-1">
                                        <span id="tos-cicilan">
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-1">Departemen/Jabatan</td>
                                    <td class="py-1">:</td>
                                    <td class="py-1">
                                        <span id="tos-dept">
                                            {{ isset($currentAnggota) ? $currentAnggota->departemen : '' }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div class="mb-4">
                            <p class="mb-2">Dengan ini mengajukan permohonan untuk mendapatkan paket pinjaman dari</p>
                            <p class="mb-2">KOPKAR MGS sebesar:
                                <span id="tos-jumlah-paket">{{ $totalPaket ?? 0 }}</span>
                                paket untuk kepentingan, sbb:
                            </p>

                            <div class="mt-3">
                                <p class="mb-1 small fst-italic">Tujuan:</p>
                                <div id="tos-tujuan" style="min-height: 80px; line-height: 2;">
                                </div>
                            </div>
                        </div>


                        <div class="mb-4">
                            <div class="mb-3">
                                <h6 class="fw-bold">Pasal 1</h6>
                                <h6 class="fw-bold">JENIS DAN JUMLAH PINJAMAN</h6>
                                <p class="small text-justify">
                                    <strong>PIHAK PERTAMA</strong> telah setuju untuk memberikan paket pinjaman kepada
                                    <strong>PIHAK KEDUA</strong>
                                    untuk membiayai keperluannya yang besarannya dalam paket pinjaman yaitu sebesar
                                    <strong><span id="tos-nominal-pasal">Rp 0</span> (<span id="tos-terbilang">nol
                                            rupiah</span>)</strong>.
                                </p>
                            </div>

                            <div class="mb-3">
                                <h6 class="fw-bold">Pasal 2</h6>
                                <h6 class="fw-bold">JANGKA WAKTU PINJAMAN</h6>
                                <p class="small text-justify">
                                    Jangka waktu atau lamanya pinjaman ini adalah selama <strong><span
                                            id="tos-tenor-pasal">0</span> bulan</strong>
                                    terhitung sejak diterimanya pinjaman dengan angsuran setiap bulan sampai dengan
                                    lunas.
                                </p>
                            </div>

                            <div class="mb-3">
                                <h6 class="fw-bold">Pasal 3</h6>
                                <h6 class="fw-bold">KEWAJIBAN PEMBAYARAN ANGSURAN PINJAMAN</h6>
                                <p class="small text-justify">
                                    Terhadap pinjaman dengan angsuran sebagaimana dimaksud dalam pasal 2, <strong>PIHAK
                                        KEDUA</strong>
                                    bersedia melaksanakan pembayaran angsuran sesuai jumlah yang telah ditetapkan oleh
                                    <strong>PIHAK PERTAMA</strong>,
                                    sesuai dengan peraturan Khusus KOPKAR MGS. Adapun jumlah angsuran disesuaikan dengan
                                    besarnya paket pinjaman
                                    dan akan langsung dipotong dari gaji bulanan oleh personalia PT Multi Spunindo Jaya
                                    dan berturut-turut
                                    mulai bulan <strong><span id="tos-periode-mulai">-</span></strong> sampai bulan
                                    <strong><span id="tos-periode-selesai">-</span></strong>.
                                </p>
                            </div>

                            <div class="mb-4">
                                <h6 class="fw-bold">Pasal 4</h6>
                                <h6 class="fw-bold">LAIN-LAIN</h6>
                                <p class="small text-justify">
                                    Segala sesuatu yang belum diatur dalam perjanjian ini, akan diatur dalam aturan
                                    lain, termasuk AD,
                                    ART dan Peraturan Khusus yang merupakan bagian yang melekat dan tidak terpisahkan
                                    dari perjanjian ini.
                                    Terhadap perjanjian ini dan akibat hukum yang berlaku, kedua belah pihak sepakat
                                    memilih domisili hukum
                                    dan tetap di kantor pengadilan Negeri di Sidoarjo.
                                </p>
                            </div>

                            <p class="small text-justify">
                                Demikian Saya menyatakan bahwa data dan informasi tersebut di atas adalah benar dan
                                apabila di kemudian hari
                                Saya terbukti memberikan keterangan yang tidak benar, maka Saya bersedia menerima sanksi
                                berupa Panitia Kredit
                                KOPKAR MGS dapat membatalkan persetujuan kredit yang telah diberikan dan Saya sanggup
                                mengembalikan seluruh dana
                                pinjaman beserta bunga yang telah Saya terima.
                            </p>

                            <p class="small text-justify">
                                Bersama ini pula saya menyatakan bersedia dan patuh terhadap segala peraturan, ketentuan
                                dan sanksi yang berlaku
                                dan ditetapkan oleh KOPKAR MGS.
                            </p>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="text-center">
                                    <p class="mb-1">SIDOARJO,
                                        <span id="tos-tanggal"
                                            class="border-bottom border-dark pb-1 d-inline-block ms-2"
                                            style="min-width: 120px;">
                                            {{ now()->format('d F Y') }}
                                        </span>
                                    <p class="mb-4">Yang mengajukan permohonan,</p>

                                    <div class="mb-3 text-center" style="height: 100px; line-height: 100px;">
                                        <strong
                                            id="tos-nama-ttd">{{ isset($currentAnggota) ? $currentAnggota->nama_lengkap : '' }}</strong>
                                    </div>
                                    </p>
                                </div>
                            </div>
                            {{-- Bagian Mengetahui - Dicomment sementara
                            <div class="mt-4 mb-4">
                                <p class="mb-2">Mengetahui</p>
                                <p class="mb-2 small">Atasan langsung yang menandatangani:</p>
                                <div class="mt-3">

                                    <div class="row text-center mt-4">
                                        <div class="col-6">
                                            <p class="mb-1 small">Nama Panitia Kredit</p>
                                            <div class="border-bottom border-dark pb-1 mx-auto"
                                                style="width: 120px; height: 15px;"></div>
                                        </div>
                                        <div class="col-6">
                                            <p class="mb-1 small">Sekretaris</p>
                                            <div class="border-bottom border-dark pb-1 mx-auto"
                                                style="width: 120px; height: 15px;"></div>
                                        </div>
                                    </div>

                                    <div class="mt-3 text-center">
                                        <p class="mb-1 small">Ketua Umum</p>
                                        <div class="border-bottom border-dark pb-1 mx-auto"
                                            style="width: 120px; height: 15px;"></div>
                                    </div>
                                    <p class="mb-1 small">Catatan:</p>
                                    <div class="border-bottom border-dark pb-1"
                                        style="min-width: 200px; height: 20px;">

                                    </div>
                                </div>
                            </div>
                            --}}
                        </div>
                    </div>

                    <div class="mt-4 p-3 bg-light border rounded">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tosAgreement" required>
                            <label class="form-check-label fw-bold" for="tosAgreement">
                                <i class="fas fa-check-circle text-success me-1"></i>
                                Saya telah membaca, memahami, dan menyetujui semua syarat dan ketentuan yang berlaku
                                dalam formulir permohonan paket pinjaman KOPKAR Multi Guna Sejahtera ini.
                            </label>
                        </div>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle me-1"></i>
                            Dengan mencentang kotak ini, Anda menyatakan persetujuan terhadap seluruh isi formulir dan
                            bersedia mengikuti semua peraturan yang berlaku.
                        </small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Batal
                </button>
                <button type="button" class="btn btn-primary" id="confirmTos" disabled>
                    <i class="fas fa-check me-1"></i>Setuju & Lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .formulir-container {
        font-family: 'Times New Roman', serif !important;
    }

    .formulir-container .border-bottom {
        border-bottom: 1px solid #000 !important;
    }

    .formulir-container .border-dark {
        border-color: #000 !important;
    }

    #tosModal .modal-dialog {
        max-width: 1200px;
    }

    #tosModal .modal-body {
        max-height: 80vh;
        overflow-y: auto;
    }

    .logo-placeholder {
        background-color: #f8f9fa;
    }

    .table-borderless td {
        border: none !important;
        padding: 0.25rem 0.5rem;
    }

    .text-justify {
        text-align: justify;
    }

    @media print {

        #tosModal .modal-header,
        #tosModal .modal-footer {
            display: none !important;
        }

        #tosModal .modal-body {
            padding: 0 !important;
            max-height: none !important;
            overflow: visible !important;
        }

        .formulir-container {
            padding: 20px !important;
        }
    }

    @media (max-width: 768px) {
        #tosModal .modal-dialog {
            max-width: 95%;
            margin: 10px auto;
        }

        .formulir-container {
            padding: 15px !important;
            font-size: 12px;
        }

        .table-borderless td {
            padding: 0.15rem 0.25rem;
            font-size: 11px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tosAgreement = document.getElementById('tosAgreement');
        const confirmTos = document.getElementById('confirmTos');


        if (tosAgreement && confirmTos) {
            tosAgreement.addEventListener('change', function() {
                confirmTos.disabled = !this.checked;
            });


            confirmTos.addEventListener('click', function() {
                if (tosAgreement.checked) {

                    const modal = bootstrap.Modal.getInstance(document.getElementById('tosModal'));
                    if (modal) {
                        modal.hide();
                    }


                    if (typeof Swal !== 'undefined') {
                        Swal.success('Berhasil!',
                            'Anda telah menyetujui syarat dan ketentuan. Silakan lanjutkan pengajuan pinjaman.'
                        );
                    }

                    if (typeof window.enableFormSubmission === 'function') {
                        window.enableFormSubmission();
                    }
                }
            });
        }
    });


    window.populateToSData = function(data) {

        const tosNama = document.getElementById('tos-nama');
        if (data.nama && (!tosNama.textContent.trim() || tosNama.textContent.includes('akan diisi'))) {
            tosNama.textContent = data.nama;
        }


        const tosNamaTtd = document.getElementById('tos-nama-ttd');
        if (data.nama && (!tosNamaTtd.textContent.trim() || tosNamaTtd.textContent.includes('akan diisi'))) {
            tosNamaTtd.textContent = data.nama;
        }

        const tosAlamat = document.getElementById('tos-alamat');
        if (data.alamat && (!tosAlamat.textContent.trim() || tosAlamat.textContent.includes('akan diisi'))) {
            tosAlamat.textContent = data.alamat;
        }

        const tosTtl = document.getElementById('tos-ttl');
        if (data.ttl && (!tosTtl.textContent.trim() || tosTtl.textContent.includes('akan diisi'))) {
            tosTtl.textContent = data.ttl;
        }
        if (data.bulan) {
            document.getElementById('tos-bulan').textContent = data.bulan;
        }
        if (data.cicilan) {
            document.getElementById('tos-cicilan').textContent = data.cicilan;
        }
        const tosDept = document.getElementById('tos-dept');
        if (data.departemen && (!tosDept.textContent.trim() || tosDept.textContent.includes('akan diisi'))) {
            tosDept.textContent = data.departemen;
        }
        if (data.jumlahPaket) {
            const paketTerbilang = terbilang(parseInt(data.jumlahPaket));
            document.getElementById('tos-jumlah-paket').textContent =
                `${data.jumlahPaket} (${paketTerbilang}) paket`;
        }
        if (data.tujuan) {

            const tujuanLines = data.tujuan.split('\n').slice(0, 3);
            const tujuanContainer = document.getElementById('tos-tujuan');
            tujuanContainer.innerHTML = '';

            for (let i = 0; i < 3; i++) {
                const line = tujuanLines[i] || '';
                const div = document.createElement('div');
                div.className = 'mb-2';
                div.textContent = line;
                tujuanContainer.appendChild(div);
            }
        }
        if (data.tanggal) {
            document.getElementById('tos-tanggal').textContent = data.tanggal;
        }


        if (data.nominalPinjaman) {
            document.getElementById('tos-nominal-pasal').textContent = data.nominalPinjaman;
        }
        if (data.nominalTerbilang) {
            document.getElementById('tos-terbilang').textContent = data.nominalTerbilang;
        }
        if (data.tenorBulan) {
            document.getElementById('tos-tenor-pasal').textContent = data.tenorBulan;
        }
        if (data.periodeMulai) {
            document.getElementById('tos-periode-mulai').textContent = data.periodeMulai;
        }
        if (data.periodeSelesai) {
            document.getElementById('tos-periode-selesai').textContent = data.periodeSelesai;
        }
    };


    window.showToSModal = function(data = {}) {

        if (Object.keys(data).length > 0) {
            window.populateToSData(data);

            if (data.formId) {
                window.setCurrentFormId(data.formId);
            }
        }


        const tosAgreement = document.getElementById('tosAgreement');
        const confirmTos = document.getElementById('confirmTos');

        if (tosAgreement) tosAgreement.checked = false;
        if (confirmTos) confirmTos.disabled = true;


        const modal = new bootstrap.Modal(document.getElementById('tosModal'));
        modal.show();


        const tosModalElement = document.getElementById('tosModal');
        tosModalElement.addEventListener('hidden.bs.modal', function() {

            this.querySelectorAll('*').forEach(el => el.blur());
        });
    };




    window.ToSModal = window.ToSModal || {};


    window.ToSModal.bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];


    window.formatCurrency = function(amount) {
        return 'Rp ' + amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    };


    window.formatPeriode = function(periode) {
        if (!periode || periode.length < 6) return '-';
        const bulan = parseInt(periode.substring(0, 2));
        const tahun = periode.substring(2, 6);
        return window.ToSModal.bulanIndo[bulan] + ' ' + tahun;
    };


    window.calculateEndPeriode = function(startPeriode, tenorBulan) {
        if (!startPeriode || !tenorBulan) return '-';
        let bulan = parseInt(startPeriode.substring(0, 2));
        let tahun = parseInt(startPeriode.substring(2, 6));

        bulan += (tenorBulan - 1);
        while (bulan > 12) {
            bulan -= 12;
            tahun += 1;
        }

        return window.ToSModal.bulanIndo[bulan] + ' ' + tahun;
    };


    window.terbilang = function(angka) {
        const bilangan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan',
            'sepuluh', 'sebelas'
        ];

        if (angka < 12) return bilangan[angka] + ' rupiah';
        if (angka < 20) return terbilang(angka - 10) + ' belas';
        if (angka < 100) return bilangan[Math.floor(angka / 10)] + ' puluh ' + bilangan[angka % 10];
        if (angka < 200) return 'seratus ' + terbilang(angka - 100);
        if (angka < 1000) return bilangan[Math.floor(angka / 100)] + ' ratus ' + terbilang(angka % 100);
        if (angka < 2000) return 'seribu ' + terbilang(angka - 1000);
        if (angka < 1000000) return terbilang(Math.floor(angka / 1000)) + ' ribu ' + terbilang(angka % 1000);
        if (angka < 1000000000) return terbilang(Math.floor(angka / 1000000)) + ' juta ' + terbilang(angka %
            1000000);

        return angka.toString() + ' rupiah';
    };


    window.showToSBeforeSubmit = function(formId, nominalPerPaket) {

        const form = document.getElementById(formId);
        if (!form) {
            return;
        }

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }


        const nikSelect = document.querySelector('select[name="nik"]');
        const namaAnggota = nikSelect ? nikSelect.options[nikSelect.selectedIndex].text.split(' - ')[1] || '-' :
            '-';


        const alamat = nikSelect ? (nikSelect.selectedOptions[0].getAttribute('data-alamat') ||
            'Alamat tidak tersedia') : '-';

        const jumlahPaket = document.querySelector('input[name="jumlah_paket_dipilih"]')?.value || 0;
        const nominalPinjaman = jumlahPaket * nominalPerPaket;
        const nominalFormatted = formatCurrency(nominalPinjaman);
        const nominalTerbilang = terbilang(nominalPinjaman);

        const tenorSelect = document.querySelector('select[name="tenor_pinjaman"]');
        const tenorText = tenorSelect ? tenorSelect.value : '';
        const tenorBulan = parseInt(tenorText.match(/\d+/)?.[0] || 0);



        let periodeElement = document.querySelector('select[name="periode_pencairan"]');

        if (!periodeElement) {
            periodeElement = document.querySelector('input[name="periode_pencairan"]');
        }
        if (!periodeElement) {
            periodeElement = document.getElementById('periode_pencairan');
        }
        if (!periodeElement) {
            periodeElement = document.querySelector('input[type="hidden"][name="periode_pencairan"]');
        }


        const allInputs = document.querySelectorAll('input[name*="periode"]');
        const allSelects = document.querySelectorAll('select[name*="periode"]');

        const periodeValue = periodeElement ? periodeElement.value : '';


        let periodeDisplayText = '';
        if (periodeElement && periodeElement.type === 'hidden') {
            const displayInput = document.querySelector('input[id*="periode"][readonly]');
            periodeDisplayText = displayInput ? displayInput.value : '';
        }

        let periodeMulai = '-';
        if (periodeValue && periodeValue.length >= 6) {
            periodeMulai = formatPeriode(periodeValue);
        } else if (periodeDisplayText) {

            const match = periodeDisplayText.match(/(\d{2}\/\d{4}) - (.+ \d{4})/);
            if (match) {
                periodeMulai = match[2];
            } else {

                periodeMulai = periodeDisplayText;
            }
        }
        const periodeSelesai = calculateEndPeriode(periodeValue, tenorBulan);


        const nikValue = document.querySelector('select[name="nik"]')?.value || '';
        const tujuanPinjaman = document.querySelector('textarea[name="tujuan_pinjaman"]')?.value || '';
        const jumlahPaketInput = document.querySelector('input[name="jumlah_paket_dipilih"]')?.value || 0;


        const selectedOption = nikSelect ? nikSelect.selectedOptions[0] : null;
        const anggotaTtl = selectedOption ? selectedOption.getAttribute('data-ttl') || 'Tempat, Tanggal Lahir' :
            'Tempat, Tanggal Lahir';
        const anggotaDept = selectedOption ? selectedOption.getAttribute('data-departemen') ||
            'Departemen/Jabatan' :
            'Departemen/Jabatan';

        const tosData = {
            nama: namaAnggota,
            alamat: alamat,
            ttl: anggotaTtl,
            bulan: periodeMulai,
            cicilan: tenorBulan + ' bulan',
            departemen: anggotaDept,
            jumlahPaket: jumlahPaketInput,
            tujuan: tujuanPinjaman || 'Untuk keperluan pribadi',
            tanggal: new Date().toLocaleDateString('id-ID', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            }),

            nominalPinjaman: nominalFormatted,
            nominalTerbilang: nominalTerbilang,
            tenorBulan: tenorBulan,
            periodeMulai: periodeMulai,
            periodeSelesai: periodeSelesai,

            formId: formId
        };

        window.showToSModal(tosData);
    };


    window.enableFormSubmission = function() {

        const formId = window.currentFormId || 'KOP201-form';
        const form = document.getElementById(formId);
        if (form) {
            form.submit();
        } else {}
    };


    window.setCurrentFormId = function(formId) {
        window.currentFormId = formId;
    };
</script>
