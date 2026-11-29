
document.addEventListener('DOMContentLoaded', function () {

    /* =========================================
       ANIMASI ELEMENT SAAT HALAMAN DIBUKA
    ========================================= */

    const animatedElements = document.querySelectorAll(
        '.galeri-header, .galeri-grid, .galeri-card, .galeri-form-card, .galeri-detail-card, .galeri-alert'
    );

    animatedElements.forEach(function (element, index) {
        element.style.opacity = '0';
        element.style.transform = 'translateY(22px)';

        element.style.transition =
            'opacity .6s ease, transform .6s ease';

        setTimeout(function () {
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, 100 + (index * 100));
    });


    /* =========================================
       ANIMASI CARD GALERI
    ========================================= */

    const galeriCards = document.querySelectorAll('.galeri-card');

    galeriCards.forEach(function (card, index) {

        card.style.transition =
            'transform .3s ease, box-shadow .3s ease';

        card.addEventListener('mouseenter', function () {
            card.style.transform = 'translateY(-7px)';
            card.style.boxShadow =
                '0 12px 25px rgba(36, 156, 155, .15)';
        });

        card.addEventListener('mouseleave', function () {
            card.style.transform = 'translateY(0)';
            card.style.boxShadow = '';
        });

    });


    /* =========================================
       ANIMASI FOTO SAAT HOVER
    ========================================= */

    const galeriImages = document.querySelectorAll(
        '.galeri-card img, .galeri-foto'
    );

    galeriImages.forEach(function (image) {

        image.style.transition = 'transform .4s ease';

        image.addEventListener('mouseenter', function () {
            image.style.transform = 'scale(1.05)';
        });

        image.addEventListener('mouseleave', function () {
            image.style.transform = 'scale(1)';
        });

    });


    /* =========================================
       PREVIEW DAN VALIDASI FOTO
    ========================================= */

    const fotoInput = document.getElementById('foto');
    const previewContainer = document.getElementById('preview-container');
    const previewImage = document.getElementById('preview-image');

    if (fotoInput) {

        fotoInput.addEventListener('change', function () {

            const file = this.files[0];

            if (!file) {
                if (previewContainer) {
                    previewContainer.classList.remove('active');
                }
                return;
            }

            // Validasi format gambar
            const allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/jpg',
                'image/webp'
            ];

            if (!allowedTypes.includes(file.type)) {
                alert('Format foto harus JPG, JPEG, PNG, atau WEBP.');
                this.value = '';

                if (previewContainer) {
                    previewContainer.classList.remove('active');
                }

                return;
            }

            // Validasi ukuran maksimal 2 MB
            const maxSize = 2 * 1024 * 1024;

            if (file.size > maxSize) {
                alert('Ukuran foto maksimal 2 MB.');
                this.value = '';

                if (previewContainer) {
                    previewContainer.classList.remove('active');
                }

                return;
            }

            // Tampilkan preview foto
            const reader = new FileReader();

            reader.onload = function (event) {

                if (previewImage) {
                    previewImage.src = event.target.result;
                }

                if (previewContainer) {
                    previewContainer.classList.add('active');

                    previewContainer.style.animation =
                        'galeriPreview .4s ease';

                    previewContainer.style.display = 'block';
                }

            };

            reader.readAsDataURL(file);

        });

    }


    /* =========================================
       KONFIRMASI HAPUS GALERI
    ========================================= */

    const deleteForms = document.querySelectorAll('.galeri-delete-form');

    deleteForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const konfirmasi = confirm(
                'Apakah kamu yakin ingin menghapus foto galeri ini?'
            );

            if (!konfirmasi) {
                event.preventDefault();
            }

        });

    });


    /* =========================================
       ALERT OTOMATIS HILANG
    ========================================= */

    const alertBox = document.querySelector('.galeri-alert');

    if (alertBox) {

        setTimeout(function () {

            alertBox.style.transition =
                'opacity .4s ease, transform .4s ease';

            alertBox.style.opacity = '0';
            alertBox.style.transform = 'translateY(-10px)';

            setTimeout(function () {
                alertBox.remove();
            }, 400);

        }, 4000);

    }


    /* =========================================
       ANIMASI TOMBOL
    ========================================= */

    const buttons = document.querySelectorAll(
        '.galeri-btn, .btn-action, .galeri-btn-tambah'
    );

    buttons.forEach(function (button) {

        button.style.transition =
            'transform .25s ease, box-shadow .25s ease';

        button.addEventListener('mouseenter', function () {
            button.style.transform = 'translateY(-3px)';
            button.style.boxShadow =
                '0 5px 13px rgba(0, 0, 0, .12)';
        });

        button.addEventListener('mouseleave', function () {
            button.style.transform = 'translateY(0)';
            button.style.boxShadow = '';
        });

    });

});


/* =========================================
   ANIMASI PREVIEW FOTO
========================================= */

const galeriStyle = document.createElement('style');

galeriStyle.textContent = `
    @keyframes galeriPreview {
        from {
            opacity: 0;
            transform: scale(.94) translateY(10px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }
`;

document.head.appendChild(galeriStyle);
