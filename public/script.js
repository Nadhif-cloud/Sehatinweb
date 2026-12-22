// script.js — Sehatin Landing Page Interactive Logic
document.addEventListener('DOMContentLoaded', () => {
    const crossOriginDevPorts = ['3000', '5173', '5500'];
    const isSeparateFrontend = crossOriginDevPorts.includes(window.location.port);
    const apiBaseUrl = isSeparateFrontend
        ? `http://${window.location.hostname || 'localhost'}:8000`
        : window.location.origin;

    // 1. Floating Navbar Scroll Polish & Active Section Spy
    const navbarHeader = document.getElementById('navbar-header');
    const navLinks = document.querySelectorAll('.nav-link');
    const sections = document.querySelectorAll('main section[id]');

    const onScroll = () => {
        if (navbarHeader) {
            navbarHeader.classList.toggle('navbar-scrolled', window.scrollY > 24);
        }

        const scrollPos = window.scrollY + 140;
        sections.forEach((section) => {
            const top = section.offsetTop;
            const height = section.offsetHeight;
            const id = section.getAttribute('id');
            if (scrollPos >= top && scrollPos < top + height) {
                navLinks.forEach((link) => {
                    link.classList.toggle('active', link.getAttribute('href') === `#${id}`);
                });
            }
        });
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // 2. Mobile Menu Drawer
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');

    mobileMenuBtn?.addEventListener('click', () => {
        mobileMenu?.classList.toggle('hidden');
        mobileMenu?.classList.toggle('active');
    });

    mobileMenu?.querySelectorAll('a').forEach((anchor) => {
        anchor.addEventListener('click', () => {
            mobileMenu.classList.add('hidden');
            mobileMenu.classList.remove('active');
        });
    });

    // 3. Scroll-Reveal Choreography
    const revealEls = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -30px 0px' }
        );
        revealEls.forEach((el) => observer.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    // 4. Synchronize Auth State in Navbar (/auth/status)
    const syncNavbarAuthState = async () => {
        const desktopAuth = document.getElementById('nav-auth-desktop');
        const mobileAuth = document.getElementById('nav-auth-mobile');

        if (isSeparateFrontend) {
            document.querySelectorAll('a[href^="/"]').forEach((anchor) => {
                const path = anchor.getAttribute('href');
                if (path && !path.startsWith('//')) {
                    anchor.href = `${apiBaseUrl}${path}`;
                }
            });
            return;
        }

        try {
            const res = await fetch('/auth/status', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;

            const authData = await res.json();
            if (!authData.authenticated || !authData.user) return;

            const firstName = authData.user.name.split(' ')[0];

            if (desktopAuth) {
                desktopAuth.replaceChildren();

                const userPill = document.createElement('a');
                userPill.href = authData.welcome_url || '/welcome';
                userPill.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-full font-bold text-xs bg-teal-50 text-[#007789] border border-teal-200 hover:bg-teal-100 transition-all';
                userPill.textContent = `Halo, ${firstName}`;

                const dashBtn = document.createElement('a');
                dashBtn.href = authData.welcome_url || '/welcome';
                dashBtn.className = 'btn-gloss-amber inline-flex items-center justify-center px-5 py-2.5 rounded-full font-extrabold text-xs';
                dashBtn.textContent = 'Buka Dashboard';

                desktopAuth.append(userPill, dashBtn);
            }

            if (mobileAuth) {
                mobileAuth.replaceChildren();

                const dashLink = document.createElement('a');
                dashLink.href = authData.welcome_url || '/welcome';
                dashLink.className = 'btn-gloss-amber col-span-2 block w-full font-extrabold py-2.5 rounded-xl text-center text-xs';
                dashLink.textContent = `Buka Dashboard (${firstName})`;

                mobileAuth.append(dashLink);
            }
        } catch (_) {
            // Biarkan tombol default jika mode file statis.
        }
    };

    syncNavbarAuthState();

    // 5. Interactive BMI & Daily Calorie Preview Studio
    const bmiForm = document.getElementById('bmi-form');
    const tinggiInput = document.getElementById('calc-tinggi');
    const beratInput = document.getElementById('calc-berat');
    const usiaInput = document.getElementById('calc-usia');
    const aktivitasSelect = document.getElementById('calc-aktivitas');

    const resBmiValue = document.getElementById('res-bmi-value');
    const resBmiBadge = document.getElementById('res-bmi-badge');
    const resKaloriValue = document.getElementById('res-kalori-value');
    const resBmiNeedle = document.getElementById('res-bmi-needle');
    const resBmiAdvice = document.getElementById('res-bmi-advice');

    const formatNumber = (num) => new Intl.NumberFormat('id-ID').format(Math.round(num));

    const calculatePreview = () => {
        const tinggi = parseFloat(tinggiInput?.value || '0');
        const berat = parseFloat(beratInput?.value || '0');
        const usia = parseFloat(usiaInput?.value || '22');
        const aktivitas = parseFloat(aktivitasSelect?.value || '1.55');

        if (!tinggi || !berat || tinggi < 80 || berat < 20) return;

        const tinggiM = tinggi / 100;
        const bmi = berat / (tinggiM * tinggiM);

        // Mifflin-St Jeor rata-rata
        const bmr = Math.max(900, (10 * berat) + (6.25 * tinggi) - (5 * usia) + 5);
        const tdee = bmr * aktivitas;

        let label = 'Obesitas';
        let badgeClass = 'result-badge badge-obese';
        let advice = 'Fokus pada pola makan kaya serat dan protein serta mulai rutinitas jalan cepat atau latihan rendah benturan setiap hari.';

        if (bmi < 18.5) {
            label = 'Kurang';
            badgeClass = 'result-badge badge-underweight';
            advice = 'Tingkatkan asupan kalori bergizi secara bertahap dengan protein berkualitas, karbohidrat kompleks, dan latihan kekuatan.';
        } else if (bmi < 25) {
            label = 'Ideal';
            badgeClass = 'result-badge badge-ideal';
            advice = 'Berat badan Anda berada pada kategori ideal! Pertahankan rutinitas olahraga 3–5 kali seminggu dan konsumsi nutrisi seimbang.';
        } else if (bmi < 30) {
            label = 'Berlebih';
            badgeClass = 'result-badge badge-overweight';
            advice = 'Atur defisit kalori ringan sekitar 300 kkal/hari dan kombinasikan dengan latihan kardio HIIT 20 menit secara rutin.';
        }

        const needlePos = Math.max(4, Math.min(96, ((bmi - 14) / 22) * 100));

        if (resBmiValue) resBmiValue.textContent = bmi.toFixed(1);
        if (resBmiBadge) {
            resBmiBadge.textContent = label;
            resBmiBadge.className = badgeClass;
        }
        if (resKaloriValue) {
            resKaloriValue.innerHTML = `${formatNumber(tdee)} <span class="text-xs font-sans font-semibold text-slate-500">kkal</span>`;
        }
        if (resBmiNeedle) resBmiNeedle.style.left = `${needlePos}%`;
        if (resBmiAdvice) resBmiAdvice.textContent = advice;
    };

    bmiForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        calculatePreview();
    });

    [tinggiInput, beratInput, usiaInput, aktivitasSelect].forEach((input) => {
        input?.addEventListener('input', calculatePreview);
        input?.addEventListener('change', calculatePreview);
    });

    calculatePreview();
});
