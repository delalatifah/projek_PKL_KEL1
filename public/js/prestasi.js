
document.addEventListener('DOMContentLoaded', function () {

    /* =========================================
       ANIMASI ELEMENT SAAT HALAMAN DIBUKA
    ========================================= */

    const animatedElements = document.querySelectorAll(
        '.prestasi-header, .prestasi-grid, .prestasi-card, .prestasi-form-card, .prestasi-detail-card, .prestasi-alert'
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
       ANIMASI CARD PRESTASI
    ========================================= */

    const cards = document.querySelectorAll('.prestasi-card');

    cards.forEach(function (card) {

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
       ANIMASI FOTO
    ========================================= */

    const images = document.querySelectorAll(
        '.prestasi-card img, .prestasi-foto, .prestasi-detail-image'
    );

    images.forEach(function (image) {

        image.style.transition = 'transform .4s ease';

        image.addEventListener('mouseenter', function () {
            image.style.transform = 'scale(1.04)';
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
                previewContainer?.classList.remove('active');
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
                previewContainer?.classList.remove('active');
                return;
            }

            // Validasi ukuran maksimal 2 MB
            const maxSize = 2 * 1024 * 1024;

            if (file.size > maxSize) {
                alert('Ukuran foto maksimal 2 MB.');
                this.value = '';
                previewContainer?.classList.remove('active');
                return;
            }

            // Tampilkan preview
            const reader = new FileReader();

            reader.onload = function (event) {

                if (previewImage) {
                    previewImage.src = event.target.result;
                }

                if (previewContainer) {
                    previewContainer.classList.add('active');
                    previewContainer.style.animation =
                        'prestasiPreview .4s ease';
                }

            };

            reader.readAsDataURL(file);

        });

    }


    /* =========================================
       KONFIRMASI HAPUS
    ========================================= */

    const deleteForms = document.querySelectorAll('.prestasi-delete-form');

    deleteForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const confirmDelete = confirm(
                'Yakin ingin menghapus prestasi ini?'
            );

            if (!confirmDelete) {
                event.preventDefault();
            }

        });

    });


    /* =========================================
       ALERT OTOMATIS HILANG
    ========================================= */

    const alertBox = document.querySelector('.prestasi-alert');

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
        '.prestasi-btn, .btn-action, .prestasi-add'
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

const prestasiStyle = document.createElement('style');

prestasiStyle.textContent = `
    @keyframes prestasiPreview {
        from {
            opacity: 0;
            transform: translateY(12px) scale(.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
`;

document.head.appendChild(prestasiStyle);
