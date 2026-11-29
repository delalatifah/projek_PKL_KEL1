
@extends('layouts.admin')

@section('title', 'Edit Pengurus')
@section('breadcrumb', 'Pages / Organisasi / Edit')
@section('page_title', 'Edit Pengurus')

@section('content')

<div class="form-heading">
    <div>
    </div>
</div>

<div class="form-card">

    <div class="form-title">
        <div class="form-icon">
            <i class="fa-solid fa-user-pen"></i>
        </div>
        <div>
            <h3>Perbarui Informasi Pengurus</h3>
            <p>Ubah data pengurus yang diperlukan.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="error-alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('adminprofile.organisasi.update', $organisasi->id) }}"
          method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label>Nama Pengurus <span>*</span></label>
            <input type="text" name="nama"
                   value="{{ old('nama', $organisasi->nama) }}" required>
        </div>

        <div class="form-group">
            <label>Jabatan <span>*</span></label>
            <input type="text" name="jabatan"
                   value="{{ old('jabatan', $organisasi->jabatan) }}" required>
        </div>

        <div class="form-group">
            <label>Urutan Tampil <span>*</span></label>
            <input type="number" name="urutan"
                   value="{{ old('urutan', $organisasi->urutan) }}" required>
        </div>

        <div class="form-group">
            <label>Foto Saat Ini</label>

            <div class="current-photo">
                @if($organisasi->foto)
                    <img src="{{ asset('storage/' . $organisasi->foto) }}"
                         id="photoPreview" alt="Foto pengurus">
                @else
                    <div class="no-photo" id="noPhoto">
                        <i class="fa-solid fa-user"></i>
                        <span>Belum ada foto</span>
                    </div>

                    <img id="photoPreview" class="photo-preview"
                         alt="Preview foto baru">
                @endif
            </div>
        </div>

        <div class="form-group">
            <label>Ganti Foto (Opsional)</label>
            <div class="upload-area">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <strong>Pilih Foto Baru</strong>
                <small>Biarkan kosong jika tidak ingin mengganti foto.</small>
                <input type="file" name="foto" id="foto" accept="image/*">
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ route('adminprofile.organisasi.index') }}"
               class="btn-cancel">Batal</a>

            <button type="submit" class="btn-save">
                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Perubahan
            </button>
        </div>

    </form>
</div>

@endsection

@push('styles')
<style>
    .form-heading {
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:15px;
        margin-bottom:25px;
        animation:fadeUp .5s ease;
    }

    .form-heading h2 {
        color:var(--dark);
        font-size:20px;
        font-weight:800;
        margin-bottom:5px;
    }

    .form-heading p {
        color:var(--text);
        font-size:13px;
    }

    .btn-back {
        text-decoration:none;
        background:white;
        color:var(--dark);
        border:1px solid #e5eaea;
        border-radius:9px;
        padding:11px 16px;
        font-size:13px;
        font-weight:600;
        transition:.3s;
    }

    .btn-back:hover {
        color:var(--primary);
        transform:translateX(-3px);
    }

    .form-card {
        max-width:850px;
        margin:auto;
        padding:30px;
        background:var(--white);
        border:1px solid rgba(36,156,155,.1);
        border-radius:18px;
        box-shadow:0 12px 35px rgba(25,47,55,.08);
        animation:fadeUp .6s ease;
    }

    .form-title {
        display:flex;
        align-items:center;
        gap:15px;
        padding-bottom:22px;
        margin-bottom:25px;
        border-bottom:1px solid #edf0f0;
    }

    .form-icon {
        width:48px;
        height:48px;
        display:flex;
        align-items:center;
        justify-content:center;
        background:var(--primary-light);
        color:var(--primary);
        border-radius:13px;
        font-size:20px;
    }

    .form-title h3 {
        color:var(--dark);
        font-size:17px;
        margin-bottom:5px;
    }

    .form-title p {
        color:var(--text);
        font-size:12px;
    }

    .form-group {
        margin-bottom:22px;
    }

    .form-group label {
        display:block;
        color:var(--dark);
        font-size:13px;
        font-weight:700;
        margin-bottom:9px;
    }

    .form-group label span {
        color:var(--coral);
    }

    .form-group input:not([type=file]) {
        width:100%;
        padding:13px 15px;
        border:1px solid #dfe7e7;
        border-radius:9px;
        outline:none;
        font-size:13px;
    }

    .form-group input:focus {
        border-color:var(--primary);
        box-shadow:0 0 0 3px rgba(36,156,155,.1);
    }

    .current-photo {
        min-height:150px;
        display:flex;
        align-items:center;
        justify-content:center;
        background:var(--primary-light);
        border-radius:13px;
        padding:15px;
    }

    .current-photo img {
        width:140px;
        height:140px;
        object-fit:cover;
        border-radius:13px;
        border:3px solid white;
        box-shadow:0 5px 15px rgba(0,0,0,.1);
    }

    .no-photo {
        display:flex;
        flex-direction:column;
        align-items:center;
        gap:8px;
        color:var(--primary);
    }

    .no-photo i {
        font-size:35px;
    }

    .no-photo span {
        font-size:12px;
    }

    .upload-area {
        position:relative;
        min-height:145px;
        border:2px dashed rgba(36,156,155,.4);
        background:var(--primary-light);
        border-radius:13px;
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:center;
        gap:9px;
        color:var(--primary-dark);
        cursor:pointer;
        transition:.3s;
    }

    .upload-area:hover {
        border-color:var(--primary);
        background:#d3f0ed;
    }

    .upload-area i {
        font-size:30px;
    }

    .upload-area strong {
        font-size:13px;
    }

    .upload-area small {
        font-size:11px;
    }

    .upload-area input {
        position:absolute;
        inset:0;
        width:100%;
        height:100%;
        opacity:0;
        cursor:pointer;
    }

    .form-actions {
        display:flex;
        justify-content:flex-end;
        gap:10px;
        padding-top:20px;
        border-top:1px solid #edf0f0;
    }

    .btn-cancel,.btn-save {
        padding:12px 20px;
        border:none;
        border-radius:9px;
        font-size:13px;
        font-weight:700;
        text-decoration:none;
        cursor:pointer;
        transition:.3s;
    }

    .btn-cancel {
        background:#edf0f0;
        color:var(--dark);
    }

    .btn-save {
        background:var(--primary);
        color:white;
    }

    .btn-save:hover {
        background:var(--primary-dark);
        transform:translateY(-2px);
    }

    .error-alert {
        background:#fff0ed;
        color:#c94f49;
        padding:13px;
        border-radius:9px;
        font-size:12px;
        margin-bottom:20px;
    }

    @keyframes fadeUp {
        from {opacity:0;transform:translateY(18px);}
        to {opacity:1;transform:translateY(0);}
    }

    @media(max-width:600px) {
        .form-card {padding:20px;}
        .form-heading {align-items:flex-start;}
        .form-actions {flex-direction:column-reverse;}
    }
</style>
@endpush

@push('scripts')
<script>
    const fotoInput = document.getElementById('foto');
    const photoPreview = document.getElementById('photoPreview');
    const noPhoto = document.getElementById('noPhoto');

    fotoInput.addEventListener('change', function () {
        const file = this.files[0];

        if (!file) return;

        if (!file.type.startsWith('image/')) {
            alert('Silakan pilih file gambar.');
            this.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            photoPreview.src = event.target.result;
            photoPreview.style.display = 'block';

            if (noPhoto) {
                noPhoto.style.display = 'none';
            }
        };

        reader.readAsDataURL(file);
    });
</script>
@endpush
