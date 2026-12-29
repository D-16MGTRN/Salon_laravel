<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Precy's Beauty Salon — Salon Appointment Portal</title>
    <meta name="description" content="Precy's Beauty Salon — Book appointments, manage your schedule, and discover our beauty services. Thoughtful care, warm hands, and a moment that is entirely yours.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-page">
    <!-- Backdrop for mobile menu -->
    <div class="landing-nav-backdrop" data-landing-close></div>

    <nav class="landing-nav" id="landingNav" role="navigation" aria-label="Main navigation">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between py-3">
                <a href="#" class="landing-brand" aria-label="Precy's Beauty Salon Home">
                    <span class="landing-brand-mark"><i class="bi bi-flower1"></i></span>
                    <span>
                        <span class="landing-brand-name">Precy's</span>
                        <small class="landing-brand-tag d-block">BEAUTY SALON</small>
                    </span>
                </a>

                <div class="landing-nav-links-container">
                    <nav class="landing-nav-links" aria-label="Main navigation links">
                        <a href="#home" class="landing-nav-link active">Home</a>
                        <a href="#services" class="landing-nav-link">Services</a>
                        <a href="#about" class="landing-nav-link">About</a>
                    </nav>

                    @guest
                        <nav class="landing-nav-actions" aria-label="Auth actions">
                            <button type="button" class="landing-cta-nav-outline" data-bs-toggle="modal" data-bs-target="#loginModal">
                                Sign In
                            </button>
                            <button type="button" class="landing-cta-nav" data-bs-toggle="modal" data-bs-target="#registerModal">
                                Get Started
                            </button>
                        </nav>
                    @else
                        <nav class="landing-nav-actions" aria-label="User actions">
                            @if (auth()->user()->role === 'customer')
                                <a href="{{ route('customer.booking') }}" class="landing-cta-nav">Book Appointment</a>
                            @else
                                <a href="{{ route('dashboard') }}" class="landing-cta-nav">Dashboard</a>
                            @endif
                        </nav>
                    @endguest
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="landing-theme-toggle" id="landingThemeToggle" aria-label="Toggle dark mode" title="Toggle dark mode">
                        <i class="bi bi-moon-stars-fill" id="landingThemeIcon"></i>
                    </button>
                    <button type="button" class="landing-mobile-toggle" id="mobileToggle" aria-label="Toggle menu" title="Toggle menu">
                        <i class="bi bi-list"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Navigation Panel (drawer) - body-level sibling, outside the nav with backdrop-filter -->
    <div class="landing-mobile-panel" id="landingMenu" role="navigation" aria-label="Mobile navigation">
        <div class="landing-mobile-panel-header">
            <a href="#" class="landing-brand" aria-label="Precy's Beauty Salon Home">
                <span class="landing-brand-mark"><i class="bi bi-flower1"></i></span>
                <span>
                    <span class="landing-brand-name">Precy's</span>
                    <small class="landing-brand-tag d-block">BEAUTY SALON</small>
                </span>
            </a>
        </div>
        <div class="landing-mobile-panel-links">
            <a href="#home" class="landing-nav-link">Home</a>
            <a href="#services" class="landing-nav-link">Services</a>
            <a href="#about" class="landing-nav-link">About</a>

            @guest
                <button type="button" class="landing-cta-nav-outline" data-bs-toggle="modal" data-bs-target="#loginModal">
                    Sign In
                </button>
                <button type="button" class="landing-cta-nav" data-bs-toggle="modal" data-bs-target="#registerModal">
                    Get Started
                </button>
            @else
                @if (auth()->user()->role === 'customer')
                    <a href="{{ route('customer.booking') }}" class="landing-cta-nav">Book Appointment</a>
                @else
                    <a href="{{ route('dashboard') }}" class="landing-cta-nav">Dashboard</a>
                @endif
            @endguest
        </div>
    </div>

    <!-- Login Modal -->
    <div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content salon-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="loginModalLabel">Sign In</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('auth.partials.login-modal')
                </div>
            </div>
        </div>
    </div>

    <!-- Register Modal -->
    <div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content salon-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="registerModalLabel">Create Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('auth.partials.register-modal')
                </div>
            </div>
        </div>
    </div>

    <header class="landing-hero" id="home" role="banner">
        <div class="landing-hero-wave" aria-hidden="true">
            <svg viewBox="0 0 1440 120" preserveAspectRatio="none">
                <path d="M0,0 C360,80 720,-40 1080,40 C1440,120 1440,120 1440,120 L1440,120 L0,120 Z" fill="currentColor" style="color: var(--canvas);"></path>
            </svg>
        </div>

        <div class="container landing-hero-content">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="landing-hero-badge">
                        <i class="bi bi-award-fill"></i>
                        <span>Precy's Beauty Salon</span>
                    </div>
                    <h1 class="landing-hero-title">
                        Your Beauty, <em>Our Passion</em>
                    </h1>
                    <p class="landing-hero-subtitle">
                        Experience thoughtful beauty treatments tailored just for you. From precision haircuts to rejuvenating facials, our expert stylists and therapists are here to help you look and feel your absolute best.
                    </p>
                    <div class="landing-hero-actions">
                        @guest
                            <button type="button" class="btn btn-salon btn-lg" data-bs-toggle="modal" data-bs-target="#registerModal">
                                Book Your First Appointment <i class="bi bi-arrow-right"></i>
                            </button>
                            <button type="button" class="btn btn-outline-salon btn-lg" data-bs-toggle="modal" data-bs-target="#loginModal">
                                Sign In
                            </button>
                        @else
                            @if (auth()->user()->role === 'customer')
                                <a href="{{ route('customer.booking') }}" class="btn btn-salon btn-lg">
                                    Book Appointment <i class="bi bi-arrow-right"></i>
                                </a>
                                <a href="{{ route('customer.appointments') }}" class="btn btn-outline-salon btn-lg">
                                    My Appointments
                                </a>
                            @else
                                <a href="{{ route('dashboard') }}" class="btn btn-salon btn-lg">
                                    Go to Dashboard <i class="bi bi-arrow-right"></i>
                                </a>
                            @endif
                        @endguest
                    </div>
                    <div class="landing-hero-stats">
                        <div class="landing-hero-stat">
                            <span class="landing-hero-stat-value">{{ $services->count() }}</span>
                            <span class="landing-hero-stat-label">Services Available</span>
                        </div>
                        <div class="landing-hero-stat">
                            <span class="landing-hero-stat-value">9AM–6PM</span>
                            <span class="landing-hero-stat-label">Daily Booking Hours</span>
                        </div>
                        <div class="landing-hero-stat">
                            <span class="landing-hero-stat-value">Expert</span>
                            <span class="landing-hero-stat-label">Stylists & Therapists</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 landing-hero-visual">
                    <div class="landing-hero-frame">
                        <div class="landing-hero-frame-inner">
                            <i class="bi bi-flower1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <section class="landing-section landing-section-alt" id="about" aria-labelledby="about-heading">
        <div class="container">
            <div class="landing-section-header">
                <div class="landing-section-eyebrow">
                    <i class="bi bi-info-circle-fill"></i>
                    <span>About Our Portal</span>
                </div>
                <h2 class="landing-section-title" id="about-heading">
                    A Modern <span>Salon Appointment System</span>
                </h2>
                <p class="landing-section-subtitle">
                    Our web portal streamlines the entire salon experience — from discovering services and booking appointments to managing your schedule and tracking your visit history. Built for customers, stylists, and salon administrators alike.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="landing-feature">
                        <div class="landing-feature-icon"><i class="bi bi-calendar-check-fill"></i></div>
                        <h3 class="landing-feature-title">Easy Online Booking</h3>
                        <p class="landing-feature-desc">Browse services, pick your preferred stylist, and book appointments 24/7. Real-time availability ensures you get the time slot that works for you.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="landing-feature">
                        <div class="landing-feature-icon"><i class="bi bi-people-fill"></i></div>
                        <h3 class="landing-feature-title">Personalized Experience</h3>
                        <p class="landing-feature-desc">Your profile remembers your preferences, past services, and favorite stylists. Get tailored recommendations every visit.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="landing-feature">
                        <div class="landing-feature-icon"><i class="bi bi-bell-fill"></i></div>
                        <h3 class="landing-feature-title">Smart Reminders</h3>
                        <p class="landing-feature-desc">Never miss an appointment with automated email and SMS reminders. Reschedule or cancel with just a few clicks.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="landing-feature">
                        <div class="landing-feature-icon"><i class="bi bi-credit-card-fill"></i></div>
                        <h3 class="landing-feature-title">Secure Payments</h3>
                        <p class="landing-feature-desc">Pay online or in-salon with confidence. Track your purchase history and receive digital receipts instantly.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="landing-feature">
                        <div class="landing-feature-icon"><i class="bi bi-person-badge-fill"></i></div>
                        <h3 class="landing-feature-title">Staff Management</h3>
                        <p class="landing-feature-desc">Stylists manage their schedules, view upcoming appointments, and track their sales — all from a dedicated dashboard.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="landing-feature">
                        <div class="landing-feature-icon"><i class="bi bi-bar-chart-fill"></i></div>
                        <h3 class="landing-feature-title">Business Insights</h3>
                        <p class="landing-feature-desc">Administrators get real-time analytics on bookings, revenue, popular services, and staff performance.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section" id="services" aria-labelledby="services-heading">
        <div class="container">
            <div class="landing-section-header">
                <div class="landing-section-eyebrow">
                    <i class="bi bi-scissors"></i>
                    <span>Our Services</span>
                </div>
                <h2 class="landing-section-title" id="services-heading">
                    Discover <span>Available Treatments</span>
                </h2>
                <p class="landing-section-subtitle">
                    Explore our curated menu of beauty services. Each treatment is performed by our skilled professionals using premium products.
                </p>
            </div>

            <div class="row g-4">
            @forelse ($services as $service)
                @php
                    $iconClass = match(strtolower($service->category)) {
                        'nails' => 'bi-hand-index-thumb',
                        'skin' => 'bi-brightness-high',
                        'makeup' => 'bi-palette',
                        default => 'bi-scissors'
                    };
                    $bookingUrl = auth()->check() && auth()->user()->role === 'customer'
                        ? route('customer.booking', ['service_id' => $service->id])
                        : '#';
                    $isDisabled = !auth()->check() || auth()->user()->role !== 'customer';
                @endphp
                <div class="col-lg-4 col-md-6">
                    <article class="landing-service-card">
                        @if ($service->image_path)
                            <img class="landing-service-photo" src="{{ asset('storage/'.$service->image_path) }}" alt="{{ $service->name }}">
                        @endif
                        <div class="landing-service-top">
                            <span class="landing-service-icon"><i class="bi {{ $iconClass }}"></i></span>
                            <span class="landing-service-category">{{ $service->category }}</span>
                        </div>
                        <h3 class="landing-service-name">{{ $service->name }}</h3>
                        <p class="landing-service-desc">{{ $service->description ?: 'A little time just for you, with care from our salon team.' }}</p>
                        <div class="landing-service-meta">
                            <span class="landing-service-duration"><i class="bi bi-clock"></i> {{ $service->duration_minutes }} min</span>
                            <strong class="landing-service-price">₱{{ number_format($service->price, 2) }}</strong>
                        </div>
                        @if ($isDisabled)
                            <button type="button" class="landing-service-cta" data-bs-toggle="modal" data-bs-target="#loginModal" aria-label="Sign in to book {{ $service->name }}">
                                <i class="bi bi-lock-fill"></i> Sign In to Book
                            </button>
                        @else
                            <a href="{{ $bookingUrl }}"
                               class="landing-service-cta"
                               aria-label="Book {{ $service->name }}">
                                Book This Service <i class="bi bi-arrow-right"></i>
                            </a>
                        @endif
                    </article>
                </div>
            @empty
                <div class="col-12 text-center py-5">
                    <i class="bi bi-scissors" style="font-size: 3rem; color: var(--muted); opacity: 0.5;"></i>
                    <h3 class="mt-3" style="color: var(--ink);">Services Coming Soon</h3>
                    <p class="text-muted mt-2">Please check back soon for our salon service menu.</p>
                </div>
            @endforelse
            </div>
        </div>
    </section>

    <section class="landing-cta-section" aria-labelledby="cta-heading">
        <div class="landing-cta-content">
            <h2 class="landing-cta-title" id="cta-heading">
                Ready for Your <span>Transformation?</span>
            </h2>
            <p class="landing-cta-subtitle">
                Join hundreds of satisfied clients who trust Precy's Beauty Salon for their beauty needs. Book your appointment today and experience the difference.
            </p>
            <div class="landing-cta-actions">
                @guest
                    <button type="button" class="btn btn-salon btn-lg" data-bs-toggle="modal" data-bs-target="#registerModal">
                        Create Account & Book <i class="bi bi-arrow-right"></i>
                    </button>
                    <button type="button" class="btn btn-outline-salon btn-lg" data-bs-toggle="modal" data-bs-target="#loginModal">
                        Sign In
                    </button>
                @else
                    @if (auth()->user()->role === 'customer')
                        <a href="{{ route('customer.booking') }}" class="btn btn-salon btn-lg">
                            Book Now <i class="bi bi-arrow-right"></i>
                        </a>
                        <a href="{{ route('customer.services') }}" class="btn btn-outline-salon btn-lg">
                            Browse Services
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}" class="btn btn-salon btn-lg">
                            Go to Dashboard <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                @endguest
            </div>
        </div>
    </section>

    <footer class="landing-footer" role="contentinfo">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <div class="landing-footer-brand">
                        <span class="landing-brand-mark"><i class="bi bi-flower1"></i></span>
                        <span>
                            <span class="landing-brand-name">Precy's</span>
                            <small class="landing-brand-tag d-block">BEAUTY SALON</small>
                        </span>
                    </div>
                    <p class="landing-footer-copy">
                        Thoughtful care, warm hands, and a moment that is entirely yours. Your beauty journey starts here.
                    </p>
                    <div class="landing-footer-social">
                        <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="#" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4">
                    <h5>Quick Links</h5>
                    <div class="d-flex flex-column gap-2">
                        <a href="#home" class="landing-footer-link">Home</a>
                        <a href="#services" class="landing-footer-link">Services</a>
                        <a href="#about" class="landing-footer-link">About Us</a>
                        @guest
                            <a href="#" class="landing-footer-link" data-bs-toggle="modal" data-bs-target="#loginModal">Sign In</a>
                            <a href="#" class="landing-footer-link" data-bs-toggle="modal" data-bs-target="#registerModal">Register</a>
                        @else
                            <a href="{{ route('dashboard') }}" class="landing-footer-link">Dashboard</a>
                        @endguest
                    </div>
                </div>
                <div class="col-lg-3 col-md-4">
                    <h5>Contact</h5>
                    <div class="d-flex flex-column gap-2 landing-footer-contact">
                        <span><i class="bi bi-geo-alt-fill me-2"></i> 123 Beauty Street, Salon City</span>
                        <span><i class="bi bi-telephone-fill me-2"></i> +63 9XX XXX XXXX</span>
                        <span><i class="bi bi-envelope-fill me-2"></i> hello@precysbeauty.com</span>
                        @foreach ($salonHours as $line)
                            <span><i class="bi bi-clock-fill me-2"></i> {{ $line['days'] }}: {{ $line['hours'] }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-3 col-md-4">
                    <h5>Newsletter</h5>
                    <p class="landing-footer-copy">Subscribe for beauty tips, exclusive offers, and salon updates.</p>
                    <form class="d-flex gap-2" style="max-width: 300px;">
                        <input type="email" class="form-control" placeholder="your@email.com" aria-label="Email address" style="border-radius: var(--radius-sm); border-color: var(--line);">
                        <button type="submit" class="btn btn-salon" style="border-radius: var(--radius-sm); padding: 0 20px;"><i class="bi bi-arrow-right"></i></button>
                    </form>
                </div>
            </div>

            <div class="landing-footer-bottom">
                <p class="landing-footer-copyright mb-0">&copy; {{ date('Y') }} Precy's Beauty Salon. All rights reserved.</p>
                <div class="landing-footer-links" style="gap: 16px;">
                    <a href="#" class="landing-footer-link" style="font-size: 0.8rem;">Privacy Policy</a>
                    <a href="#" class="landing-footer-link" style="font-size: 0.8rem;">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Mobile toggle for landing page (matches dashboard pattern)
        const landingToggle = document.getElementById('mobileToggle');
        const landingPage = document.querySelector('.landing-page');
        const landingBackdrop = document.querySelector('[data-landing-close]');
        const landingMenu = document.getElementById('landingMenu');

        landingToggle?.addEventListener('click', () => {
            const isOpen = landingPage?.classList.toggle('landing-nav-open');
            landingToggle?.setAttribute('aria-expanded', isOpen);
            const landingToggleIcon = landingToggle?.querySelector('i');

            if (landingToggleIcon) {
                landingToggleIcon.className = isOpen ? 'bi bi-x-lg' : 'bi bi-list';
            }
            if (isOpen) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        });

        landingBackdrop?.addEventListener('click', () => {
            landingPage?.classList.remove('landing-nav-open');
            landingToggle?.setAttribute('aria-expanded', 'false');
            const landingToggleIcon = landingToggle?.querySelector('i');

            if (landingToggleIcon) {
                landingToggleIcon.className = 'bi bi-list';
            }

            document.body.style.overflow = '';
        });

        // Close on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && landingPage?.classList.contains('landing-nav-open')) {
                landingPage?.classList.remove('landing-nav-open');
                landingToggle?.setAttribute('aria-expanded', 'false');
                const landingToggleIcon = landingToggle?.querySelector('i');

                if (landingToggleIcon) {
                    landingToggleIcon.className = 'bi bi-list';
                }

                document.body.style.overflow = '';
            }
        });

        // Close on nav link click
        landingMenu?.querySelectorAll('.landing-nav-link').forEach(link => {
            link.addEventListener('click', () => {
                landingPage?.classList.remove('landing-nav-open');
                landingToggle?.setAttribute('aria-expanded', 'false');
                const landingToggleIcon = landingToggle?.querySelector('i');

                if (landingToggleIcon) {
                    landingToggleIcon.className = 'bi bi-list';
                }

                document.body.style.overflow = '';
            });
        });

        // Nav scroll effect
        const nav = document.getElementById('landingNav');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 20) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });

        // Smooth scroll for anchor links
        const landingNavLinks = document.querySelectorAll('.landing-nav-link');
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                const target = document.querySelector(targetId);
                if (target) {
                    e.preventDefault();
                    landingPage?.classList.remove('landing-nav-open'); // Close mobile menu
                    const navHeight = nav.offsetHeight;
                    const targetPosition = target.getBoundingClientRect().top + window.pageYOffset - navHeight;
                    window.scrollTo({ top: targetPosition, behavior: 'smooth' });
                }
            });
        });

        // Active nav link on scroll
        const sections = document.querySelectorAll('section[id]');
        window.addEventListener('scroll', () => {
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop - nav.offsetHeight - 100;
                if (window.pageYOffset >= sectionTop) {
                    current = section.getAttribute('id');
                }
            });
            landingNavLinks.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === '#' + current) {
                    link.classList.add('active');
                }
            });
        });

        // Reopen the auth modal that produced validation errors after a failed POST
        @if ($errors->any())
            document.addEventListener('DOMContentLoaded', () => {
                // A failed registration flashes old('name'); a failed login only keeps email
                const registerFailed = @js(old('name') !== null);
                const target = document.getElementById(registerFailed ? 'registerModal' : 'loginModal');
                if (target) {
                    bootstrap.Modal.getOrCreateInstance(target).show();
                }
            });
        @endif

        // Login/Register modal auto-open on home#login or home#register redirect
        document.addEventListener('DOMContentLoaded', () => {
            const hash = window.location.hash;
            if (hash === '#login') {
                const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                loginModal.show();
            } else if (hash === '#register') {
                const registerModal = new bootstrap.Modal(document.getElementById('registerModal'));
                registerModal.show();
            }
        });
    </script>
</body>
</html>