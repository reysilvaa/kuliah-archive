<x-js />

<script>
    $(document).ready(function() {
        let columnAbjad = '';

        // Destroy existing DataTable if it exists
        if ($.fn.DataTable.isDataTable('#list_{{ $dmenu }}')) {
            $('#list_{{ $dmenu }}').DataTable().destroy();
        }

        $('#list_{{ $dmenu }}').DataTable({
            paging: false,
            info: false,
            searching: true,
            responsive: true,
            language: {
                search: "Cari :",
                lengthMenu: "Tampilkan _MENU_ baris",
                zeroRecords: "Maaf - Data tidak ada",
                info: "Data _START_ - _END_ dari _TOTAL_",
                infoEmpty: "Tidak ada data",
                infoFiltered: "(pencarian dari _MAX_ data)"
            },
            dom: '<"row d-flex justify-content-between align-items-center"<"col-lg-12 d-flex justify-content-between align-items-center"Bf>>rtip',
            columnDefs: [{
                orderable: false,
                targets: [0]
            }],
            order: [
                [2, 'desc']
            ],
            buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1 text-lg text-success"></i><span class="font-weight-bold"> Excel</span>',
                    autoFilter: true,
                    sheetName: 'Data Pelunasan Manual',
                    customize: function(xlsx) {
                        var sheet = xlsx.xl.worksheets['sheet1.xml'];

                        sheet.querySelectorAll('row c[r^="' + columnAbjad + '"]').forEach((
                            row) => {

                            let cell = row.querySelector('is t');
                            if (cell && (cell.textContent === 'Rejected' || cell
                                    .textContent === 'Ditolak')) {
                                row.setAttribute('s', '10');
                            }
                        });
                    },
                    exportOptions: {
                        columns: ':not(:first-child)'
                    },
                },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="fas fa-file-pdf me-1 text-lg text-danger"></i><span class="font-weight-bold"> PDF</span>',
                    exportOptions: {
                        columns: ':not(:first-child)'
                    },
                },
                {
                    extend: 'print',
                    text: '<i class="fas fa-print me-1 text-lg text-info"></i><span class="font-weight-bold"> Print</span>',
                    exportOptions: {
                        columns: ':not(:first-child)'
                    },
                },
            ],
            initComplete: function() {
                var searchBarHtml = `
                <div class="dataTables_filter d-flex justify-content-end">
                    <form method="GET" action="{{ url($url_menu) }}" class="d-flex">
                        <input type="text" name="search" class="form-control me-2" placeholder="Search..." value="{{ request('search') }}">
                    </form>
                </div>
            `;
                $('.dataTables_filter').remove();
                $(searchBarHtml).insertAfter('.dt-buttons');

                // Find status column after DataTable is initialized
                let numColumns = $('#list_{{ $dmenu }}').DataTable().columns().count();
                let columnNames = '';
                for (let index = 0; index < numColumns; index++) {
                    columnNames = $('#list_{{ $dmenu }}').DataTable().columns(index)
                        .header()[0]
                        .textContent;
                    if (columnNames == 'Status' || columnNames == 'status' || columnNames ==
                        'Status Pelunasan') {
                        columnAbjad = String.fromCharCode(65 + index);
                    }
                }
            }
        });

        $('.dt-button').addClass('btn btn-secondary');
        $('.dt-button').removeClass('dt-button');

        <?= $authorize->excel == '0' ? "$('.buttons-excel').remove();" : '' ?>
        <?= $authorize->pdf == '0' ? "$('.buttons-pdf').remove();" : '' ?>
        <?= $authorize->print == '0' ? "$('.buttons-print').remove();" : '' ?>

        // Form handling for show page
        const buktiPelunasanInput = document.getElementById('bukti_pelunasan');
        if (buktiPelunasanInput) {
            buktiPelunasanInput.addEventListener('change', function() {
                const file = this.files[0];
                const preview = document.getElementById('bukti_pelunasanpreview');

                if (file && preview) {
                    if (File.validate(file, ['image/jpeg', 'image/jpg', 'image/png'], 2 *
                            1024 *
                            1024)) {
                        File.preview(file, 'bukti_pelunasanpreview');
                    } else {
                        this.value = '';
                        preview.src = "{{ asset('storage/noimage.png') }}";
                    }
                } else if (preview) {
                    preview.src = "{{ asset('storage/noimage.png') }}";
                }
            });
        }

        const pelunasanForm = document.getElementById('pelunasan-form');
        if (pelunasanForm) {
            pelunasanForm.addEventListener('submit', function(e) {
                const buktiInput = document.getElementById('bukti_pelunasan');
                const konfirmasiCheckbox = document.getElementById('konfirmasi');

                if (!buktiInput.files || buktiInput.files.length === 0) {
                    e.preventDefault();
                    Swal.warning('Bukti Pelunasan Diperlukan!',
                        'Harap upload bukti pelunasan terlebih dahulu.');
                    return false;
                }

                if (!konfirmasiCheckbox.checked) {
                    e.preventDefault();
                    Swal.warning('Konfirmasi Diperlukan!',
                        'Harap centang kotak konfirmasi terlebih dahulu.');
                    return false;
                }

                const submitBtn = document.getElementById('btn-submit');
                if (submitBtn) {
                    submitBtn.innerHTML =
                        '<i class="fas fa-spinner fa-spin me-1"></i>Mengirim...';
                    submitBtn.disabled = true;
                }
            });
        }

        window.showImageModal = Swal.showImage;

        window.pelunasanManualUtils = {
            showImageModal: Swal.showImage,
            showSuccessMessage: Swal.success,
            showErrorMessage: Swal.error,
            showWarningMessage: Swal.warning
        };
    });
</script>
