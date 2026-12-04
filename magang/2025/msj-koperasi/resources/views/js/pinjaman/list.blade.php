<script>
    function updatePreview() {
        var bulan = $('#bulan').val();
        var tahun = $('#tahun').val();
        var status = $('#status').val();
        var jenisPengajuan = $('#jenis_pengajuan').val();

        // Update periode
        var periodeText = '-';
        if (bulan !== 'all' && tahun) {
            var monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            periodeText = monthNames[parseInt(bulan)] + ' ' + tahun;
        } else if (bulan !== 'all') {
            var monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            periodeText = monthNames[parseInt(bulan)];
        } else if (tahun) {
            periodeText = 'Tahun ' + tahun;
        } else {
            periodeText = 'Semua Periode';
        }
        $('#preview-periode').text(periodeText);

        // Update status
        if (status && status !== '' && status !== 'all') {
            var statusTexts = {
                '0': 'Pending',
                '1': 'Approved Admin 1',
                '2': 'Approved Admin 2',
                '3': 'Approved Ketua',
                '4': 'Sudah Transfer',
                '5': 'Selesai',
                '-1': 'Ditolak'
            };
            $('#preview-status').text(statusTexts[status] || status);
        } else {
            $('#preview-status').text('Semua Status');
        }

        // Update jenis pengajuan
        if (jenisPengajuan && jenisPengajuan !== '') {
            var jenisTexts = {
                'baru': 'Pengajuan Baru',
                'top_up': 'Top Up'
            };
            $('#preview-jenis').text(jenisTexts[jenisPengajuan]).show();
        } else {
            $('#preview-jenis').text('-').hide();
        }
    }

    // Bind change events to update preview
    $('#bulan, #tahun, #status, #jenis_pengajuan').on('change', updatePreview);

    // Initial preview update
    updatePreview();

    // Apply Filter Button
    $('#applyFilterBtn').on('click', function() {
        var form = $('#filterForm');
        var bulan = form.find('[name="bulan"]').val();
        var tahun = form.find('[name="tahun"]').val();
        var status = form.find('[name="status"]').val();
        var jenisPengajuan = form.find('[name="jenis_pengajuan"]').val();

        var url = new URL(window.location);

        // Clear existing filter parameters
        url.searchParams.delete('bulan');
        url.searchParams.delete('tahun');
        url.searchParams.delete('status');
        url.searchParams.delete('jenis_pengajuan');

        // Set new filter parameters
        if (bulan && bulan !== 'all') url.searchParams.set('bulan', bulan);
        if (tahun) url.searchParams.set('tahun', tahun);
        if (status && status !== 'all') url.searchParams.set('status', status);
        if (jenisPengajuan && jenisPengajuan !== '') url.searchParams.set('jenis_pengajuan', jenisPengajuan);

        // Redirect with new parameters
        window.location.href = url.toString();
    });

    // Reset Filter Button
    $('#resetFilterBtn').on('click', function() {
        var url = new URL(window.location);
        url.searchParams.delete('bulan');
        url.searchParams.delete('tahun');
        url.searchParams.delete('status');
        url.searchParams.delete('jenis_pengajuan');
        window.location.href = url.toString();
    });

    // Enter key support
    $('#filterModal input, #filterModal select').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#applyFilterBtn').click();
        }
    });
</script>
