
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // ANIMASI HALAMAN
    // ==========================================

    document.querySelectorAll('.facility-page, .content-card').forEach(function (element, index) {
        element.style.animationDelay = (index * 0.08) + 's';
    });


    // ==========================================
    // PREVIEW FOTO TAMBAH DAN EDIT
    // ==========================================

    const photoInput = document.querySelector('input[type="file"][name="foto"]');

    if (photoInput) {

        const preview = document.createElement('img');

        preview.className = 'facility-image-preview';
        preview.alt = 'Preview Foto Fasilitas';

        photoInput.insertAdjacentElement('afterend', preview);

        photoInput.addEventListener('change', function () {

            const file = this.files[0];

            if (!file) {
                preview.src = '';
                preview.classList.remove('show');
                return;
            }

            // Periksa format gambar
            if (!file.type.startsWith('image/')) {
                alert('File harus berupa gambar.');

                this.value = '';
                preview.src = '';
                preview.classList.remove('show');
                return;
            }

            // Maksimal 2 MB
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran foto maksimal 2 MB.');

                this.value = '';
                preview.src = '';
                preview.classList.remove('show');
                return;
            }

            // Tampilkan preview
            const reader = new FileReader();

            reader.onload = function (event) {
                preview.src = event.target.result;
                preview.classList.add('show');
            };

            reader.readAsDataURL(file);
        });
    }


    // ==========================================
    // KONFIRMASI HAPUS
    // ==========================================

    document.querySelectorAll('form[data-confirm-delete]').forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const yakin = confirm('Yakin ingin menghapus fasilitas ini?');

            if (!yakin) {
                event.preventDefault();
            }

        });

    });


    // ==========================================
    // LOADING TOMBOL SIMPAN
    // ==========================================

    document.querySelectorAll('.facility-form-card form').forEach(function (form) {

        form.addEventListener('submit', function () {

            const button = form.querySelector('button[type="submit"]');

            if (button) {
                button.disabled = true;
                button.style.opacity = '0.7';
                button.style.cursor = 'not-allowed';
                button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
            }

        });

    });

});
