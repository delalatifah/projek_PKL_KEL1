
document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // LOGIN CARD ANIMATION
    // =====================================

    const loginWrapper = document.querySelector('.login-wrapper');

    if (loginWrapper) {
        requestAnimationFrame(() => {
            loginWrapper.classList.add('is-visible');
        });
    }


    // =====================================
    // IMAGE LOADING
    // =====================================

    const visualImage = document.querySelector('.visual-image');

    if (visualImage) {

        const showImage = () => {
            visualImage.classList.add('image-loaded');
        };

        if (visualImage.complete && visualImage.naturalWidth > 0) {
            showImage();
        } else {
            visualImage.addEventListener('load', showImage, { once: true });
        }
    }


    // =====================================
    // PASSWORD TOGGLE
    // =====================================

    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('passwordToggle');

    if (passwordInput && passwordToggle) {

        passwordToggle.addEventListener('click', function () {

            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            const icon = this.querySelector('i');

            if (icon) {
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
            }

            this.setAttribute(
                'aria-label',
                isPassword ? 'Sembunyikan password' : 'Tampilkan password'
            );

        });

    }


    // =====================================
    // INPUT FOCUS EFFECT
    // =====================================

    const inputGroups = document.querySelectorAll('.input-wrapper');

    inputGroups.forEach(group => {

        const input = group.querySelector('input');

        if (!input) return;

        input.addEventListener('focus', () => {
            group.classList.add('input-active');
        });

        input.addEventListener('blur', () => {
            group.classList.remove('input-active');
        });

    });


    // =====================================
    // LOGIN BUTTON EFFECT
    // =====================================

    const loginButton = document.querySelector('.login-btn');

    if (loginButton) {

        loginButton.addEventListener('click', function () {

            this.classList.add('button-clicked');

            setTimeout(() => {
                this.classList.remove('button-clicked');
            }, 200);

        });

    }

});
