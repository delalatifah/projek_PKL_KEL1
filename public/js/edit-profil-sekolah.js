
document.addEventListener('DOMContentLoaded', function () {

    /* =========================================
       PREVIEW GAMBAR
    ========================================= */

    function setupImagePreview(inputId, previewId, placeholderId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);

        if (!input || !preview) return;

        input.addEventListener('change', function () {
            const file = this.files[0];

            if (!file) return;

            // Validasi format gambar
            if (!file.type.startsWith('image/')) {
                alert('File yang dipilih harus berupa gambar!');
                this.value = '';
                return;
            }

            // Validasi ukuran maksimal 2 MB
            const maxSize = 2 * 1024 * 1024;

            if (file.size > maxSize) {
                alert('Ukuran gambar maksimal 2 MB!');
                this.value = '';
                return;
            }

            // Membuat URL preview
            const imageUrl = URL.createObjectURL(file);

            // Menghapus tampilan sebelumnya
            const oldImage = preview.querySelector('img');

            if (oldImage) {
                URL.revokeObjectURL(oldImage.src);
            }

            // Menghapus placeholder jika tersedia
            const placeholder = document.getElementById(placeholderId);

            if (placeholder) {
                placeholder.remove();
            }

            // Membuat elemen gambar
            let image = preview.querySelector('img');

            if (!image) {
                image = document.createElement('img');
                preview.appendChild(image);
            }

            image.src = imageUrl;
            image.alt = 'Preview gambar';

            image.onload = function () {
                URL.revokeObjectURL(imageUrl);
            };
        });
    }


    /* =========================================
       PREVIEW LOGO SEKOLAH
    ========================================= */

    setupImagePreview(
        'logo',
        'logoPreview',
        'logoPlaceholder'
    );


    /* =========================================
       PREVIEW FOTO SEKOLAH
    ========================================= */

    setupImagePreview(
        'foto_sekolah',
        'photoPreview',
        'photoPlaceholder'
    );


    /* =========================================
       KONFIRMASI SIMPAN DATA
    ========================================= */

    const form = document.querySelector('.edit-profile-form');

    if (form) {
        form.addEventListener('submit', function () {

            const button = form.querySelector('.btn-save');

            if (button) {
                button.disabled = true;
                button.innerHTML = `
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    Menyimpan...
                `;
            }

        });
    }


    /* =========================================
       ANIMASI FORM
    ========================================= */

    const sections = document.querySelectorAll('.form-section');

    if ('IntersectionObserver' in window) {

        const observer = new IntersectionObserver(function (entries) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {
                    entry.target.classList.add('section-visible');
                    observer.unobserve(entry.target);
                }

            });

        }, {
            threshold: 0.08
        });

        sections.forEach(function (section) {
            observer.observe(section);
        });

    } else {
        sections.forEach(function (section) {
            section.classList.add('section-visible');
        });
    }

});
