<script>
    // ============================================================================
    // SHOW PAGE SPECIFIC FUNCTIONS
    // ============================================================================

    function initializeTransferForm() {
        const transferForm = document.getElementById('transfer-form');
        const transferBtn = document.getElementById('btn-transfer');
        const buktiTransferInput = document.querySelector('input[name="bukti_transfer"]');

        if (transferForm && transferBtn && buktiTransferInput) {
            // File change handler with preview
            buktiTransferInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (!file) return;

                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
                if (!File.validate(file, allowedTypes, 2 * 1024 * 1024)) {
                    e.target.value = '';
                    return;
                }

                const previewImg = document.getElementById('bukti_transferpreview');
                if (previewImg && file.type.startsWith('image/')) {
                    File.preview(file, 'bukti_transferpreview');
                }
            });

            // jQuery handlers for additional functionality
            $('#bukti_transfer').on('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $('#bukti_transferpreview').attr('src', e.target.result);
                    };
                    reader.readAsDataURL(file);
                }
            });

            $('#bukti_transferedit').on('click', function(e) {
                e.preventDefault();
                $('#bukti_transfer').click();
            });

            // Form submission handler
            transferForm.addEventListener('submit', function(e) {
                e.preventDefault();

                if (!buktiTransferInput.files.length) {
                    Swal.warning('File Bukti Transfer Diperlukan!',
                        'Silakan pilih file bukti transfer terlebih dahulu.');
                    return;
                }

                const nominalPencairan = document.getElementById('nominalPencairanInput')?.value ||
                    0;
                const sisaCicilan = document.getElementById('sisaCicilanInput')?.value || 0;
                const actualTransfer = parseFloat(nominalPencairan) - parseFloat(sisaCicilan);
                const nominalFormatted = Format.currency(actualTransfer);

                Swal.confirm('Konfirmasi Transfer',
                    `<div class="text-start">
                            <p><strong>Nominal yang akan ditransfer:</strong></p>
                            <h4 class="text-success">${nominalFormatted}</h4>
                            <hr>
                            <p class="text-warning"><i class="fas fa-exclamation-triangle"></i> Setelah dikonfirmasi, status tidak dapat diubah lagi.</p>
                        </div>`,
                    'Ya, Konfirmasi Transfer'
                ).then((result) => {
                    if (result.isConfirmed) {
                        transferBtn.disabled = true;
                        transferBtn.innerHTML =
                            '<i class="fas fa-spinner fa-spin me-1"></i>Memproses Transfer...';
                        transferForm.submit();
                    }
                });
            });

            // jQuery form submission handler for additional validation
            $('#transfer-form').on('submit', function(e) {
                const buktiTransfer = $('#bukti_transfer')[0].files[0];
                const nominalTransfer = $('input[name="nominal_transfer"]').val();

                if (typeof validateTransferForm === 'function') {
                    if (!validateTransferForm(e)) {
                        return false;
                    }
                }

                $('#btn-transfer').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i>Memproses...');
            });
        }
    }

    function initializeCicilanTable() {
        // Initialize DataTable untuk tabel cicilan jika ada
        if ($('#table_cicilan_pinjaman').length) {
            $('#table_cicilan_pinjaman').DataTable({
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
    }

    function loadCicilanBelumBayarShow() {
        // Data cicilan belum bayar dari controller
        const cicilanBelumBayar = @json($cicilanBelumBayar ?? []);
        const nomorPinjamanSebelumnya = '{{ $nomorPinjamanSebelumnya ?? "" }}';
        const jenisPengajuan = '{{ $table_detail->jenis_pengajuan ?? "" }}';

        console.log('Debug - Jenis Pengajuan:', jenisPengajuan);
        console.log('Debug - Cicilan Belum Bayar:', cicilanBelumBayar);
        console.log('Debug - Nomor Pinjaman Sebelumnya:', nomorPinjamanSebelumnya);

        // Tampilkan info cicilan belum bayar hanya untuk pengajuan top_up yang memiliki data cicilan
        if (jenisPengajuan === 'top_up' && cicilanBelumBayar.length > 0 && nomorPinjamanSebelumnya) {
            showCicilanBelumBayarShow(cicilanBelumBayar, nomorPinjamanSebelumnya);
        }
    }

    function showCicilanBelumBayarShow(cicilanList, nomorPinjaman) {
        $('#nomorPinjamanAktif').text(nomorPinjaman);

        const tableSelector = '#table_cicilan_existing';
        if ($.fn.DataTable.isDataTable(tableSelector)) {
            $(tableSelector).DataTable().destroy();
        }

        // Buat tabel lengkap untuk cicilan belum bayar (sama dengan di add)
        const cicilanHtml = `
            <div class="table-responsive">
                <table class="table display" id="table_cicilan_existing">
                    <thead class="thead-light" style="background-color: #00b7bd4f;">
                        <tr>
                            <th>Cicilan Ke</th>
                            <th>Tanggal Jatuh Tempo</th>
                            <th>Saldo Awal</th>
                            <th>Angsuran Pokok</th>
                            <th>Angsuran Bunga</th>
                            <th>Total Angsuran</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${cicilanList.map(cicilan => {
                            const tanggal = cicilan.tanggal_jatuh_tempo ? Format.date(cicilan.tanggal_jatuh_tempo) : '-';
                            const isPaid = cicilan.status_bayar === 'lunas' || cicilan.status_bayar === 'paid';
                            const rowStyle = !isPaid ? 'background-color:#ffe9ed;' : '';
                            const statusBadge = isPaid
                                ? '<span class="badge bg-success">Lunas</span>'
                                : '<span class="badge bg-danger">Belum Bayar</span>';

                            return `
                                <tr style="${rowStyle}">
                                    <td class="text-sm font-weight-bold text-center">${cicilan.angsuran_ke || '-'}</td>
                                    <td class="text-sm text-center">${tanggal}</td>
                                    <td class="text-sm text-end">${Format.currency(cicilan.saldo_awal || 0)}</td>
                                    <td class="text-sm text-end text-primary">${Format.currency(cicilan.angsuran_pokok || 0)}</td>
                                    <td class="text-sm text-end text-warning">${Format.currency(cicilan.angsuran_bunga || 0)}</td>
                                    <td class="text-sm text-end text-success font-weight-bold">${Format.currency(cicilan.total_angsuran || 0)}</td>
                                    <td class="text-sm text-center">${statusBadge}</td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        `;

        $('#listCicilanBelumBayar').html(cicilanHtml);

        if (cicilanList.length) {
            $(tableSelector).DataTable({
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
                        title: 'Sisa Cicilan Yang Belum Dibayar',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf me-1 text-lg text-danger"></i><span class="font-weight-bold"> PDF</span>',
                        className: 'btn-export-pdf btn btn-secondary',
                        title: 'Sisa Cicilan Yang Belum Dibayar',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print me-1 text-lg text-info"></i><span class="font-weight-bold"> Print</span>',
                        className: 'btn-export-print btn btn-secondary',
                        title: 'Sisa Cicilan Yang Belum Dibayar',
                        exportOptions: {
                            columns: ':visible'
                        }
                    }
                ]
            });
        }

        $('#pinjamanAktifInfo').removeClass('d-none');
    }

    // Initialize show page
    function initializePengajuanShowPage() {
        initializeTransferForm();
        initializeCicilanTable();
        loadCicilanBelumBayarShow();
    }
</script>
