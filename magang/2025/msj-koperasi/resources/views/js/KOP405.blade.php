<x-js />

<script>
    $(document).ready(function() {



        const currentUrl = window.location.pathname;
        const isListPage = currentUrl.includes('/list') || currentUrl.includes('/pelunasan') && !currentUrl
            .includes('/show');
        const isShowPage = currentUrl.includes('/show');


        if (isListPage) {
            initializePelunasanListPage();
        } else if (isShowPage) {
            initializePelunasanShowPage();
        }


        function initializePelunasanListPage() {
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
                        sheetName: 'Data Pelunasan',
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
        }


        function initializePelunasanShowPage() {
            // Approval form validation - handle button clicks directly
            $('button[name="action"][type="submit"]').on('click', function(e) {
                e.preventDefault();

                const clickedButton = $(this);
                const form = clickedButton.closest('form');
                const action = clickedButton.attr('value') || clickedButton.val();

                // Debug log
                console.log('Approval action:', action, 'Button:', clickedButton);

                // Double confirmation for approval actions
                const actionText = action === 'approve' ? 'menyetujui' : 'menolak';
                const confirmColor = action === 'approve' ? '#28a745' : '#dc3545';

                Swal.confirm(
                    'Konfirmasi Tindakan',
                    `Apakah Anda yakin ingin ${actionText} pelunasan ini?`,
                    `Ya, ${actionText.charAt(0).toUpperCase() + actionText.slice(1)}!`,
                    'Batal'
                ).then((result) => {
                    if (result.isConfirmed) {

                        clickedButton.prop('disabled', true).html(
                            '<i class="fas fa-spinner fa-spin"></i> Memproses...');


                        let actionInput = form.find('input[name="action"]');
                        if (actionInput.length === 0) {
                            actionInput = $('<input type="hidden" name="action">');
                            form.append(actionInput);
                        }
                        actionInput.val(action);


                        form.off('submit').submit();
                    }
                });
            });

            // Image preview functionality mengikuti pola standar MSJ Framework
            // Gambar akan membuka di tab baru, tidak menggunakan modal custom
            console.log('Image preview menggunakan pola standar: onclick window.open');


            calculatePelunasanDetails();

        }


        function calculatePelunasanDetails() {


            const nominalPelunasan = parseFloat($('input[readonly]').filter(function() {
                return $(this).val().includes('Rp');
            }).val().replace(/[^\d]/g, '')) || 0;

            if (nominalPelunasan > 0) {}
        }


        window.deleteData = function(event, name, msg) {
            event.preventDefault();

            Swal.confirm('Konfirmasi', `Apakah Anda yakin ${msg} data ${name} ini?`, `Ya, ${msg}!`).then((
                result) => {
                if (result.isConfirmed) {
                    event.target.closest('form').submit();
                }
            });

            return false;
        };


        window.confirmApproval = function(action, id) {
            const actionText = action === 'approve' ? 'menyetujui' : 'menolak';
            const confirmColor = action === 'approve' ? '#28a745' : '#dc3545';

            Swal.confirm(
                'Konfirmasi Persetujuan',
                `Apakah Anda yakin ingin ${actionText} pelunasan ini?`,
                `Ya, ${actionText.charAt(0).toUpperCase() + actionText.slice(1)}!`,
                'Batal'
            ).then((result) => {
                if (result.isConfirmed) {

                    const form = $('<form>', {
                        'method': 'POST',
                        'action': "{{ URL::to('pelunasan') }}"
                    });

                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': '_token',
                        'value': $('meta[name="csrf-token"]').attr('content')
                    }));

                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': 'approval_action',
                        'value': '1'
                    }));

                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': 'id_transaksi',
                        'value': id
                    }));

                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': 'action',
                        'value': action
                    }));

                    $('body').append(form);
                    form.submit();
                }
            });
        };


        window.pelunasanUtils = {
            formatCurrency: Format.currency,
            formatPeriodDisplay: Format.period,
            confirmApproval: window.confirmApproval,
            showSuccessMessage: Swal.success,
            showErrorMessage: Swal.error,
            showWarningMessage: Swal.warning
        };

    });
</script>
