<x-js />

<script>
    $(document).ready(function() {
        // Session messages otomatis ditangani

        // Note: File preview handling is done inline in the form view
        // This ensures proper handling of both images and PDFs

        // Character counter for keterangan textarea
        const keteranganTextarea = $('textarea[name="keterangan"]');
        if (keteranganTextarea.length) {
            const maxLength = keteranganTextarea.attr('maxlength') || 500;
            const minLength = 10;
            
            // Create counter element
            const counterId = 'keterangan_count';
            const counterHtml = `<p class='text-muted text-xs pt-1 mb-0'>
                <span id="${counterId}">0</span> / ${maxLength} karakter (minimal ${minLength} karakter)
            </p>`;
            
            // Insert counter after textarea
            if (!$('#' + counterId).length) {
                keteranganTextarea.after(counterHtml);
            }
            
            // Update counter function
            function updateKeteranganCounter() {
                const currentLength = keteranganTextarea.val().length;
                const counter = $('#' + counterId);
                counter.text(currentLength);
                
                // Change color based on length
                const parent = counter.parent();
                if (currentLength < minLength) {
                    parent.removeClass('text-muted text-success').addClass('text-danger');
                } else {
                    parent.removeClass('text-danger text-muted').addClass('text-success');
                }
            }
            
            // Bind events
            keteranganTextarea.on('input', updateKeteranganCounter);
            updateKeteranganCounter(); // Initial update
        }

        // Form validation (hanya untuk form add/edit, bukan filter form)
        $('form:not(#filterForm)').on('submit', function(e) {
            const nominal = $('input[name="nominal"]').val();
            const keterangan = $('textarea[name="keterangan"]').val();

            if (!nominal || parseFloat(nominal) <= 0) {
                e.preventDefault();
                Swal.warning('Nominal Tidak Valid!', 'Silakan masukkan nominal yang valid.');
                return false;
            }

            if (!keterangan || keterangan.trim() === '') {
                e.preventDefault();
                Swal.warning('Keterangan Diperlukan!', 'Silakan masukkan keterangan transaksi.');
                return false;
            }
            
            if (keterangan.trim().length < 10) {
                e.preventDefault();
                Swal.warning('Keterangan Terlalu Pendek!', 'Keterangan minimal 10 karakter.');
                return false;
            }
        });

        // Filter Modal Functions
        // Reset filter function
        window.resetFilter = function() {
            const typeSelect = document.getElementById('type');
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            
            if (typeSelect) {
                typeSelect.value = 'all';
            }
            
            // Reset to current month (first and last day)
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            
            if (startDateInput) {
                startDateInput.value = firstDay.toISOString().split('T')[0];
            }
            
            if (endDateInput) {
                endDateInput.value = lastDay.toISOString().split('T')[0];
            }
        };

        // Filter form submit handler
        $(document).on('submit', '#filterForm', function(e) {
            const startDate = $('#start_date').val();
            const endDate = $('#end_date').val();
            
            // Validate date range
            if (startDate && endDate && startDate > endDate) {
                e.preventDefault();
                Swal.warning('Tanggal Tidak Valid!', 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
                return false;
            }
            
            // Add loading state to submit button
            const submitBtn = $(this).find('button[type="submit"]');
            const originalText = submitBtn.html();
            submitBtn.html('<i class="fas fa-spinner fa-spin me-1"></i>Memproses...');
            submitBtn.prop('disabled', true);
            
            // Form will submit normally (GET request will redirect to filtered page)
            // Modal will close automatically when page redirects
        });

        // Update filter button text based on active filters
        function updateFilterButtonText() {
            const filterBtn = $('[data-bs-target="#filterModal"]');
            if (!filterBtn.length) return;
            
            const currentType = '{{ request("type", "all") }}';
            const currentStartDate = '{{ request("start_date") }}';
            const currentEndDate = '{{ request("end_date") }}';
            
            const hasActiveFilter = (currentType !== 'all') || currentStartDate || currentEndDate;
            
            if (hasActiveFilter) {
                filterBtn.html('<i class="fas fa-filter"></i> Filter Data <span class="badge bg-warning ms-1">Aktif</span>');
                filterBtn.removeClass('btn-primary').addClass('btn-success');
            } else {
                filterBtn.html('<i class="fas fa-filter"></i> Filter Data');
                filterBtn.removeClass('btn-success').addClass('btn-primary');
            }
        }

        // Update button text on page load
        updateFilterButtonText();
    });

    // Delete confirmation function
    window.confirmDeleteDebitKredit = function(encryptedId, tanggal, type, nominal) {
        const typeText = type === 'debit' ? 'Debit (Pemasukan)' : 'Kredit (Pengeluaran)';
        const nominalFormatted = Format.currency(nominal);

        Swal.confirmDelete(
            'Hapus Transaksi?',
            `<div class="text-start">
                <p><strong>Tanggal:</strong> ${tanggal}</p>
                <p><strong>Tipe:</strong> ${typeText}</p>
                <p><strong>Nominal:</strong> ${nominalFormatted}</p>
                <hr>
                <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> Data yang dihapus tidak dapat dikembalikan!</p>
            </div>`
        ).then((result) => {
            if (result.isConfirmed) {
                Swal.loading('Menghapus Data...', 'Mohon tunggu, sedang memproses penghapusan.');

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = "{{ URL::to('debitkredit') }}" + "/" + encryptedId;

                const csrfToken = document.createElement('input');
                csrfToken.type = 'hidden';
                csrfToken.name = '_token';
                csrfToken.value = '{{ csrf_token() }}';

                const methodField = document.createElement('input');
                methodField.type = 'hidden';
                methodField.name = '_method';
                methodField.value = 'DELETE';

                form.appendChild(csrfToken);
                form.appendChild(methodField);
                document.body.appendChild(form);
                form.submit();
            }
        });
    };
</script>
