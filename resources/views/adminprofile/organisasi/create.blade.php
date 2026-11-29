
@extends('layouts.admin')

@section('title', 'Tambah Pengurus')
@section('breadcrumb', 'Pages / Organisasi / Tambah')
@section('page_title', 'Tambah Pengurus')

@section('content')

<div class="form-heading">
    <div>
    </div>
</div>

<div class="form-card">
    <div class="form-title">
        <div class="form-icon">
            <i class="fa-solid fa-user-plus"></i>
        </div>
        <div>
            <h3>Informasi Pengurus</h3>
            <p>Masukkan data pengurus baru</p>
        </div>
    </div>

    @if($errors->any())
        <div class="error-alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('adminprofile.organisasi.store') }}"
          method="POST" enctype="multipart/form-data">
        @csrf

        <div class="form-group">
            <label>Nama Pengurus <span>*</span></label>
            <input type="text" name="nama" value="{{ old('nama') }}"
                   placeholder="Masukkan nama pengurus" required>
        </div>

        <div class="form-group">
            <label>Jabatan <span>*</span></label>
            <input type="text" name="jabatan" value="{{ old('jabatan') }}"
                   placeholder="Contoh: Ketua OSIS" required>
        </div>

        <div class="form-group">
            <label>Urutan Tampil <span>*</span></label>
            <input type="number" name="urutan" value="{{ old('urutan', 0) }}"
                   placeholder="Masukkan urutan" required>
        </div>

        <div class="form-group">
            <label>Foto Pengurus</label>
            <div class="upload-area">
                <img id="photoPreview" class="photo-preview" alt="Preview foto">

                <div class="upload-placeholder" id="uploadPlaceholder">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <strong>Pilih Foto Pengurus</strong>
                    <small>Format JPG, PNG, atau JPEG</small>
                </div>

                <input type="file" name="foto" id="foto"
                       accept="image/*">
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ route('adminprofile.organisasi.index') }}"
               class="btn-cancel">Batal</a>

            <button type="submit" class="btn-save">
                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Pengurus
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
        transition:.3s;
        background:#fff;
    }

    .form-group input:focus {
        border-color:var(--primary);
        box-shadow:0 0 0 3px rgba(36,156,155,.1);
    }

    .upload-area {
        position:relative;
        min-height:190px;
        border:2px dashed rgba(36,156,155,.4);
        background:var(--primary-light);
        border-radius:13px;
        display:flex;
        align-items:center;
        justify-content:center;
        overflow:hidden;
        cursor:pointer;
        transition:.3s;
    }

    .upload-area:hover {
        border-color:var(--primary);
        background:#d3f0ed;
    }

    .upload-area input {
        position:absolute;
        inset:0;
        width:100%;
        height:100%;
        opacity:0;
        cursor:pointer;
    }

    .upload-placeholder {
        display:flex;
        flex-direction:column;
        align-items:center;
        gap:9px;
        color:var(--primary-dark);
    }

    .upload-placeholder i {
        font-size:35px;
    }

    .upload-placeholder strong {
        font-size:13px;
    }

    .upload-placeholder small {
        font-size:11px;
    }

    .photo-preview {
        display:none;
        width:150px;
        height:150px;
        object-fit:cover;
        border-radius:13px;
        border:3px solid white;
        box-shadow:0 5px 15px rgba(0,0,0,.12);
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

    .btn-cancel:hover {
        background:#dce4e4;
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
        .form-actions a,.form-actions button {text-align:center;}
    }
</style>
@endpush

@push('scripts')
<script>
    const fotoInput = document.getElementById('foto');
    const photoPreview = document.getElementById('photoPreview');
    const uploadPlaceholder = document.getElementById('uploadPlaceholder');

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
            uploadPlaceholder.style.display = 'none';
        };

        reader.readAsDataURL(file);
    });
</script>
@endpush
