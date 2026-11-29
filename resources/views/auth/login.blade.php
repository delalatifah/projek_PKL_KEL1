<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#249c9b">
    <meta name="description" content="Halaman Login SD Negeri 8 Panjalu">

    <title>Login | SD Negeri 8 Panjalu</title>

    <!-- CSS LOGIN -->
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">

    <!-- GOOGLE FONT -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME -->
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body>

    <div class="login-wrapper">

        <!-- =====================================
             LEFT IMAGE SECTION
        ====================================== -->

        <div class="visual-section">

            <!-- FOTO SEKOLAH -->
            <img
                src="{{ asset('images/login-art.jpg') }}"
                alt="SD Negeri 8 Panjalu"
                class="visual-image"
            >

            <!-- OVERLAY -->
            <div class="visual-overlay"></div>

            <!-- SCHOOL INFORMATION -->
            <div class="school-information">

                <div class="school-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>

                <span class="school-label">
                    SELAMAT DATANG DI
                </span>

                <h2>
                    SD Negeri 8
                    <span>Panjalu</span>
                </h2>

                <div class="school-divider">
                    <span></span>
                    <i class="fa-solid fa-star"></i>
                    <span></span>
                </div>

                <p>
                    Membangun Generasi Cerdas,
                    Berkarakter, dan Berprestasi.
                </p>

                <div class="school-location">
                    <i class="fa-solid fa-location-dot"></i>
                    Panjalu, Ciamis
                </div>

            </div>

            <!-- DECORATION -->
            <div class="visual-decoration decoration-one"></div>
            <div class="visual-decoration decoration-two"></div>

        </div>


        <!-- =====================================
             RIGHT LOGIN SECTION
        ====================================== -->

        <div class="login-section">

            <!-- HEADER -->
            <div class="login-header">

                <div class="brand">

                    <div class="brand-icon">
                        <i class="fa-solid fa-school"></i>
                    </div>

                    <div class="brand-text">
                        <h3>SDN 8 Panjalu</h3>
                        <span>School Management System</span>
                    </div>

                </div>

                <div class="header-status">
                    <span class="status-dot"></span>
                    <span>Portal Resmi</span>
                </div>

            </div>


            <!-- LOGIN CONTENT -->
            <div class="login-content">

                <h1>
                    Selamat Datang
                </h1>

                <p class="subtitle">
                    Silakan masuk untuk mengakses
                    sistem informasi sekolah.
                </p>

                <!-- SESSION STATUS -->
                @if (session('status'))
                    <div class="status-message">
                        <i class="fa-solid fa-circle-check"></i>
                        {{ session('status') }}
                    </div>
                @endif

                <!-- LOGIN ERROR -->
                @if ($errors->any())
                    <div class="status-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        Email atau password tidak sesuai.
                    </div>
                @endif

                <!-- LOGIN FORM -->
                <form method="POST" action="{{ route('login') }}">

                    @csrf

                    <!-- EMAIL -->
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fa-regular fa-envelope input-icon"></i>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                placeholder="Masukkan email Anda"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="email"
                            >
                        </div>
                        @error('email')
                            <span class="error-message">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>

                    <!-- PASSWORD -->
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input
                                type="password"
                                name="password"
                                id="password"
                                placeholder="Masukkan password"
                                required
                                autocomplete="current-password"
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                id="passwordToggle"
                                aria-label="Tampilkan password"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <span class="error-message">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>

                    <!-- REMEMBER ME -->
                    <div class="form-options">
                        <label class="remember-label">
                            <input
                                type="checkbox"
                                name="remember"
                                id="remember"
                            >
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <!-- LOGIN BUTTON -->
                    <button type="submit" class="login-btn">
                        <span>Masuk ke Dashboard</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                </form>


                <!-- LOGIN INFORMATION -->
                <div class="login-information">
                    <i class="fa-solid fa-shield-halved"></i>
                    <p>
                        Halaman ini hanya dapat diakses
                        oleh pengguna yang memiliki akun resmi.
                    </p>
                </div>

            </div>


            <!-- FOOTER -->
            <div class="login-footer">
                <span>
                    &copy; {{ date('Y') }} SD Negeri 8 Panjalu.
                </span>
                <span>
                    All Rights Reserved.
                </span>
            </div>

        </div>

    </div>


    <!-- JAVASCRIPT -->
    <script src="{{ asset('js/auth.js') }}"></script>

</body>
</html>