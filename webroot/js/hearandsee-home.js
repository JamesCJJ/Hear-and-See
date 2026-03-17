document.addEventListener('DOMContentLoaded', function () {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (typeof Swiper !== 'undefined') {
        new Swiper('.heroSwiper', {
            loop: true,
            speed: prefersReducedMotion ? 0 : 700,
            effect: 'fade',
            fadeEffect: {
                crossFade: true
            },
            autoplay: prefersReducedMotion
                ? false
                : {
                    delay: 5600,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true
                },
            pagination: {
                el: '.hero-pagination',
                clickable: true
            },
            keyboard: {
                enabled: true
            },
            a11y: {
                enabled: true
            }
        });

        new Swiper('.movieSwiper', {
            speed: prefersReducedMotion ? 0 : 650,
            spaceBetween: 20,
            slidesPerView: 1.12,
            grabCursor: true,
            breakpoints: {
                640: {
                    slidesPerView: 1.35
                },
                768: {
                    slidesPerView: 2.05
                },
                1024: {
                    slidesPerView: 3.05
                },
                1280: {
                    slidesPerView: 4.05
                }
            }
        });
    }

    if (!prefersReducedMotion && typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
        gsap.registerPlugin(ScrollTrigger);

        gsap.utils.toArray('.reveal').forEach(function (element) {
            gsap.to(element, {
                opacity: 1,
                y: 0,
                duration: 0.8,
                ease: 'power3.out',
                scrollTrigger: {
                    trigger: element,
                    start: 'top 88%'
                }
            });
        });

        const movieCards = document.querySelectorAll('.movie-card');
        movieCards.forEach(function (card, index) {
            gsap.fromTo(
                card,
                {
                    opacity: 0,
                    y: 20
                },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.7,
                    ease: 'power2.out',
                    delay: index * 0.03,
                    scrollTrigger: {
                        trigger: card,
                        start: 'top 90%'
                    }
                }
            );
        });
    } else {
        document.querySelectorAll('.reveal').forEach(function (element) {
            element.style.opacity = '1';
            element.style.transform = 'none';
        });
    }

    if (!prefersReducedMotion) {
        const tiltCards = document.querySelectorAll('[data-tilt-card]:not(.hero-panel)');
        tiltCards.forEach(function (card) {
            card.addEventListener('mousemove', function (event) {
                const rect = card.getBoundingClientRect();
                const x = event.clientX - rect.left;
                const y = event.clientY - rect.top;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                const rotateY = ((x - centerX) / centerX) * 4;
                const rotateX = ((centerY - y) / centerY) * 3;

                card.style.transform =
                    'perspective(1000px) rotateX(' +
                    rotateX +
                    'deg) rotateY(' +
                    rotateY +
                    'deg) translateY(-3px)';
            });

            card.addEventListener('mouseleave', function () {
                card.style.transform = '';
            });
        });
    }
});
