<x-js />

<script>
    // Define handleGeneratePotongan globally for onclick handler
    window.handleGeneratePotongan = function() {
        $('#generateModal').modal('show');
    };

    let columnAbjad = '';
    
    // Form submission handler - using event delegation to work after page reload
    $(document).on('submit', '#generate-form', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const bulan = $('#bulan').val();
        const tahun = $('#tahun').val();
        
        if (!bulan || !tahun) {
            return false;
        }
        
        const monthNames = {
            "1": "Januari",
            "2": "Februari", 
            "3": "Maret",
            "4": "April",
            "5": "Mei",
            "6": "Juni",
            "7": "Juli",
            "8": "Agustus",
            "9": "September",
            "10": "Oktober",
            "11": "November",
            "12": "Desember"
        };
        
        const monthName = monthNames[bulan];
        const confirmMessage = 'Apakah Anda yakin ingin generate potongan untuk periode ' + monthName + ' ' + tahun + '?';
        
        // Check if Swal is available, if not wait for it
        function showConfirmation() {
            if (typeof window.Swal !== 'undefined' && window.Swal.confirm) {
                window.Swal.confirm(
                    'Konfirmasi Generate Potongan',
                    confirmMessage,
                    'Ya',
                    'Tidak'
                ).then((result) => {
                    if (result.isConfirmed) {
                        // Create a temporary form to submit without triggering the event handler again
                        const tempForm = $('<form>', {
                            'method': 'POST',
                            'action': form.attr('action')
                        });
                        
                        // Copy all form data
                        form.find('input, select, textarea').each(function() {
                            const input = $(this);
                            tempForm.append($('<input>', {
                                'type': 'hidden',
                                'name': input.attr('name'),
                                'value': input.val()
                            }));
                        });
                        
                        // Add to body and submit
                        $('body').append(tempForm);
                        tempForm.submit();
                    }
                });
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Konfirmasi Generate Potongan',
                    html: confirmMessage,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya',
                    cancelButtonText: 'Tidak',
                    confirmButtonColor: '#028284',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Create a temporary form to submit without triggering the event handler again
                        const tempForm = $('<form>', {
                            'method': 'POST',
                            'action': form.attr('action')
                        });
                        
                        // Copy all form data
                        form.find('input, select, textarea').each(function() {
                            const input = $(this);
                            tempForm.append($('<input>', {
                                'type': 'hidden',
                                'name': input.attr('name'),
                                'value': input.val()
                            }));
                        });
                        
                        // Add to body and submit
                        $('body').append(tempForm);
                        tempForm.submit();
                    }
                });
            } else {
                // Fallback to native confirm if Swal not available
                if (confirm(confirmMessage)) {
                    form[0].submit();
                }
            }
        }
        
        showConfirmation();
    });

    $(document).ready(function() {
        @if ($show_data ?? false)
            // Column detection for status - only when data is shown
            if ($('#list_{{ $dmenu ?? 'KOP401' }}').length) {
                try {
                    let numColumns = $('#list_{{ $dmenu ?? 'KOP401' }}').DataTable().columns().count();
                    let columnNames = '';
                    for (let index = 0; index < numColumns; index++) {
                        columnNames = $('#list_{{ $dmenu ?? 'KOP401' }}').DataTable().columns(index).header()[0].textContent;
                        if (columnNames == 'Status' || columnNames == 'status') {
                            columnAbjad = String.fromCharCode(65 + index);
                        }
                    }
                } catch (e) {
                    // DataTable not ready yet
                }
            }

            // Show note for inactive data
            if ($('*').hasClass('not')) {
                $('#noted').html(`<code>Note : <i aria-hidden="true" style="color: #ffc2cd;"
                class="fas fa-circle"></i> Data not active </code>`);
            }
        @endif
    });

    // DataTable initialization
    @if ($show_data ?? false)
        if ($('#list_{{ $dmenu ?? 'KOP401' }}').length) {
            $('#list_{{ $dmenu ?? 'KOP401' }}').DataTable({
                "language": {
                    "search": "Cari :",
                    "lengthMenu": "Tampilkan MENU baris",
                    "zeroRecords": "Maaf - Data tidak ada",
                    "info": "Data START - END dari TOTAL",
                    "infoEmpty": "Tidak ada data",
                    "infoFiltered": "(pencarian dari MAX data)"
                },
                paging: false,
                info: false,
                searching: true,
                responsive: true,
                dom: '<"row d-flex justify-content-between align-items-center"<"col-lg-12 d-flex justify-content-between align-items-center"Bf>>rtip',
                buttons: @include('components.export.datatable-buttons')
            });

            $('.dt-button').addClass('btn btn-secondary');
            $('.dt-button').removeClass('dt-button');
        }
    @endif
</script>
