
document.addEventListener('DOMContentLoaded', function () {

    // Animasi elemen saat halaman dibuka
    const elements = document.querySelectorAll(
        '.berita-header, .berita-table-card, .berita-form-card, .berita-detail-card, .berita-alert'
    );

    elements.forEach(function (element) {
        element.classList.add('berita-reveal');
    });

    // Tampilkan elemen dengan Intersection Observer
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('berita-show');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.08
    });

    document.querySelectorAll('.berita-reveal').forEach(function (element) {
        observer.observe(element);
    });

    // Animasi baris tabel secara berurutan
    const rows = document.querySelectorAll('.custom-table tbody tr');

    rows.forEach(function (row, index) {
        row.style.animationDelay = (index * 0.06) + 's';
    });

});
