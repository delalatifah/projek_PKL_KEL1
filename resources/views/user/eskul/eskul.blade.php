<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Detail Ekstrakurikuler {{ $profil->nama_sekolah ?? 'SDN 8 Panjalu' }}">

    <title>{{ $detail->nama ?? 'Ekstrakurikuler' }} | {{ $profil->nama_sekolah ?? 'SDN 8 Panjalu' }}</title>

    <link rel="stylesheet" href="{{ asset('css/fasilitas2.css') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

    @php
        $logoSekolah = !empty($profil?->logo) ? asset('storage/' . $profil->logo) : null;
        $namaSekolah = $profil->nama_sekolah ?? 'SDN 8 Panjalu';
    @endphp

    {{-- HEADER RESPONSIVE SEDERHANA --}}
    <header class="simple-header">
        <div class="container simple-header-content">
            <a href="{{ route('user.beranda') }}#ekstrakurikuler" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
            <div class="header-title">
                Detail Ekstrakurikuler
            </div>
            <a href="{{ route('user.beranda') }}" class="btn-home" title="Ke Beranda">
                <i class="fa-solid fa-house"></i>
            </a>
        </div>
    </header>

    {{-- KONTEN UTAMA: DETAIL + SIDEBAR --}}
    <main class="fasilitas-section">
        <div class="container fasilitas-layout">

            {{-- KOLOM KIRI: DETAIL EKSTRAKURIKULER --}}
            <div class="fasilitas-main">

                @if($detail)
                    <article class="detail-card">
                        <div class="detail-image">
                            @if($detail->foto)
                                <img src="{{ asset('storage/' . $detail->foto) }}" alt="{{ $detail->nama }}">
                            @else
                                <img src="{{ asset('images/placeholder.jpg') }}" alt="Foto ekstrakurikuler">
                            @endif
                        </div>

                        <div class="detail-content">
                            <span class="detail-label">EKSTRAKURIKULER</span>

                            <h1>{{ $detail->nama }}</h1>

                            <div class="detail-meta">
                                <span><i class="fa-solid fa-school"></i> {{ $namaSekolah }}</span>
                                @if($detail->created_at)
                                    <span><i class="fa-regular fa-calendar"></i> {{ $detail->created_at->translatedFormat('d F Y') }}</span>
                                @endif
                            </div>

                            <div class="detail-description">
                                {!! nl2br(e($detail->deskripsi ?? 'Belum ada deskripsi untuk ekstrakurikuler ini.')) !!}
                            </div>
                        </div>
                    </article>
                @else
                    <div class="fasilitas-empty">
                        <i class="fa-solid fa-person-running"></i>
                        <h3>Ekstrakurikuler Tidak Ditemukan</h3>
                        <p>Data ekstrakurikuler yang Anda cari tidak tersedia.</p>
                    </div>
                @endif

            </div>

            {{-- KOLOM KANAN: SIDEBAR EKSTRAKURIKULER LAINNYA --}}
            <aside class="fasilitas-sidebar">
                <div class="sidebar-card">
                    <div class="sidebar-header">
                        <h3>
                            <i class="fa-solid fa-list-ul"></i>
                            Ekstrakurikuler Lainnya
                        </h3>
                        <p>Jelajahi ekstrakurikuler lain di sekolah kami.</p>
                    </div>

                    <div class="sidebar-list">
                        @forelse($eskulLain as $item)
                            <a href="{{ url('/ekstrakurikuler?id=' . $item->id) }}" class="sidebar-item">
                                <div class="sidebar-thumb">
                                    @if($item->foto)
                                        <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->nama }}">
                                    @else
                                        <img src="{{ asset('images/placeholder.jpg') }}" alt="Foto ekstrakurikuler">
                                    @endif
                                </div>

                                <div class="sidebar-text">
                                    <h4>{{ $item->nama }}</h4>
                                    <small>
                                        <i class="fa-solid fa-arrow-right"></i> Lihat detail
                                    </small>
                                </div>
                            </a>
                        @empty
                            <p class="sidebar-empty">Tidak ada ekstrakurikuler lain.</p>
                        @endforelse
                    </div>
                </div>

                             {{-- CARD CTA BAWAH --}}
                <div class="sidebar-cta">
                    <div class="sidebar-cta-icon">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>
                    <h3>Butuh Informasi?</h3>
                    <p>Hubungi kami untuk pertanyaan seputar berita sekolah.</p>
                    <a href="mailto:Lymelll30@gmail.com?subject=Pertanyaan%20Seputar%20Berita%20Sekolah&body=Halo%20Admin,%20saya%20ingin%20bertanya%20mengenai%20berita%20di%20sekolah..." class="sidebar-cta-button">
                        <i class="fa-solid fa-envelope"></i>
                        Hubungi Kami
                    </a>
                </div>
            </aside>

        </div>
    </main>

</body>
</html>