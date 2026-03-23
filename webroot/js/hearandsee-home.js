document.addEventListener('DOMContentLoaded', function () {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const body = document.body;
    const header = document.querySelector('[data-smart-header]');
    const progressBar = document.querySelector('.header-progress-bar');
    const navToggle = document.querySelector('.nav-toggle');
    const navShell = document.querySelector('.nav-shell');
    const navScrim = document.querySelector('.nav-scrim');
    const navLinks = Array.from(document.querySelectorAll('[data-nav-link]'));

    function setNavOpen(isOpen) {
        body.classList.toggle('nav-open', isOpen);

        if (navToggle) {
            navToggle.setAttribute('aria-expanded', String(isOpen));
            navToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        }
    }

    if (navToggle) {
        navToggle.addEventListener('click', function () {
            setNavOpen(!body.classList.contains('nav-open'));
        });
    }

    if (navScrim) {
        navScrim.addEventListener('click', function () {
            setNavOpen(false);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setNavOpen(false);
        }
    });

    navLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            setNavOpen(false);
        });
    });

    function updateHeaderState() {
        const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;

        if (header) {
            header.classList.toggle('is-scrolled', scrollTop > 10);
        }

        const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const progress = scrollHeight > 0 ? scrollTop / scrollHeight : 0;

        if (progressBar) {
            progressBar.style.transform = 'scaleX(' + Math.max(0, Math.min(progress, 1)) + ')';
        }
    }

    updateHeaderState();
    window.addEventListener('scroll', updateHeaderState, { passive: true });

    function activateNavLink(id) {
        navLinks.forEach(function (link) {
            const href = link.getAttribute('href');
            const isActive = href === '#' + id;
            link.classList.toggle('is-active', isActive);
            if (isActive) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    const observedSections = navLinks
        .map(function (link) {
            const href = link.getAttribute('href');
            if (!href || !href.startsWith('#')) {
                return null;
            }
            return document.querySelector(href);
        })
        .filter(Boolean);

    if ('IntersectionObserver' in window && observedSections.length > 0) {
        const sectionObserver = new IntersectionObserver(
            function (entries) {
                const visibleEntries = entries
                    .filter(function (entry) {
                        return entry.isIntersecting;
                    })
                    .sort(function (a, b) {
                        return b.intersectionRatio - a.intersectionRatio;
                    });

                if (visibleEntries.length > 0) {
                    activateNavLink(visibleEntries[0].target.id);
                }
            },
            {
                rootMargin: '-30% 0px -52% 0px',
                threshold: [0.15, 0.35, 0.55, 0.75]
            }
        );

        observedSections.forEach(function (section) {
            sectionObserver.observe(section);
        });
    } else if (navLinks.length > 0) {
        activateNavLink(navLinks[0].getAttribute('href').replace('#', ''));
    }

    if (typeof Swiper !== 'undefined') {
        new Swiper('.heroSwiper', {
            loop: true,
            speed: prefersReducedMotion ? 0 : 850,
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
            speed: prefersReducedMotion ? 0 : 720,
            spaceBetween: 20,
            slidesPerView: 1.12,
            grabCursor: true,
            watchSlidesProgress: true,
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
            gsap.fromTo(
                element,
                {
                    opacity: 0,
                    y: 28
                },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.85,
                    ease: 'power3.out',
                    scrollTrigger: {
                        trigger: element,
                        start: 'top 88%'
                    }
                }
            );
        });

        gsap.utils.toArray('.hero-stat').forEach(function (element, index) {
            gsap.fromTo(
                element,
                {
                    opacity: 0,
                    y: 20,
                    scale: 0.98
                },
                {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.75,
                    delay: index * 0.08,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: '.hero-stats',
                        start: 'top 88%'
                    }
                }
            );
        });

        gsap.utils.toArray('.movie-card').forEach(function (card, index) {
            gsap.fromTo(
                card,
                {
                    opacity: 0,
                    y: 24
                },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.72,
                    delay: index * 0.04,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: card,
                        start: 'top 90%'
                    }
                }
            );
        });

        gsap.utils.toArray('.section-head').forEach(function (head) {
            gsap.fromTo(
                head,
                {
                    opacity: 0,
                    y: 24
                },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.7,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: head,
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
                    'deg) translateY(-4px)';
            });

            card.addEventListener('mouseleave', function () {
                card.style.transform = '';
            });
        });

        const heroSection = document.querySelector('.hero-section');
        const heroBlurs = document.querySelectorAll('.hero-blur');
        const heroPanels = document.querySelectorAll('.hero-panel, .hero-stats');

        if (heroSection) {
            heroSection.addEventListener('mousemove', function (event) {
                const rect = heroSection.getBoundingClientRect();
                const x = ((event.clientX - rect.left) / rect.width) - 0.5;
                const y = ((event.clientY - rect.top) / rect.height) - 0.5;

                heroBlurs.forEach(function (blur, index) {
                    const xOffset = x * (18 + index * 8);
                    const yOffset = y * (14 + index * 6);
                    blur.style.transform = 'translate3d(' + xOffset + 'px, ' + yOffset + 'px, 0)';
                });

                heroPanels.forEach(function (panel, index) {
                    const xOffset = x * (8 + index * 2);
                    const yOffset = y * (8 + index * 2);
                    panel.style.transform = 'translate3d(' + xOffset + 'px, ' + yOffset + 'px, 0)';
                });
            });

            heroSection.addEventListener('mouseleave', function () {
                heroBlurs.forEach(function (blur) {
                    blur.style.transform = '';
                });

                heroPanels.forEach(function (panel) {
                    panel.style.transform = '';
                });
            });
        }

        const magneticButtons = document.querySelectorAll('.button');

        magneticButtons.forEach(function (button) {
            button.addEventListener('mousemove', function (event) {
                const rect = button.getBoundingClientRect();
                const moveX = ((event.clientX - rect.left) / rect.width - 0.5) * 8;
                const moveY = ((event.clientY - rect.top) / rect.height - 0.5) * 6;

                button.style.transform = 'translate3d(' + moveX + 'px, ' + moveY + 'px, 0)';
            });

            button.addEventListener('mouseleave', function () {
                button.style.transform = '';
            });
        });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1100) {
            setNavOpen(false);
        }
    });
});
