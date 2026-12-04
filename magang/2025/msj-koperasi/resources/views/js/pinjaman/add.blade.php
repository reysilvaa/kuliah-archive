<script>
    // ============================================================================
    // ADD/EDIT PAGE SPECIFIC FUNCTIONS
    // ============================================================================

    function initializeFormValidation() {
        $('#KOP201-form').on('submit', function(e) {
            const nik = $('select[name="nik"]').val() || $('input[name="nik"]').val();
            const jumlahPaket = parseInt($('input[name="jumlah_paket_dipilih"]').val()) || 0;
            const tenorPinjaman = $('select[name="tenor_pinjaman"]').val();
            const tujuanPinjaman = $('textarea[name="tujuan_pinjaman"]').val();

            if (!nik) {
                e.preventDefault();
                Swal.error('Data Tidak Valid!', 'Silakan pilih anggota terlebih dahulu.');
                return false;
            }

            // Check for pending applications before allowing submit
            const keterangan = $('#jenisPengajuanKeterangan').text();
            if (keterangan && (
                keterangan.includes('sedang menunggu persetujuan') ||
                keterangan.includes('sudah disetujui dan menunggu transfer')
            )) {
                e.preventDefault();
                Swal.error('Tidak Dapat Melanjutkan!',
                    `Masih ada pengajuan pinjaman yang belum selesai:<br><br><strong>${keterangan}</strong><br><br><small>Silakan tunggu hingga proses sebelumnya selesai atau hubungi admin.</small>`
                );
                return false;
            }            if (jumlahPaket <= 0) {
                e.preventDefault();
                Swal.error('Data Tidak Valid!', 'Jumlah paket harus lebih dari 0.');
                return false;
            }

            if (!tenorPinjaman) {
                e.preventDefault();
                Swal.error('Data Tidak Valid!', 'Silakan pilih tenor pinjaman.');
                return false;
            }

            if (!tujuanPinjaman || tujuanPinjaman.trim().length < 10) {
                e.preventDefault();
                Swal.error('Data Tidak Valid!', 'Tujuan pinjaman harus diisi minimal 10 karakter.');
                return false;
            }

            if (IS_ADMIN && jumlahPaket > TOTAL_PAKET_TERSEDIA) {
                e.preventDefault();
                Swal.error('Paket Tidak Mencukupi!',
                    `<p>Paket tersedia: <strong>${TOTAL_PAKET_TERSEDIA}</strong></p>
                         <p>Paket diminta: <strong>${jumlahPaket}</strong></p>
                         <p class="text-danger">Kekurangan: <strong>${jumlahPaket - TOTAL_PAKET_TERSEDIA}</strong> paket</p>`
                );
                return false;
            }
        });
    }

    function initializeFormCalculation() {
        // Trigger calculation saat form berubah
        $('#jumlah_paket_dipilih').on('change input keyup', () => {
            performCalculation();
        });

        $('select[name="tenor_pinjaman"], input[name="tenor_pinjaman"]').on('change input', () => {
            performCalculation();
        });

        $('input[name="nik"]').on('change', () => {
            performCalculation();
        });

        $('select[name="nik"]').on('change', () => {
            performCalculation();
        });

        if (IS_ADMIN) {
            $('#jumlah_paket_dipilih').on('input keyup change', function() {
                updatePaketCounter(parseInt($(this).val()) || 0);
            });
        }

        setTimeout(performCalculation, 500);
    }

    function initializeSliderControl() {
        if (!IS_ADMIN) {
            const slider = document.getElementById('jumlah_paket_dipilih_slider');
            const hiddenInput = document.getElementById('jumlah_paket_dipilih');
            const display = document.getElementById('paket_value_display');

            if (slider && hiddenInput && display) {
                slider.addEventListener('input', function() {
                    const value = this.value;
                    hiddenInput.value = value;
                    display.textContent = value + ' Paket';

                    $(hiddenInput).trigger('change');
                });
            }
        }
    }

    function performCalculation() {
        const jumlahPaket = parseInt($('#jumlah_paket_dipilih').val()) || 0;
        const tenorPinjaman = $('select[name="tenor_pinjaman"]').val() || $('input[name="tenor_pinjaman"]').val();
        const nik = $('input[name="nik"]').val() || $('select[name="nik"]').val();

        if (jumlahPaket > 0 && tenorPinjaman && nik && NOMINAL_PER_PAKET > 0) {
            const requestData = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                nik: nik,
                nominal_pinjaman: jumlahPaket * NOMINAL_PER_PAKET,
                tenor_pinjaman: tenorPinjaman
            };
            $.ajax({
                url: "{{ URL::to('pengajuanPinjaman/calculate') }}",
                method: 'POST',
                data: requestData,
                success: function(response) {
                    if (response.success) {
                        const data = response.data;
                        updateCalculationFields(data.nominal_pinjaman, data.bunga_pinjaman, data
                            .total_pinjaman);
                        $('#nominal_pinjaman').val(data.nominal_pinjaman);
                        $('#bunga_pinjaman').val(data.bunga_pinjaman);
                        $('#total_pinjaman').val(data.total_pinjaman);
                        $('#previewCicilan').removeClass('d-none');
                        updatePreviewDetails(data);
                        updateNominalPencairan(data.nominal_pencairan);
                    } else {
                        // Tampilkan error dari backend (validasi nominal pinjaman vs sisa cicilan)
                        $('#previewCicilan').addClass('d-none');
                        resetCalculationFields();
                        Swal.error('Validasi Gagal', response.message || 'Terjadi kesalahan dalam perhitungan');
                    }
                },
                error: function(xhr, status, error) {
                    $('#previewCicilan').addClass('d-none');
                    resetCalculationFields();
                    Swal.error('Error', 'Terjadi kesalahan saat menghitung pinjaman');
                }
            });
        } else {
            $('#previewCicilan').addClass('d-none');
            resetCalculationFields();
        }
    }

    function updateCalculationFields(nominal, bunga, total) {
        $('#nominal_pinjaman_display').val(Format.currency(nominal));
        $('#bunga_pinjaman_display').val(Format.currency(bunga));
        $('#total_pinjaman_display').val(Format.currency(total));
    }

    function updatePreviewDetails(data) {
        $('#previewAngsuranPokok').text(Format.currency(data.pokok_per_bulan));
        $('#previewAngsuranBunga').text(Format.currency(data.bunga_per_bulan));
        $('#previewAngsuranNormal').text(Format.currency(data.total_angsuran));

        const lastInstallment = data.jadwal_cicilan?.[data.jadwal_cicilan.length - 1];
        $('#previewAngsuranTerakhir').text(Format.currency(lastInstallment?.total_angsuran || data
            .total_angsuran));

        $('#previewTotalBunga').text(Format.currency(data.total_bunga));
        $('#previewTenorNormal').text(data.tenor_bulan - 1);
        $('#previewTenor').text(data.tenor_bulan);
        $('#previewBungaRate').text((data.bunga_rate * 100).toFixed(1) + '% per bulan');

        // Update tabel cicilan
        updateCicilanTable(data);
    }

    function updateCicilanTable(data) {
        if (!data.jadwal_cicilan || data.jadwal_cicilan.length === 0) {
            $('#tableCicilanPreview').addClass('d-none');
            return;
        }

        // Destroy DataTable jika sudah ada
        if ($.fn.DataTable.isDataTable('#table_cicilan_preview')) {
            $('#table_cicilan_preview').DataTable().destroy();
        }

        // Isi tbody (tidak ada warna merah untuk Preview Cicilan)
        let tbody = '';
        let saldoAwal = data.nominal_pinjaman || 0;

        data.jadwal_cicilan.forEach((cicilan, index) => {
            const angsuranPokok = cicilan.nominal_pokok ?? cicilan.angsuran_pokok ?? 0;
            const angsuranBunga = cicilan.nominal_bunga ?? cicilan.angsuran_bunga ?? 0;
            const totalAngsuran = cicilan.total_angsuran ?? angsuranPokok + angsuranBunga;

            tbody += `
                <tr>
                    <td class="text-sm font-weight-bold text-center">${index + 1}</td>
                    <td class="text-sm text-end">${Format.currency(saldoAwal)}</td>
                    <td class="text-sm text-end text-primary">${Format.currency(angsuranPokok)}</td>
                    <td class="text-sm text-end text-warning">${Format.currency(angsuranBunga)}</td>
                    <td class="text-sm text-end text-success font-weight-bold">${Format.currency(totalAngsuran)}</td>
                </tr>
            `;

            saldoAwal = Math.max(0, saldoAwal - angsuranPokok);
        });
        $('#cicilanTableBody').html(tbody);

        // Isi tfoot
        const tfoot = `
            <tr class="bg-light">
                <th class="text-sm font-weight-bold">Total</th>
                <th></th>
                <th class="text-sm text-end text-primary font-weight-bold">${Format.currency(data.nominal_pinjaman)}</th>
                <th class="text-sm text-end text-warning font-weight-bold">${Format.currency(data.total_bunga)}</th>
                <th class="text-sm text-end text-success font-weight-bold">${Format.currency(data.total_pinjaman)}</th>
            </tr>
        `;
        $('#cicilanTableFoot').html(tfoot);

        // Tampilkan tabel
        $('#tableCicilanPreview').removeClass('d-none');

        // Initialize DataTable
        $('#table_cicilan_preview').DataTable({
            "pageLength": 10,
            "language": {
                "search": "Cari:",
                "lengthMenu": "Tampilkan _MENU_ data per halaman",
                "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                "infoEmpty": "Tidak ada data",
                "infoFiltered": "(difilter dari _MAX_ total data)",
                "paginate": {
                    "first": "Pertama",
                    "last": "Terakhir",
                    "next": "Selanjutnya",
                    "previous": "Sebelumnya"
                },
                "zeroRecords": "Data tidak ditemukan"
            },
            "dom": 'Bfrtip',
            "buttons": [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1 text-lg text-success"></i><span class="font-weight-bold"> Excel</span>',
                    className: 'btn-export-excel btn btn-secondary',
                    title: 'Breakdown Cicilan Pinjaman',
                    exportOptions: {
                        columns: ':visible'
                    }
                },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="fas fa-file-pdf me-1 text-lg text-danger"></i><span class="font-weight-bold"> PDF</span>',
                    className: 'btn-export-pdf btn btn-secondary',
                    title: 'Breakdown Cicilan Pinjaman',
                    exportOptions: {
                        columns: ':visible'
                    }
                },
                {
                    extend: 'print',
                    text: '<i class="fas fa-print me-1 text-lg text-info"></i><span class="font-weight-bold"> Print</span>',
                    className: 'btn-export-print btn btn-secondary',
                    title: 'Breakdown Cicilan Pinjaman',
                    exportOptions: {
                        columns: ':visible'
                    }
                }
            ]
        });
    }

    function updateNominalPencairan(nominalPencairan) {
        $('#nominal_transfer_display').val(Format.currency(nominalPencairan));
        $('#nominal_transfer').val(nominalPencairan);
    }

    function resetCalculationFields() {
        $('#nominal_pinjaman_display, #bunga_pinjaman_display, #total_pinjaman_display, #nominal_transfer_display')
            .val('Rp 0');
        $('#nominal_pinjaman, #bunga_pinjaman, #total_pinjaman, #nominal_transfer').val('0');
        $('#previewAngsuranPokok, #previewAngsuranBunga, #previewAngsuranNormal, #previewAngsuranTerakhir, #previewTotalBunga')
            .text('Rp 0');
    }

    function updatePaketCounter(jumlahPaket) {
        if (!IS_ADMIN) return;

        const paketSetelah = TOTAL_PAKET_TERSEDIA - jumlahPaket;
        $('#paketSetelah').text(paketSetelah)
            .removeClass('text-info text-danger')
            .addClass(paketSetelah < 0 ? 'text-danger' : 'text-info');
    }


    // Initialize form page (add/edit)
    function initializePengajuanFormPage() {
        initializeSliderControl();

        // Load anggota info akan ditangani oleh KOP201.blade.php
        const nik = $('input[name="nik"]').val() || $('select[name="nik"]').val();
        if (nik) {
            // Trigger loadAnggotaInfo dari global scope (KOP201)
            if (typeof window.loadAnggotaInfo === 'function') {
                window.loadAnggotaInfo();
            }
        }

        initializeFormValidation();
        initializeFormCalculation();
    }
</script>
