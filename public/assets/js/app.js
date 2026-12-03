// TIKETIN - utilitas front-end
(function () {
    // Konfirmasi aksi berbahaya: <form data-confirm="Yakin?">
    document.addEventListener('submit', function (e) {
        const msg = e.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { e.preventDefault(); }
    });

    // Hitung mundur batas pembayaran: <span data-countdown="2026-12-03T10:15:00+07:00">
    document.querySelectorAll('[data-countdown]').forEach(function (el) {
        const end = new Date(el.dataset.countdown).getTime();
        const tick = function () {
            const diff = Math.max(0, end - Date.now());
            const m = Math.floor(diff / 60000), s = Math.floor((diff % 60000) / 1000);
            el.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            if (diff <= 0) { clearInterval(timer); if (el.dataset.reload) { setTimeout(() => location.reload(), 1500); } }
        };
        const timer = setInterval(tick, 1000); tick();
    });

    // DataTables otomatis untuk <table class="datatable">
    if (window.jQuery && jQuery.fn.DataTable) {
        jQuery('table.datatable').each(function () {
            jQuery(this).DataTable({
                pageLength: 10,
                order: [],
                language: {
                    search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data', info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data', zeroRecords: 'Data tidak ditemukan', emptyTable: 'Belum ada data',
                    paginate: { first: '«', last: '»', next: '›', previous: '‹' }
                }
            });
        });
    }
})();
