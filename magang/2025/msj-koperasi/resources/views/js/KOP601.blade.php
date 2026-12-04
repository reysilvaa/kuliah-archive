<x-js />

<script>
    $(document).ready(function() {

        const currentUrl = window.location.pathname;
        const isDetailPage = typeof report_data !== 'undefined' || $('#list_{{ $dmenu }}').length > 0;
        const isDashboardPage = !isDetailPage;

        if (isDashboardPage) {
            initializeDashboardPage();
        }

        function initializeDashboardPage() {
            cleanupExistingDataTables();
            hideStuckModals();
            initializeGenerateModal();
            initializeFormSubmission();
            initializeFilterChanges();
            handlePageVisibility();
        }

        function initializeGenerateModal() {
            $('.btn-generate').on('click', function() {
                const reportType = $(this).data('type');
                const reportTitle = $(this).data('title');

                $('#report_type').val(reportType);
                $('#generateModalLabel').text(`Generate ${reportTitle}`);
                showFiltersForReportType(reportType);
                updateReportPreview();
                resetForm();
            });
        }

        function showFiltersForReportType(reportType) {

            $('#additional-filters').hide();
            $('.pinjaman-filters, .shu-filters, .potongan-filters, .debitkredit-filters').hide();


            $('#bulan, #status, #jenis_potongan, #type').prop('required', false);

            $('#base-filter').show();
            $('#bulan').closest('.col-md-6').show();
            $('#tahun').closest('.col-md-12').removeClass('col-md-12').addClass('col-md-6');


            $('#bulan').prop('required', true);

            switch (reportType) {
                case 'pinjaman':
                    $('#additional-filters').show();
                    $('.pinjaman-filters').show();
                    $('#status').prop('required', true);
                    break;
                case 'shu':
                    $('#bulan').closest('.col-md-6').hide();
                    $('#bulan').prop('required', false);
                    $('#tahun').closest('.col-md-6').removeClass('col-md-6').addClass('col-md-12');
                    break;
                case 'potongan':
                    $('#additional-filters').show();
                    $('.potongan-filters').show();
                    $('#jenis_potongan').prop('required', true);
                    break;
                case 'debitkredit':
                    $('#additional-filters').show();
                    $('.debitkredit-filters').show();
                    $('#type').prop('required', true);
                    break;
            }
        }

        function initializeFormSubmission() {
            $('#form-generate-report').on('submit', function(e) {
                e.preventDefault();

                const reportType = $('#report_type').val();

                if (!reportType) {
                    Swal.error('Data Tidak Valid!', 'Tipe laporan tidak valid');
                    return;
                }

                const formAction = "{{ URL::to('reportrekap/generate') }}" + "/" + reportType;
                $('#form-generate-report').attr('action', formAction);

                $('#generateModal').modal('hide');

                Swal.loading('Sedang Generate Laporan...',
                    'Mohon tunggu, sedang memproses data laporan.');

                const csrfToken = $('meta[name="csrf-token"]').attr('content') || $(
                    'input[name="_token"]').val();
                const formData = $('#form-generate-report').serialize();

                $.ajax({
                    url: formAction,
                    method: 'POST',
                    data: formData,
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    timeout: 60000,
                    success: function(response) {
                        if (response.success) {
                            Swal.success('Berhasil!',
                                'Laporan berhasil di-generate. Mengarahkan ke halaman laporan...',
                                2000).then(() => {
                                window.location.href = response
                                    .redirect_url;
                            });
                        } else {
                            Swal.error('Error!', response.message ||
                                'Terjadi kesalahan saat generate laporan'
                            );
                        }
                    },
                    error: function(xhr, status, error) {
                        let errorMessage =
                            'Terjadi kesalahan saat generate laporan.';

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.status === 422) {
                            errorMessage =
                                'Data yang dimasukkan tidak valid.';
                        } else if (xhr.status === 401) {
                            errorMessage =
                                'Sesi login telah berakhir. Silakan login kembali.';
                        }

                        Swal.error('Error!', errorMessage);

                        if (xhr.status === 401) {
                            setTimeout(() => window.location.href =
                                "{{ URL::to('login') }}", 2000);
                        }
                    }
                });
            });
        }

        function initializeFilterChanges() {
            $('#bulan, #tahun, #status, #jenis_potongan, #type, #nik').on('change keyup', function() {
                updateReportPreview();
            });
        }

        function updateReportPreview() {
            const reportType = $('#report_type').val();
            const bulan = $('#bulan').val();
            const tahun = $('#tahun').val();

            const reportNames = {
                'pinjaman': 'Laporan Pinjaman',
                'shu': 'Laporan SHU',
                'potongan': 'Laporan Potongan',
                'debitkredit': 'Laporan Debit & Kredit'
            };

            $('#preview-type').text(reportNames[reportType] || 'Belum dipilih');

            let periodeText = '';

            if (reportType === 'shu') {
                if (tahun) {
                    periodeText = `Tahun ${tahun}`;
                } else {
                    periodeText = 'Pilih Tahun';
                }
            } else {
                // For other reports (pinjaman, potongan, debitkredit)
                if (bulan && bulan !== 'all' && tahun) {
                    periodeText = `${Format.monthName(bulan)} ${tahun}`;
                } else if (bulan === 'all' && tahun) {
                    periodeText = `Semua Bulan ${tahun}`;
                } else if (tahun) {
                    periodeText = `Tahun ${tahun}`;
                } else if (bulan && bulan !== 'all') {
                    periodeText = `Bulan ${Format.monthName(bulan)}`;
                } else {
                    periodeText = 'Semua Periode';
                }
            }
            $('#preview-periode').text(periodeText);

            let filterText = '';
            let hasFilter = false;

            switch (reportType) {
                case 'pinjaman':
                    const status = $('#status').val();
                    const nik = $('#nik').val();
                    let pinjamanFilters = [];

                    if (status && status !== 'all') {
                        const statusNames = {
                            'approve': 'Approved',
                            'pending': 'Pending',
                            'rejected': 'Rejected',
                            'sudah_transfer': 'Sudah Transfer',
                            'belum_transfer': 'Belum Transfer'
                        };
                        pinjamanFilters.push(`Status: ${statusNames[status] || status}`);
                    } else if (status === 'all') {
                        pinjamanFilters.push('Semua Status');
                    }

                    if (nik && nik.trim() !== '') {
                        pinjamanFilters.push(`NIK: ${nik}`);
                    }

                    if (pinjamanFilters.length > 0) {
                        filterText = pinjamanFilters.join(', ');
                        hasFilter = true;
                    }
                    break;
                case 'potongan':
                    const jenisPotongan = $('#jenis_potongan').val();
                    if (jenisPotongan && jenisPotongan !== 'all') {
                        const jenisNames = {
                            'simpanan': 'Simpanan Saja',
                            'cicilan': 'Cicilan Saja'
                        };
                        filterText = jenisNames[jenisPotongan] || jenisPotongan;
                        hasFilter = true;
                    } else if (jenisPotongan === 'all') {
                        filterText = 'Semua Jenis Potongan';
                        hasFilter = true;
                    }
                    break;
                case 'debitkredit':
                    const typeTransaksi = $('#type').val();
                    if (typeTransaksi && typeTransaksi !== 'all') {
                        const typeNames = {
                            'debit': 'Debit',
                            'kredit': 'Kredit'
                        };
                        filterText = `Transaksi ${typeNames[typeTransaksi] || typeTransaksi}`;
                        hasFilter = true;
                    } else if (typeTransaksi === 'all') {
                        filterText = 'Semua Transaksi';
                        hasFilter = true;
                    }
                    break;
            }

            if (hasFilter) {
                $('#preview-filter').text(filterText);
                $('#preview-filter-container').show();
            } else {
                $('#preview-filter-container').hide();
            }
        }

        function resetForm() {
            Form.reset('#form-generate-report');
            updateReportPreview();
        }

        function cleanupExistingDataTables() {
            $('[id^="list_"]').each(function() {
                if ($.fn.DataTable.isDataTable('#' + this.id)) {
                    try {
                        $('#' + this.id).DataTable().destroy();
                    } catch (error) {
                        $('#' + this.id).removeData('DataTable');
                    }
                }
            });
        }

        function hideStuckModals() {
            Swal.cleanup();
        }

        function handlePageVisibility() {
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden) {
                    cleanupExistingDataTables();
                    hideStuckModals();
                }
            });

            window.addEventListener('pageshow', function(event) {
                if (event.persisted) {
                    cleanupExistingDataTables();
                    hideStuckModals();
                }
            });

            window.addEventListener('focus', function() {
                hideStuckModals();
            });
        }

        window.ReportRekapJS = {
            hideStuckModals: hideStuckModals,
            cleanupExistingDataTables: cleanupExistingDataTables,
            forceCleanup: function() {
                hideStuckModals();
                cleanupExistingDataTables();
            }
        };

        window.reportRekapUtils = {
            formatCurrency: Format.currency,
            formatDate: Format.date,
            formatMonthName: Format.monthName,
            showSuccessMessage: Swal.success,
            showErrorMessage: Swal.error,
            showWarningMessage: Swal.warning,
            showLoadingMessage: Swal.loading
        };

    });
</script>
