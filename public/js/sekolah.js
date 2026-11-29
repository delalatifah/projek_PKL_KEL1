document.addEventListener('DOMContentLoaded', function () {

    // Cek apakah browser mendukung IntersectionObserver
    if ('IntersectionObserver' in window) {
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    // Tambahkan delay sedikit biar munculnya bergantian (staggered)
                    setTimeout(() => {
                        entry.target.classList.add('active');
                    }, index * 100); // 100ms jeda antar elemen

                    // Hentikan pengamatan setelah elemen muncul
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1 // Muncul saat 10% elemen terlihat di layar
        });

        // Ambil semua elemen dengan class 'reveal'
        const revealElements = document.querySelectorAll('.reveal');
        
        revealElements.forEach((el) => {
            observer.observe(el);
        });

    } else {
        // Fallback jika browser lama (tidak support IntersectionObserver)
        // Langsung tampilkan semua elemen tanpa animasi
        const revealElements = document.querySelectorAll('.reveal');
        revealElements.forEach((el) => {
            el.classList.add('active');
        });
    }

});