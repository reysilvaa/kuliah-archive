<x-js />

<script>
    // Global Constants - Available to all included files
    const TOTAL_PAKET_TERSEDIA = {{ $totalPaket ?? 0 }};
    const NOMINAL_PER_PAKET = {{ $nominalPerPaket ?? 0 }};
    const IS_ADMIN = {{ json_encode($isAdmin ?? false) }};
</script>

<style>
    .bg-danger-light,
    .bg-danger-light.selected,
    tr[style*="background-color: #ffe9ed"].selected {
        background-color: #ffe9ed !important;
    }

    .bg-success-light,
    .bg-success-light.selected,
    tr[style*="background-color: #e8f5e9"].selected {
        background-color: #e8f5e9 !important;
    }

    table.dataTable tbody tr:hover,
    table.dataTable tbody tr.selected {
        background-color: inherit !important;
    }

    #list_KOP201 tbody tr:hover td {
        position: relative;
    }

    #list_KOP201 tbody tr:hover td::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.03);
        pointer-events: none;
        z-index: 0;
    }

    #list_KOP201 tbody tr td>* {
        position: relative;
        z-index: 1;
    }

    table.dataTable tbody tr[data-status="rejected"]:hover,
    table.dataTable tbody tr[data-active="0"]:hover,
    table.dataTable tbody tr[data-status="rejected"].selected,
    table.dataTable tbody tr[data-active="0"].selected {
        background-color: #ffe9ed !important;
    }

    table.dataTable tbody tr[data-status="approve"]:hover,
    table.dataTable tbody tr[data-status="approve"].selected {
        background-color: inherit !important;
    }
</style>

<script>
    // ============================================================================
    // GLOBAL UTILITIES AND ANGGOTA INFO FUNCTIONS
    // ============================================================================

    function loadAnggotaInfo() {
        const nik = $('input[name="nik"]').val() || $('select[name="nik"]').val();
        if (!nik) {
            resetAnggotaInfo();
            return;
        }

        showLoadingStates();
        // Hanya panggil checkJenisPengajuan yang sudah handle semuanya
        checkJenisPengajuan(nik);
    }

    function updateJoinFields(anggotaInfo) {
        // Langsung update dari data yang sudah ada, tanpa AJAX lagi
        if (anggotaInfo && anggotaInfo.nama_lengkap) {
            $('#join_nik').val(anggotaInfo.nama_lengkap);
        } else {
            $('#join_nik').val('');
        }
    }

    function resetAnggotaInfo() {
        $('#jenisPengajuanInfo').addClass('d-none');
        $('#jenisPengajuanBadge').text('BARU').removeClass('bg-warning').addClass('bg-primary');
        $('#jenisPengajuanText').text('Pinjaman Baru');
        $('input[name="jenis_pengajuan"]').val('baru');
        $('#pinjamanAktifInfo').addClass('d-none');
        // Reset join fields
        $('#join_nik').val('');
    }

    function showLoadingStates() {
        $('#jenisPengajuanInfo').removeClass('d-none');
        $('#jenisPengajuanStatus').text('MENGECEK...').removeClass(
            'bg-primary bg-success bg-warning bg-danger').addClass('bg-info');
        $('#jenisPengajuanKeterangan').text('Sedang menganalisis riwayat pinjaman...');
    }

    function checkJenisPengajuan(nik) {
        if (!nik) return;

        $.ajax({
            url: "{{ URL::to('pengajuanPinjaman/checkJenisPengajuan') }}",
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                nik: nik
            },
            success: function(response) {
                if (response.success) {
                    const data = response.data;

                    // Update join fields dari response
                    updateJoinFields(data.anggota_info);

                    $('input[name="jenis_pengajuan"]').val(data.jenis_pengajuan);
                    $('#jenisPengajuanText').text(data.jenis_pengajuan === 'baru' ?
                        'Pinjaman Baru' : 'Top Up');
                    $('#jenisPengajuanKeterangan').text(data.keterangan);

                    // Show SweetAlert jika ada pending loan
                    if (data.keterangan && (
                        data.keterangan.includes('sedang menunggu persetujuan') ||
                        data.keterangan.includes('sudah disetujui dan menunggu transfer')
                    )) {
                        Swal.error('Pengajuan Belum Selesai!',
                            `${data.keterangan}<br><br><small>Harap tunggu hingga proses sebelumnya selesai atau hubungi admin.</small>`
                        );
                    }

                    const statusBadge = $('#jenisPengajuanStatus');
                    const mainBadge = $('#jenisPengajuanBadge');

                    if (data.jenis_pengajuan === 'top_up') {
                        statusBadge.text('TOP UP').removeClass('bg-info bg-primary bg-danger bg-success')
                            .addClass('bg-warning');
                        mainBadge.text('TOP UP').removeClass('bg-primary bg-danger').addClass(
                            'bg-warning');

                        if (data.cicilan_belum_bayar?.length > 0) {
                            showCicilanBelumBayar(data.cicilan_belum_bayar, data.pinjaman_aktif
                                ?.nomor_pinjaman || '-');
                        }
                    } else {
                        statusBadge.text('PINJAMAN BARU').removeClass('bg-info bg-warning')
                            .addClass('bg-success');
                        mainBadge.text('BARU').removeClass('bg-warning').addClass('bg-primary');

                        if (data.cicilan_belum_bayar?.length > 0 && data.pinjaman_aktif) {
                            showCicilanBelumBayar(data.cicilan_belum_bayar, data.pinjaman_aktif
                                ?.nomor_pinjaman || '-', true);
                        } else {
                            $('#pinjamanAktifInfo').addClass('d-none');
                        }
                    }
                }
            },
            error: function() {
                $('#jenisPengajuanStatus').text('PINJAMAN BARU').removeClass('bg-info')
                    .addClass('bg-success');
                $('#jenisPengajuanKeterangan').text(
                    'Menggunakan default: Pinjaman Baru (tidak dapat mengecek riwayat)');
                $('#jenisPengajuanBadge').text('BARU').removeClass('bg-warning').addClass(
                    'bg-primary');
                $('#jenisPengajuanText').text('Pinjaman Baru');
                $('input[name="jenis_pengajuan"]').val('baru');
                $('#pinjamanAktifInfo').addClass('d-none');

                const currentNominal = Format.parseCurrency($('#nominal_pinjaman_display')
                    .val());
                if (currentNominal > 0) {
                    updateNominalPencairan(currentNominal);
                }
            }
        });
    }

    function showCicilanBelumBayar(cicilanList, nomorPinjaman, isWarning = false) {
        $('#nomorPinjamanAktif').text(nomorPinjaman);

        const tableSelector = '#table_cicilan_existing';
        if ($.fn.DataTable.isDataTable(tableSelector)) {
            $(tableSelector).DataTable().destroy();
        }

        // Buat tabel lengkap untuk cicilan belum bayar (sama dengan Preview Cicilan)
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

        const pinjamanInfoCard = $('#pinjamanAktifInfo');
        const cardElement = pinjamanInfoCard.find('.border');
        const titleElement = pinjamanInfoCard.find('h6');

        if (isWarning) {
            cardElement.removeClass('border-warning bg-light')
                .addClass('border-danger bg-danger-light');
            titleElement.removeClass('text-warning text-success')
                .addClass('text-danger')
                .html('<i class="fas fa-exclamation-triangle me-2"></i>Cicilan Belum Lunas (Tidak Eligible Top-Up)');
        } else {
            cardElement.removeClass('border-danger bg-danger-light')
                .addClass('border-warning bg-light');
            titleElement.removeClass('text-danger text-success')
                .addClass('text-warning')
                .html('<i class="fas fa-info-circle me-2"></i>Sisa Cicilan Yang Belum Dibayar');
        }

        pinjamanInfoCard.removeClass('d-none');
    }

    // ============================================================================
    // FORM CHANGE HANDLERS
    // ============================================================================

    function checkJenisPengajuanOnFormChange() {
        const nik = $('input[name="nik"]').val() || $('select[name="nik"]').val();
        if (nik) {
            checkJenisPengajuan(nik);
        }
    }

    // ============================================================================
    // GLOBAL WINDOW FUNCTIONS
    // ============================================================================

    function validateTransferForm(event) {
        const buktiTransfer = $('#bukti_transfer')[0].files[0];
        const nominalTransfer = parseFloat($('input[name="nominal_transfer"]').val());

        if (!buktiTransfer) {
            event.preventDefault();
            Swal.warning('Bukti Transfer Diperlukan!',
                'Silakan upload bukti transfer terlebih dahulu.');
            return false;
        }

        if (!nominalTransfer || nominalTransfer <= 0) {
            event.preventDefault();
            Swal.warning('Nominal Transfer Tidak Valid!',
                'Silakan masukkan nominal transfer yang valid.');
            return false;
        }

        return true;
    }

    function submitFormAfterPreview() {
        const formId = $('form[id$="-form"]').attr('id');
        if (formId) {
            document.getElementById(formId).submit();
        }
    }

    function initializeGlobalUtilities() {
        // KOP201 specific global functions
        window.loadAnggotaInfo = loadAnggotaInfo;
        window.validateTransferForm = validateTransferForm;
        window.submitFormAfterPreview = submitFormAfterPreview;
        window.checkJenisPengajuanOnFormChange = checkJenisPengajuanOnFormChange;
        window.checkJenisPengajuan = checkJenisPengajuan;

        // Pengajuan utilities
        window.pengajuanUtils = {
            formatCurrency: Format.currency,
            parseCurrency: Format.parseCurrency
        };

        // Set up global event handlers for NIK changes (single source of truth)
        // Only for pages that have NIK input/select elements (add/edit pages)
        if ($('input[name="nik"], select[name="nik"]').length > 0) {
            $(document).off('change', 'input[name="nik"], select[name="nik"]').on('change', 'input[name="nik"], select[name="nik"]', function() {
                loadAnggotaInfo();
            });
        }
    }


    // ============================================================================
    // MAIN INITIALIZATION
    // ============================================================================

    $(document).ready(function() {
        // Initialize global utilities first
        initializeGlobalUtilities();

        // Initialize based on current URL
        const currentUrl = window.location.pathname;

        if (currentUrl.includes('/list') || (currentUrl.includes('pengajuanPinjaman') && !currentUrl.includes(
                '/add') && !currentUrl.includes('/edit') && !currentUrl.includes('/show'))) {} else if (
            currentUrl.includes('/add') || currentUrl.includes('/edit')) {
            // Include form page specific functions
            if (typeof initializePengajuanFormPage === 'function') {
                initializePengajuanFormPage();
            }
        } else if (currentUrl.includes('/show')) {
            // Include show page specific functions - no need for loadAnggotaInfo since data is readonly
            if (typeof initializePengajuanShowPage === 'function') {
                initializePengajuanShowPage();
            }
        }
    });
</script>

{{-- Include page-specific JavaScript based on current URL --}}
@php
    $currentUrl = request()->path();
@endphp

@if ($currentUrl == 'pengajuanPinjaman' || str_contains($currentUrl, '/list'))
    @include('js.pinjaman.list')
@elseif (str_contains($currentUrl, '/add'))
    @include('js.pinjaman.add')
@elseif (str_contains($currentUrl, '/edit'))
    @include('js.pinjaman.edit')
@elseif (str_contains($currentUrl, '/show'))
    @include('js.pinjaman.show')
@endif
