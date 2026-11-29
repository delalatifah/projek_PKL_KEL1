
document.addEventListener('DOMContentLoaded', function () {

    /* =====================================
       1. ANIMASI REVEAL
    ===================================== */

    const revealElements = document.querySelectorAll('.reveal');

    if ('IntersectionObserver' in window) {

        const revealObserver = new IntersectionObserver(
            function (entries, observer) {

                entries.forEach(function (entry) {

                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                        observer.unobserve(entry.target);
                    }

                });

            },
            {
                threshold: 0.12,
                rootMargin: '0px 0px -35px 0px'
            }
        );

        revealElements.forEach(function (element, index) {

            element.style.transitionDelay = `${Math.min(index * 70, 350)}ms`;

            revealObserver.observe(element);

        });

    } else {

        revealElements.forEach(function (element) {
            element.classList.add('active');
        });

    }


    /* =====================================
       2. ALERT BERHASIL
    ===================================== */

    const successAlert = document.querySelector('.success-alert');

    if (successAlert) {

        setTimeout(function () {

            successAlert.classList.add('hide');

            setTimeout(function () {
                successAlert.remove();
            }, 450);

        }, 4000);

    }


    /* =====================================
       3. EFEK HOVER KARTU
    ===================================== */

    const cards = document.querySelectorAll(
        '.info-card, .social-card, .description-card'
    );

    cards.forEach(function (card) {

        card.addEventListener('mouseenter', function () {
            card.classList.add('card-hovered');
        });

        card.addEventListener('mouseleave', function () {
            card.classList.remove('card-hovered');
        });

    });

});
