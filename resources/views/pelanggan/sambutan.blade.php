@extends('layouts.pelanggan')

@section('body-class', 'customer-welcome-page')
@section('title', '[NAMA RESTORAN] - Meja '.$meja->nomor_meja)

@section('content')
    <section class="customer-welcome-screen">
        <div class="customer-welcome-background-art" aria-hidden="true">
            <svg class="customer-welcome-decoration customer-welcome-decoration--cloche" aria-hidden="true" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 29a14 14 0 0 1 28 0H6Z"></path>
                <path d="M4 33h32M18 14a2 2 0 0 1 4 0"></path>
            </svg>
            <svg class="customer-welcome-decoration customer-welcome-decoration--cloche-upper" aria-hidden="true" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 29a14 14 0 0 1 28 0H6Z"></path>
                <path d="M4 33h32M18 14a2 2 0 0 1 4 0"></path>
            </svg>
            <svg class="customer-welcome-decoration customer-welcome-decoration--herbs" aria-hidden="true" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 35c8-8 14-18 18-30"></path>
                <path d="M13 30c-7 0-11-4-11-10 7 0 11 3 12 8M20 20c-1-6 2-10 7-13 3 5 2 10-2 14M25 14c4 0 8 2 11 6-4 4-8 5-12 3"></path>
            </svg>
            <svg class="customer-welcome-decoration customer-welcome-decoration--herbs-upper" aria-hidden="true" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 35c8-8 14-18 18-30"></path>
                <path d="M13 30c-7 0-11-4-11-10 7 0 11 3 12 8M20 20c-1-6 2-10 7-13 3 5 2 10-2 14M25 14c4 0 8 2 11 6-4 4-8 5-12 3"></path>
            </svg>
        </div>
        <header class="customer-welcome-brand-block">
            <svg class="customer-welcome-brand-decoration customer-welcome-brand-decoration--chef" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M8 22h16v6H8z"></path>
                <path d="M8 22v-6a5 5 0 0 1 9-3 5 5 0 0 1 7 4v5"></path>
                <path d="M12 22v6m8-6v6"></path>
            </svg>
            <svg class="customer-welcome-brand-decoration customer-welcome-brand-decoration--plate" aria-hidden="true" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="20" cy="20" r="10"></circle>
                <circle cx="20" cy="20" r="6"></circle>
                <path d="M4 8v12m4-12v12M4 14h4v18M35 8v24m-3-24v8a3 3 0 0 0 6 0V8"></path>
            </svg>
            <div class="customer-logo" aria-hidden="true">🍽</div>
            <p class="customer-brand">[NAMA RESTORAN]</p>
        </header>
        <div class="customer-welcome-copy">
            <h1 aria-label="Selamat Datang ...">Selamat Datang ...</h1>
            <p>Pilih menu favoritmu dan pesan langsung dari meja kamu.</p>
        </div>
        <div class="customer-welcome-hero" role="group" aria-label="Galeri hidangan" aria-roledescription="carousel" aria-live="off">
            <div class="customer-welcome-slide is-active" aria-hidden="false">
                <img src="{{ asset('images/hero-makanan.png') }}" alt="Nasi dengan daging panggang dan sayuran, disajikan bersama acar dan sambal." width="736" height="736" decoding="async" fetchpriority="high">
            </div>
            <div class="customer-welcome-slide" aria-hidden="true">
                <img src="{{ asset('images/hero-spageti.png') }}" alt="Spageti dengan saus tomat, taburan keju, dan daun basil." width="736" height="736" decoding="async" loading="lazy">
            </div>
            <div class="customer-welcome-slide" aria-hidden="true">
                <img src="{{ asset('images/hero-sayur-panggang.png') }}" alt="Sajian panggang dengan brokoli, paprika, dan sayuran." width="736" height="736" decoding="async" loading="lazy">
            </div>
            <div class="customer-welcome-slide" aria-hidden="true">
                <img src="{{ asset('images/hero-milkshake-cokelat.png') }}" alt="Milkshake cokelat dengan krim dan remahan biskuit." width="736" height="736" decoding="async" loading="lazy">
            </div>
            <div class="customer-welcome-slide" aria-hidden="true">
                <img src="{{ asset('images/hero-minuman-beri.png') }}" alt="Minuman susu rasa beri dengan es batu." width="736" height="736" decoding="async" loading="lazy">
            </div>
            <div class="customer-welcome-slide" aria-hidden="true">
                <img src="{{ asset('images/hero-matcha-boba.png') }}" alt="Minuman matcha dengan es krim dan bola tapioka." width="736" height="736" decoding="async" loading="lazy">
            </div>
            <div class="customer-welcome-slide" aria-hidden="true">
                <img src="{{ asset('images/hero-nasi-telur.png') }}" alt="Nasi dengan ayam, telur, sayuran, dan saus dalam mangkuk." width="736" height="736" decoding="async" loading="lazy">
            </div>
            <div class="customer-welcome-slide" aria-hidden="true">
                <img src="{{ asset('images/hero-pasta-krim.png') }}" alt="Pasta saus krim dengan potongan daging dan taburan keju." width="736" height="736" decoding="async" loading="lazy">
            </div>
        </div>
        <dialog class="customer-order-dialog" id="customer-order-guide-dialog" role="dialog" aria-modal="true" aria-labelledby="customer-order-dialog-title" aria-describedby="customer-order-dialog-description">
            <section class="customer-order-modal-panel">
                <header class="customer-order-dialog-header">
                    <div class="customer-order-dialog-heading">
                        <span class="customer-order-dialog-info" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 11v5m0-8h.01"></path>
                            </svg>
                        </span>
                        <div class="customer-order-dialog-copy">
                            <h2 id="customer-order-dialog-title">Cara Memesan</h2>
                            <p id="customer-order-dialog-description">Ikuti 3 langkah mudah berikut.</p>
                        </div>
                    </div>
                </header>
                <ol class="customer-order-steps">
                    <li class="customer-order-step">
                        <span class="customer-order-step-number" aria-hidden="true">1</span>
                        <span class="customer-order-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 3v7a4 4 0 0 0 8 0V3"></path>
                                <path d="M8 3v18"></path>
                                <path d="M18 3v18"></path>
                                <path d="M16 3v6a2 2 0 0 0 4 0V3"></path>
                            </svg>
                        </span>
                        <span class="customer-order-step-copy">
                            <strong class="customer-order-step-label">Pilih Menu</strong>
                            <span class="customer-order-step-description">Temukan makanan dan minuman favoritmu.</span>
                        </span>
                    </li>
                    <li class="customer-order-step">
                        <span class="customer-order-step-number" aria-hidden="true">2</span>
                        <span class="customer-order-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 10h16l-1.5 10h-13L4 10Z"></path>
                                <path d="m8 10 4-6 4 6M8 14v3M12 14v3M16 14v3"></path>
                            </svg>
                        </span>
                        <span class="customer-order-step-copy">
                            <strong class="customer-order-step-label">Tambah Keranjang</strong>
                            <span class="customer-order-step-description">Pilih jumlah menu yang ingin dipesan.</span>
                        </span>
                    </li>
                    <li class="customer-order-step">
                        <span class="customer-order-step-number" aria-hidden="true">3</span>
                        <span class="customer-order-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m22 2-7 20-4-9-9-4Z"></path>
                                <path d="M22 2 11 13"></path>
                            </svg>
                        </span>
                        <span class="customer-order-step-copy">
                            <strong class="customer-order-step-label">Kirim Pesanan</strong>
                            <span class="customer-order-step-description">Periksa pesananmu, lalu kirim ke dapur.</span>
                        </span>
                    </li>
                </ol>
                <button class="customer-button customer-order-dialog-acknowledge" type="button">Mengerti</button>
            </section>
        </dialog>
        <a class="customer-button customer-welcome-cta" href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">
            <span>Pesan Sekarang</span>
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14"></path>
                <path d="m12 5 7 7-7 7"></path>
            </svg>
        </a>
        <footer class="customer-order-guide-footer">
            <p class="customer-welcome-note">Tidak perlu membuat akun. Langsung pilih menu dan pesan!</p>
            <a class="customer-order-guide-trigger" id="customer-order-guide-trigger" href="#customer-order-guide-dialog" aria-haspopup="dialog" aria-controls="customer-order-guide-dialog" aria-expanded="false">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M9.6 9a2.5 2.5 0 0 1 4.8 1c0 1.7-2.4 2-2.4 3.5M12 17h.01"></path>
                </svg>
                <span>Bagaimana cara memesan?</span>
            </a>
        </footer>
    </section>
@endsection

@section('scripts')
    <script>
        (() => {
            const welcomeHeading = document.querySelector('.customer-welcome-copy h1');
            const welcomeHero = document.querySelector('.customer-welcome-hero');
            const welcomeSlides = Array.from(welcomeHero.querySelectorAll('.customer-welcome-slide'));
            const trigger = document.getElementById('customer-order-guide-trigger');
            const dialog = document.getElementById('customer-order-guide-dialog');
            const acknowledgeButton = dialog.querySelector('.customer-order-dialog-acknowledge');
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let previousBodyOverflow = '';

            if (!prefersReducedMotion) {
                const welcomeText = welcomeHeading.textContent;
                const typingDelay = 200;
                const deletingDelay = 55;
                const completeTextPause = 1400;
                const emptyTextPause = 600;
                let visibleCharacters = 0;
                let isDeleting = false;

                welcomeHeading.textContent = '';
                welcomeHeading.classList.add('is-typing');

                const animateWelcomeHeading = () => {
                    if (isDeleting) {
                        visibleCharacters -= 1;
                    } else {
                        visibleCharacters += 1;
                    }

                    welcomeHeading.textContent = welcomeText.slice(0, visibleCharacters);

                    if (!isDeleting && visibleCharacters === welcomeText.length) {
                        isDeleting = true;
                        window.setTimeout(animateWelcomeHeading, completeTextPause);
                        return;
                    }

                    if (isDeleting && visibleCharacters === 0) {
                        isDeleting = false;
                        window.setTimeout(animateWelcomeHeading, emptyTextPause);
                        return;
                    }

                    window.setTimeout(animateWelcomeHeading, isDeleting ? deletingDelay : typingDelay);
                };

                window.setTimeout(animateWelcomeHeading, 600);

                if (welcomeSlides.length > 1) {
                    let activeSlideIndex = 0;

                    window.setInterval(() => {
                        const outgoingSlide = welcomeSlides[activeSlideIndex];
                        const nextSlideIndex = (activeSlideIndex + 1) % welcomeSlides.length;
                        const incomingSlide = welcomeSlides[nextSlideIndex];

                        outgoingSlide.classList.remove('is-active');
                        outgoingSlide.classList.add('is-exiting');
                        outgoingSlide.setAttribute('aria-hidden', 'true');
                        incomingSlide.classList.add('is-active');
                        incomingSlide.setAttribute('aria-hidden', 'false');
                        activeSlideIndex = nextSlideIndex;

                        window.setTimeout(() => {
                            outgoingSlide.classList.remove('is-exiting');
                        }, 700);
                    }, 5000);
                }
            }

            trigger.addEventListener('click', (event) => {
                event.preventDefault();

                if (dialog.open) {
                    return;
                }

                dialog.showModal();
                previousBodyOverflow = document.body.style.overflow;
                document.body.style.overflow = 'hidden';
                trigger.setAttribute('aria-expanded', 'true');
                acknowledgeButton.focus();
            });

            const closeDialog = () => {
                if (dialog.open) {
                    dialog.close();
                }
            };

            dialog.addEventListener('cancel', (event) => {
                event.preventDefault();
            });

            acknowledgeButton.addEventListener('click', closeDialog);

            dialog.addEventListener('close', () => {
                document.body.style.overflow = previousBodyOverflow;
                trigger.setAttribute('aria-expanded', 'false');
                trigger.focus();
            });
        })();
    </script>
@endsection
