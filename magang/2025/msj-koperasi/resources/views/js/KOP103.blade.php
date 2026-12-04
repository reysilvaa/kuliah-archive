<x-js />

@push('js')
    <script>
        $(document).ready(function() {
            

            const months = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];

            
            function updateYearPreview() {
                const tahun = $('#tahun').val();
                if (tahun && tahun >= 2020 && tahun <= 2030) {
                    let html = '';
                    months.forEach((month, index) => {
                        const periodeId = String(index + 1).padStart(2, '0') + tahun;
                        html += `
                    <div class="col-md-4 mb-2">
                        <div class="badge bg-light text-dark border">
                            <i class="fas fa-calendar me-1"></i>
                            ${month} ${tahun}
                            <small class="text-muted">(${periodeId})</small>
                        </div>
                    </div>`;
                    });
                    $('#preview-periode').html(html);
                } else {
                    $('#preview-periode').html(
                        '<div class="col-12"><small class="text-muted">Masukkan tahun yang valid (2020-2030)</small></div>'
                    );
                }
            }

            function updatePeriodePreview() {
                const periode = $('#periode_pencairan').val();
                if (periode && periode >= 1 && periode <= 12) {
                    const monthName = Format.monthName(periode);
                    const currentYear = new Date().getFullYear();
                    $('#preview-periode').text(`${monthName} ${currentYear}`);
                } else {
                    $('#preview-periode').text('Pilih bulan periode');
                }
            }

            
            $('#tahun').on('input change', updateYearPreview);
            $('#periode_pencairan').on('input change', updatePeriodePreview);

            
            updateYearPreview();
            updatePeriodePreview();

            
            $('#{{ $dmenu }}-form, form[action="{{ URL::to($url_menu) }}"]').on('submit', function(e) {
                e.preventDefault();

                const form = $(this);
                const tahun = $('#tahun').val();
                const periode = $('#periode_pencairan').val();

                
                if (tahun && (!tahun || tahun < 2020 || tahun > 2030)) {
                    Swal.fire({
                        title: 'Validasi Error',
                        text: 'Tahun harus antara 2020-2030',
                        icon: 'error',
                        confirmButtonColor: '#028284'
                    });
                    return false;
                }

                
                if (periode && (periode < 1 || periode > 12)) {
                    Swal.error('Validasi Error', 'Pilih bulan periode yang valid (1-12)');
                    return false;
                }

                
                let title = 'Konfirmasi';
                let text = '';
                let loadingText = '';

                if (tahun) {
                    title = 'Konfirmasi Generate';
                    text = `Apakah Anda yakin ingin generate periode untuk tahun ${tahun}?`;
                    loadingText = 'Sedang generate periode pencairan';
                } else if (periode) {
                    const monthName = Format.monthName(periode);
                    title = 'Konfirmasi Perubahan';
                    text = `Apakah Anda yakin ingin menyimpan perubahan periode ${monthName}?`;
                    loadingText = 'Sedang menyimpan perubahan';
                } else {
                    title = 'Konfirmasi Perubahan';
                    text = 'Apakah Anda yakin ingin menyimpan perubahan ini?';
                    loadingText = 'Sedang menyimpan perubahan';
                }

                Swal.confirm(title, text, tahun ? 'Ya, Generate' : 'Ya, Simpan').then((result) => {
                    if (result.isConfirmed) {
                        Swal.loading(tahun ? 'Memproses...' : 'Menyimpan...', loadingText);
                        form[0].submit();
                    }
                });
            });
        });

        
        window.periodeUtils = {
            showSuccessMessage: Swal.success,
            showErrorMessage: Swal.error,
            showWarningMessage: Swal.warning
        };

        
        window.confirmToggle = function(event, id, action) {
            event.preventDefault();

            Swal.confirm('Konfirmasi', `Apakah Anda yakin ingin ${action} periode ${id}?`, `Ya, ${action}`).then((
                result) => {
                if (result.isConfirmed) {
                    event.target.closest('form').submit();
                }
            });

            return false;
        };

        
        window.confirmGenerate = function(event) {
            event.preventDefault();

            const periode_pencairan = parseInt($('input[name="periode_pencairan"]').val());

            
            if (!periode_pencairan || periode_pencairan < 2020 || periode_pencairan > 2030) {
                Swal.error('Validasi Error', 'Tahun harus antara 2020-2030');
                return false;
            }

            
            Swal.confirm('Konfirmasi Generate',
                `Apakah Anda yakin ingin generate periode untuk periode_pencairan ${periode_pencairan}?`,
                'Ya, Generate!').then((result) => {
                if (result.isConfirmed) {
                    
                    Swal.loading('Memproses...', 'Sedang generate periode pencairan');

                    
                    event.target.closest('form').submit();
                }
            });
        };
    </script>
@endpush
