
/* =========================================
   1. PREVIEW FOTO
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    const fotoInput = document.getElementById('foto');
    const previewContainer = document.getElementById('preview-container');
    const previewImage = document.getElementById('preview-image');

    if (fotoInput) {
        fotoInput.addEventListener('change', function (event) {

            const file = event.target.files[0];

            if (!file) {
                if (previewContainer) {
                    previewContainer.style.display = 'none';
                }
                return;
            }

            // Validasi jenis file
            const allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/jpg',
                'image/webp'
            ];

            if (!allowedTypes.includes(file.type)) {
                alert('Format foto harus JPG, JPEG, PNG, atau WEBP.');
                fotoInput.value = '';

                if (previewContainer) {
                    previewContainer.style.display = 'none';
                }

                return;
            }

            // Validasi ukuran maksimal 2 MB
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran foto maksimal 2 MB.');
                fotoInput.value = '';

                if (previewContainer) {
                    previewContainer.style.display = 'none';
                }

                return;
            }

            // Tampilkan preview foto
            const reader = new FileReader();

            reader.onload = function (e) {
                if (previewImage && previewContainer) {
                    previewImage.src = e.target.result;
                    previewContainer.style.display = 'block';
                }
            };

            reader.readAsDataURL(file);
        });
    }


    /* =========================================
       2. KONFIRMASI HAPUS DATA
    ========================================= */

    const deleteForms = document.querySelectorAll('.form-delete-eskul');

    deleteForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const konfirmasi = confirm(
                'Apakah kamu yakin ingin menghapus data ekstrakurikuler ini?'
            );

            if (!konfirmasi) {
                event.preventDefault();
            }

        });

    });


    /* =========================================
       3. KONFIRMASI SIMPAN DATA
    ========================================= */

    const formEskul = document.querySelectorAll('.form-eskul');

    formEskul.forEach(function (form) {

        form.addEventListener('submit', function () {

            const tombol = form.querySelector('.btn-eskul-save');

            if (tombol) {
                tombol.disabled = true;
                tombol.innerHTML = 'Menyimpan...';
                tombol.style.opacity = '0.7';
                tombol.style.cursor = 'not-allowed';
            }

        });

    });


    /* =========================================
       4. EFEK TOMBOL
    ========================================= */

    const buttons = document.querySelectorAll('.btn-action');

    buttons.forEach(function (button) {

        button.addEventListener('mouseenter', function () {
            button.style.transform = 'translateY(-2px)';
        });

        button.addEventListener('mouseleave', function () {
            button.style.transform = 'translateY(0)';
        });

    });

});
