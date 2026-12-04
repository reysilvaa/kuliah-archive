<x-js />

<script>
    $(document).ready(function() {

        const currentUrl = window.location.pathname;
        const isListPage = currentUrl.includes('/list') || currentUrl.endsWith('periodePencairan');
        const isShowPage = currentUrl.includes('/show');
        const isAddPage = currentUrl.includes('/add');
        const isEditPage = currentUrl.includes('/edit');


        if (isListPage) {
            initializePeriodeListPage();
        } else if (isShowPage) {
            initializePeriodeShowPage();
        } else if (isAddPage || isEditPage) {
            initializePeriodeFormPage();
        }


        function initializePeriodeFormPage() {

            $('#generate-periode-form').on('submit', function(e) {
                const tahun = $('input[name="tahun"]').val();

                if (!tahun || tahun < 2020 || tahun > 2030) {
                    e.preventDefault();
                    Swal.warning('Input Tidak Valid!', 'Silakan masukkan tahun antara 2020-2030.');
                    return false;
                }

                e.preventDefault();
                Swal.confirm('Konfirmasi Generate Periode',
                        `Apakah Anda yakin akan membuat periode untuk tahun ${tahun}?`, 'Ya, Generate!')
                    .then((result) => {
                        if (result.isConfirmed) {
                            this.submit();
                        }
                    });
            });

        }


        function formatCurrency(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(amount);
        }


        window.deleteData = function(event, id, action) {
            event.preventDefault();

            Swal.confirm('Konfirmasi', `Apakah Anda yakin ingin ${action.toLowerCase()} periode ini?`,
                `Ya, ${action}!`, action.toLowerCase().includes('aktif') ? '#28a745' : '#dc3545').then((
                result) => {
                if (result.isConfirmed) {

                    event.target.closest('form').submit();
                }
            });

            return false;
        };

    });
    // isListPage ? 'List' : isShowPage ? 'Show' : isAddPage ? 'Add' : isEditPage ? 'Edit' : 'Unknown');
</script>
