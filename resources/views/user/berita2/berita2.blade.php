<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Detail Berita {{ $profil->nama_sekolah ?? 'SDN 8 Panjalu' }}">

    <title>{{ $detail->judul ?? 'Berita' }} | {{ $profil->nama_sekolah ?? 'SDN 8 Panjalu' }}</title>

    {{-- Gunakan CSS fasilitas2 untuk base layout, dan berita2 untuk isi artikel --}}
    <link rel="stylesheet" href="{{ asset('css/fasilitas2.css') }}">
    <link rel="stylesheet" href="{{ asset('css/berita2.css') }}">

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

    {{-- HEADER SEDERHANA --}}
    <header class="simple-header">
        <div class="container simple-header-content">
            <a href="{{ route('user.beranda') }}#berita" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
            <div class="header-title">
                Detail Berita
            </div>
            <a href="{{ route('user.beranda') }}" class="btn-home" title="Ke Beranda">
                <i class="fa-solid fa-house"></i>
            </a>
        </div>
    </header>

    {{-- KONTEN UTAMA: DETAIL + SIDEBAR (Layout meniru eskul/fasilitas) --}}
    <main class="fasilitas-section">
        <div class="container fasilitas-layout">

            {{-- KOLOM KIRI: DETAIL BERITA --}}
            <div class="fasilitas-main">

                @if($detail)
                    <article class="berita-article">
                        
                        {{-- HEADER ARTIKEL --}}
                        <div class="berita-article-header">
                            <h1>{{ $detail->judul }}</h1>

                            <div class="berita-article-meta">
                                <div class="meta-author">
                                    <div class="meta-avatar">
                                        @if($logoSekolah)
                                            <img src="{{ asset('storage/' . $profil->logo) }}" alt="Logo Sekolah">
                                        @else
                                            <i class="fa-solid fa-graduation-cap"></i>
                                        @endif
                                    </div>
                                    <strong>{{ $namaSekolah }}</strong>
                                </div>

                                <span class="meta-dot">•</span>
                                <span class="meta-category">Berita</span>

                                @if($detail->created_at)
                                    <span class="meta-dot">•</span>
                                    <span class="meta-date">
                                        {{ $detail->created_at->translatedFormat('d F Y') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- GAMBAR UTAMA --}}
                        <div class="berita-article-image">
                            @if($detail->foto)
                                <img src="{{ asset('storage/' . $detail->foto) }}" alt="{{ $detail->judul }}">
                            @else
                                <img src="{{ asset('images/placeholder.jpg') }}" alt="Foto berita">
                            @endif
                        </div>

                        {{-- ISI ARTIKEL --}}
                        <div class="berita-article-body">
                            {!! nl2br(e($detail->isi ?? $detail->konten ?? 'Belum ada isi berita.')) !!}
                        </div>

                        {{-- FOOTER ARTIKEL: LIKE / COMMENT / SHARE --}}
                        <div class="berita-article-footer">
                           
                        </div>

                    </article>
                @else
                    <div class="fasilitas-empty">
                        <i class="fa-solid fa-newspaper"></i>
                        <h3>Berita Tidak Ditemukan</h3>
                        <p>Data berita yang Anda cari tidak tersedia.</p>
                    </div>
                @endif

            </div>

            {{-- KOLOM KANAN: SIDEBAR (Meniru gaya Eskul/Fasilitas) --}}
            <aside class="fasilitas-sidebar">
                
                           {{-- CARD SHARE TO --}}
                <div class="sidebar-card share-card">
                    <div class="sidebar-header" style="border-bottom: none; margin-bottom: 10px; padding-bottom: 0;">
                        <h3 style="font-size: 15px; font-weight: 700;">Share to</h3>
                    </div>
                    
                    <div class="share-icons">
                        {{-- Facebook --}}
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url('/berita?id=' . $detail->id)) }}" target="_blank" title="Facebook">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                        
                        {{-- X / Twitter --}}
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(url('/berita?id=' . $detail->id)) }}&text={{ urlencode($detail->judul) }}" target="_blank" title="Twitter / X">
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>

                        {{-- WhatsApp --}}
                        <a href="https://api.whatsapp.com/send?text={{ urlencode($detail->judul . ' - ' . url('/berita?id=' . $detail->id)) }}" target="_blank" title="WhatsApp">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>

                        {{-- Copy Link --}}
                        <a href="javascript:void(0)" id="copyBtn" title="Copy Link">
                            <i class="fa-solid fa-link"></i>
                        </a>
                    </div>
                </div>

                {{-- CARD BERITA LAINNYA --}}
                <div class="sidebar-card">
                    <div class="sidebar-header">
                        <h3>
                            <i class="fa-solid fa-list-ul"></i>
                            Berita Lainnya
                        </h3>
                        <p>Jelajahi berita lain seputar sekolah kami.</p>
                    </div>

                    <div class="sidebar-list">
                        @forelse($beritaLain as $item)
                            <a href="{{ url('/berita?id=' . $item->id) }}" class="sidebar-item">
                                <div class="sidebar-thumb">
                                    @if($item->foto)
                                        <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->judul }}">
                                    @else
                                        <img src="{{ asset('images/placeholder.jpg') }}" alt="Foto berita">
                                    @endif
                                </div>

                                <div class="sidebar-text">
                                    <h4>{{ $item->judul }}</h4>
                                    <small>
                                        <i class="fa-solid fa-arrow-right"></i> Baca berita
                                    </small>
                                </div>
                            </a>
                        @empty
                            <p class="sidebar-empty">Tidak ada berita lain.</p>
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
    {{-- SCRIPT UNTUK COPY LINK --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const copyBtn = document.getElementById('copyBtn');
            const currentUrl = window.location.href;

            if (copyBtn) {
                copyBtn.addEventListener('click', function () {
                    // Fitur copy ke clipboard
                    navigator.clipboard.writeText(currentUrl).then(() => {
                        // Ubah ikon sementara jadi centang
                        const icon = copyBtn.querySelector('i');
                        icon.classList.remove('fa-link');
                        icon.classList.add('fa-check');
                        copyBtn.style.color = '#249c9b'; // Warna hijau sukses
                        
                        // Balikin ke semula setelah 2 detik
                        setTimeout(() => {
                            icon.classList.remove('fa-check');
                            icon.classList.add('fa-link');
                            copyBtn.style.color = '';
                        }, 2000);
                    }).catch(err => {
                        alert('Gagal menyalin link.');
                    });
                });
            }
        });
    </script>
</body>
</html>