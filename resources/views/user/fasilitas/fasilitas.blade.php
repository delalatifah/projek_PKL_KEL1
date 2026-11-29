<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Detail Fasilitas {{ $profil->nama_sekolah ?? 'SDN 8 Panjalu' }}">

    <title>Detail Fasilitas | {{ $profil->nama_sekolah ?? 'SDN 8 Panjalu' }}</title>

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
            <a href="{{ route('user.beranda') }}#fasilitas" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
            <div class="header-title">
                Detail Fasilitas
            </div>
            <a href="{{ route('user.beranda') }}" class="btn-home" title="Ke Beranda">
                <i class="fa-solid fa-house"></i>
            </a>
        </div>
    </header>

    {{-- KONTEN UTAMA: DETAIL + SIDEBAR --}}
    <main class="fasilitas-section">
        <div class="container fasilitas-layout">

            {{-- KOLOM KIRI: DETAIL FASILITAS YANG DIKLIK --}}
            <div class="fasilitas-main">
                
                @if($detailFasilitas)
                    <article class="detail-card">
                        <div class="detail-image">
                            @if($detailFasilitas->foto)
                                <img src="{{ asset('storage/' . $detailFasilitas->foto) }}" alt="{{ $detailFasilitas->nama }}">
                            @else
                                <img src="{{ asset('images/placeholder.jpg') }}" alt="Foto fasilitas">
                            @endif
                        </div>

                        <div class="detail-content">
                            <span class="detail-label">FASILITAS SEKOLAH</span>
                            
                            <h1>{{ $detailFasilitas->nama }}</h1>

                            <div class="detail-meta">
                                <span><i class="fa-solid fa-building"></i> {{ $namaSekolah }}</span>
                                @if($detailFasilitas->created_at)
                                    <span><i class="fa-regular fa-calendar"></i> {{ $detailFasilitas->created_at->translatedFormat('d F Y') }}</span>
                                @endif
                            </div>

                            <div class="detail-description">
                                {!! nl2br(e($detailFasilitas->deskripsi ?? 'Belum ada deskripsi untuk fasilitas ini.')) !!}
                            </div>
                        </div>
                    </article>
                @else
                    <div class="fasilitas-empty">
                        <i class="fa-solid fa-building-circle-exclamation"></i>
                        <h3>Fasilitas Tidak Ditemukan</h3>
                        <p>Data fasilitas yang Anda cari tidak tersedia.</p>
                    </div>
                @endif

            </div>

            {{-- KOLOM KANAN: SIDEBAR FASILITAS LAINNYA --}}
            <aside class="fasilitas-sidebar">
                <div class="sidebar-card">
                    <div class="sidebar-header">
                        <h3>
                            <i class="fa-solid fa-list-ul"></i>
                            Fasilitas Lainnya
                        </h3>
                        <p>Jelajahi fasilitas lain di sekolah kami.</p>
                    </div>

                    <div class="sidebar-list">
                        @forelse($fasilitasLain as $item)
                            {{-- Link mengarah ke halaman ini lagi dengan parameter ID fasilitas yang dipilih --}}
                            <a href="{{ route('user.fasilitas', ['id' => $item->id]) }}" class="sidebar-item">
                                <div class="sidebar-thumb">
                                    @if($item->foto)
                                        <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->nama }}">
                                    @else
                                        <img src="{{ asset('images/placeholder.jpg') }}" alt="Foto fasilitas">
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
                            <p class="sidebar-empty">Tidak ada fasilitas lain.</p>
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