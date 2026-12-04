<x-js />

<script>
    /**
     * ============================================
     * KOP403 - SHU Management JavaScript
     * ============================================
     */

    const SHU = {
        // ============================================
        // Global Functions
        // ============================================
        
        showGenerateModal() {
            $('#generateModal').modal('show');
        },

        submitGenerateForm(confirmRegenerate = false, tahun = null) {
            const form = document.getElementById('generate-form');
            if (!form) return;

            if (confirmRegenerate) {
                this._addHiddenInput(form, 'confirm_regenerate', '1');
                if (tahun) this._addHiddenInput(form, 'tahun', tahun);
            }

            form.submit();
        },

        confirmDelete(encryptedId) {
            Swal.confirmDelete('data SHU ini').then((result) => {
                if (result.isConfirmed) {
                    this._submitDeleteForm(encryptedId);
                }
            });
        },

        // ============================================
        // Private Helpers
        // ============================================
        
        _addHiddenInput(form, name, value) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        },

        _submitDeleteForm(encryptedId) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "{{ URL::to('shu') }}" + "/" + encryptedId;

            this._addHiddenInput(form, '_method', 'DELETE');
            this._addHiddenInput(form, '_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

            document.body.appendChild(form);
            form.submit();
        },

        // ============================================
        // DataTable Initialization
        // ============================================
        
        initializeDataTable(tableId, columnAbjad = '') {
            const $table = $('#' + tableId);
            
            // Prevent re-initialization
            if (!$table.length) return;
            if ($.fn.DataTable.isDataTable($table)) {
                $table.DataTable().destroy();
            }
            
            $table.DataTable({
                "language": {
                    "search": "Cari :",
                    "lengthMenu": "Tampilkan _MENU_ baris",
                    "zeroRecords": "Maaf - Data tidak ada",
                    "info": "Data _START_ - _END_ dari _TOTAL_",
                    "infoEmpty": "Tidak ada data",
                    "infoFiltered": "(pencarian dari _MAX_ data)"
                },
                paging: false,
                info: false,
                searching: true,
                responsive: true,
                dom: '<"row d-flex justify-content-between align-items-center"<"col-lg-12 d-flex justify-content-between align-items-center"Bf>>rtip',
                order: [[1, 'asc'], [2, 'desc']],
                buttons: [
                    @if(isset($authorize) && $authorize->excel == '1')
                    {
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel me-1 text-lg text-success"></i><span class="font-weight-bold"> Excel</span>',
                        autoFilter: true,
                        sheetName: 'Data SHU',
                        customize: function(xlsx) {
                            if (columnAbjad) {
                                var sheet = xlsx.xl.worksheets['sheet1.xml'];
                                sheet.querySelectorAll('row c[r^="' + columnAbjad + '"]').forEach((row) => {
                                    let cell = row.querySelector('is t');
                                    if (cell && cell.textContent === 'Tidak Aktif') {
                                        row.setAttribute('s', '10');
                                    }
                                });
                            }
                        },
                        exportOptions: {
                            columns: ':not(:first-child)'
                        },
                    },
                    @endif
                    @if(isset($authorize) && $authorize->pdf == '1')
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf me-1 text-lg text-danger"></i><span class="font-weight-bold"> PDF</span>',
                        exportOptions: {
                            columns: ':not(:first-child)'
                        },
                    },
                    @endif
                    @if(isset($authorize) && $authorize->print == '1')
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print me-1 text-lg text-info"></i><span class="font-weight-bold"> Print</span>',
                        exportOptions: {
                            columns: ':not(:first-child)'
                        },
                    }
                    @endif
                ]
            });
            
            // Style buttons
            $('.dt-button').addClass('btn btn-secondary').removeClass('dt-button');
        },

        getStatusColumnAbjad(tableId) {
            const $table = $('#' + tableId);
            if (!$table.length) return '';
            
            let columnAbjad = '';
            $table.find('thead th').each(function(index) {
                const columnName = $(this).text().trim();
                if (columnName === 'Status' || columnName === 'status') {
                    columnAbjad = String.fromCharCode(65 + index);
                    return false;
                }
            });
            
            return columnAbjad;
        },

        // ============================================
        // Page Handlers
        // ============================================
        
        handleListPage() {
            // Handle regenerate confirmation
            if (window.shuNeedsConfirm && window.shuConfirmData) {
                const { tahun, existingCount } = window.shuConfirmData;
                
                Swal.confirm(
                    'Konfirmasi Generate Ulang',
                    `Terdapat <strong>${existingCount}</strong> data SHU tahun <strong>${tahun}</strong>.<br><br>Apakah akan lanjut rekap SHU?<br><small class="text-muted">Data yang ada akan diperbarui dengan perhitungan terbaru</small>`,
                    'Ya, Lanjutkan!',
                    'Batal'
                ).then((result) => {
                    if (result.isConfirmed) {
                        this.submitGenerateForm(true, tahun);
                    }
                });
            }

            // Initialize DataTable
            if (window.shuShowData && window.shuDmenu) {
                const tableId = 'list_' + window.shuDmenu;
                const columnAbjad = this.getStatusColumnAbjad(tableId);
                this.initializeDataTable(tableId, columnAbjad);
            }

            // Update note for inactive records
            if ($('*').hasClass('not')) {
                $('#noted').html(`<code>Note : <i aria-hidden="true" style="color: #ffc2cd;" class="fas fa-circle"></i> Data not active </code>`);
            }
        },

        handleFormPage() {
            $('#shu-form').on('submit', (e) => {
                const periode = $('input[name="periode"]').val();
                const nik = $('select[name="nik"]').val();
                const simpananTotal = parseFloat($('input[name="simpanan_total"]').val()) || 0;
                const bungaTotal = parseFloat($('input[name="bunga_total"]').val()) || 0;

                if (!periode || periode.length !== 4) {
                    e.preventDefault();
                    Swal.error('Data Tidak Valid!', 'Periode harus berformat YYYY (4 digit tahun).');
                    return false;
                }

                if (!nik) {
                    e.preventDefault();
                    Swal.error('Data Tidak Valid!', 'NIK anggota harus dipilih.');
                    return false;
                }

                if (simpananTotal < 0 || bungaTotal < 0) {
                    e.preventDefault();
                    Swal.error('Data Tidak Valid!', 'Simpanan dan bunga tidak boleh negatif.');
                    return false;
                }
            });
        }
    };

    // Expose to global window
    window.showGenerateModal = () => SHU.showGenerateModal();
    window.submitGenerateForm = (...args) => SHU.submitGenerateForm(...args);
    window.confirmDelete = (...args) => SHU.confirmDelete(...args);

    // Form submission handler for generate SHU confirmation - using event delegation
    $(document).on('submit', '#generate-form', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const tahun = form.find('input[name="tahun"]').val();
        
        if (!tahun) {
            return false;
        }
        
        const confirmMessage = 'Apakah Anda yakin ingin generate SHU untuk tahun ' + tahun + '?';
        
        // Check if Swal is available, if not wait for it
        function showConfirmation() {
            if (typeof window.Swal !== 'undefined' && window.Swal.confirm) {
                window.Swal.confirm(
                    'Konfirmasi Generate SHU',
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
                    title: 'Konfirmasi Generate SHU',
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

    // ============================================
    // Document Ready - Page Router
    // ============================================
    
    $(document).ready(function() {
        const currentUrl = window.location.pathname;
        const isListPage = currentUrl.includes('/list') || currentUrl.endsWith('/shu');
        const isAddPage = currentUrl.includes('/add');
        const isEditPage = currentUrl.includes('/edit');

        // Route to appropriate handler
        if (isListPage) {
            SHU.handleListPage();
        } else if (isAddPage || isEditPage) {
            SHU.handleFormPage();
        }
    });
</script>
