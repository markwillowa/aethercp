<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themeSlug ?? 'default' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $campaign->name }} — {{ config('aether.name', 'AetherCP') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(!empty($themeCss))
        <link rel="stylesheet" href="{{ $themeCss }}">
    @endif
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @keyframes aetherFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        @keyframes aetherShimmer {
            0% { transform: translateX(-120%) skewX(-20deg); }
            100% { transform: translateX(220%) skewX(-20deg); }
        }
        @keyframes aetherPulseRing {
            0%, 100% { transform: scale(1); opacity: 0.45; }
            50% { transform: scale(1.06); opacity: 0.85; }
        }
        .aether-float { animation: aetherFloat 5s ease-in-out infinite; }
        .aether-pulse-ring { animation: aetherPulseRing 4s ease-in-out infinite; }
        .aether-shimmer-btn { overflow: hidden; }
        .aether-shimmer-btn:not(.fixed) { position: relative; }
        .aether-shimmer-btn::after {
            content: ""; position: absolute; top: 0; left: 0; width: 45%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.45), transparent);
            animation: aetherShimmer 3.2s ease-in-out infinite;
        }
        .aether-reveal { opacity: 0; transform: translateY(22px); transition: opacity 0.65s ease, transform 0.65s ease; }
        .aether-reveal.is-visible { opacity: 1; transform: translateY(0); }
        /* One wheel tick = one section, only where a full-screen section actually fits */
        @media (min-width: 1024px) and (min-height: 700px) {
            html.prereg-snap { scroll-snap-type: y mandatory; scroll-behavior: smooth; }
        }
        /* Phones & tablets: leave room for the sticky Pre-Register bar */
        @media (max-width: 1023.98px) {
            body.has-prereg-bar { padding-bottom: calc(4.5rem + env(safe-area-inset-bottom)); }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: 0.01ms !important; scroll-behavior: auto !important; }
            .aether-reveal { opacity: 1; transform: none; }
        }
        .prereg-section { scroll-snap-align: start; scroll-snap-stop: always; min-height: 100vh; width: 100%; }

        /* Robust Pre-Registration MMORPG Layout & Palette Helpers */
        .prereg-panel {
            background: rgba(7, 17, 32, 0.90) !important;
            border: 1px solid rgba(245, 185, 66, 0.35) !important;
            border-radius: 16px !important;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.65) !important;
        }
        .prereg-subpanel {
            background: rgba(4, 10, 20, 0.88) !important;
            border: 1px solid rgba(245, 185, 66, 0.20) !important;
            border-radius: 12px !important;
        }
        .prereg-circle-node {
            width: 88px !important;
            height: 88px !important;
            min-width: 88px !important;
            min-height: 88px !important;
            max-width: 88px !important;
            max-height: 88px !important;
            border-radius: 50% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0 auto !important;
        }
        .prereg-card {
            background: rgba(7, 17, 32, 0.90) !important;
            border: 1px solid rgba(245, 185, 66, 0.35) !important;
            border-radius: 12px !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5) !important;
            transition: all 0.25s ease !important;
        }
        .prereg-card:hover {
            border-color: rgba(245, 185, 66, 0.8) !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.65) !important;
        }
        .prereg-circle-btn {
            width: 76px !important;
            height: 76px !important;
            min-width: 76px !important;
            min-height: 76px !important;
            border-radius: 9999px !important;
        }
        @media (min-width: 640px) {
            .prereg-circle-btn {
                width: 84px !important;
                height: 84px !important;
                min-width: 84px !important;
                min-height: 84px !important;
            }
        }
    </style>
</head>
<body class="{{ $bodyClass ?? 'min-h-screen bg-[#070a13] text-slate-100 antialiased' }} {{ ($campaign->individual_enabled && $campaign->isAcceptingRegistrations()) ? 'has-prereg-bar' : '' }}"
      x-data="preregLanding({
          initialCount: {{ (int) $eligibleCount }},
          targetMs: {{ $campaign->launch_at ? $campaign->launch_at->timestamp * 1000 : (now()->addDays(14)->timestamp * 1000) }},
          submitUrl: '{{ route('pre-register.store', ['slug' => $campaign->slug]) }}',
          csrf: '{{ csrf_token() }}',
          hasReg: {{ $myRegistration ? 'true' : 'false' }},
          regCode: '{{ $myRegistration?->registration_code ?? '' }}',
          regSeq: {{ (int) ($myRegistration?->sequence_number ?? 0) }},
          regUser: '{{ $myRegistration?->username ?? '' }}',
          refUrl: '{{ $myRegistration ? route('pre-register.campaign', ['slug' => $campaign->slug, 'ref' => $myRegistration->referral_code]) : '' }}'
      })">

    @if(!empty($isPreview))
        <div class="bg-amber-950/95 border-b border-amber-500/40 text-amber-200 px-4 py-2 text-xs flex items-center justify-between relative z-50">
            <span><strong>Admin Preview Mode:</strong> {{ $campaign->name }} ({{ strtoupper($campaign->status) }})</span>
            <a href="{{ route('admin.pre-registration.index', ['campaign_id' => $campaign->id]) }}" class="underline font-bold">Back to Admin</a>
        </div>
    @endif

    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 pt-4 relative z-40">
            <div class="p-3.5 rounded-xl bg-emerald-950/90 border border-emerald-500/40 text-xs text-emerald-200 flex items-center gap-2 shadow-lg">
                <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="max-w-7xl mx-auto px-4 pt-4 relative z-40">
            <div class="p-3.5 rounded-xl bg-red-950/90 border border-red-500/40 text-xs text-red-200 flex items-center gap-2 shadow-lg">
                <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <main>
        @yield('landing_content')
    </main>

    @if($campaign->individual_enabled && $campaign->isAcceptingRegistrations())
        <button type="button" @click="openRegModal = true"
                title="Pre-Register Now"
                aria-label="Pre-Register Now"
                class="hidden lg:flex fixed bottom-6 right-6 z-40 prereg-circle-btn aether-shimmer-btn group bg-gradient-to-tr from-[#D97706] via-[#F59E0B] to-[#FDE047] text-[#3D1A00] font-cinzel font-black border-2 border-[#FEF9C3] shadow-[0_8px_30px_rgba(245,158,11,0.65),0_0_20px_rgba(245,158,11,0.4)] hover:scale-110 active:scale-95 transition-all duration-300 flex-col items-center justify-center p-1.5 cursor-pointer">
            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}" alt="" class="w-7 h-7 sm:w-8 sm:h-8 object-contain aether-float -mt-0.5 drop-shadow">
            <span class="text-[9px] sm:text-[10px] leading-tight font-black uppercase tracking-wider text-center block drop-shadow-sm">Pre-Reg</span>
        </button>

        <!-- Phones & tablets: sticky Pre-Register bar instead of the floating circle -->
        <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-[#060D1A]/95 backdrop-blur-md border-t border-white/10 shadow-[0_-8px_24px_rgba(0,0,0,0.45)] pb-[env(safe-area-inset-bottom)]"
             x-show="!openRegModal && !openGuildModal" x-transition.opacity>
            <div class="max-w-3xl mx-auto px-4 sm:px-6 h-[4.5rem] flex items-center gap-3">
                <div class="min-w-0 flex-1 leading-tight">
                    <span class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Live
                    </span>
                    <span class="text-sm font-black text-white"><span x-text="formatNum(displayCount)">{{ number_format($eligibleCount) }}</span> <span class="font-semibold text-slate-400 text-xs">adventurers joined</span></span>
                </div>
                <button type="button" @click="openRegModal = true"
                        class="aether-shimmer-btn shrink-0 inline-flex items-center gap-2 h-12 pl-2 pr-5 rounded-full bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#D97706] text-[#3D1A00] font-cinzel font-black text-xs uppercase tracking-wider border-2 border-[#FEF9C3] shadow-[0_6px_20px_rgba(245,158,11,0.5)] active:scale-95 transition-transform">
                    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}" alt="" class="w-8 h-8 object-contain">
                    Pre-Register
                </button>
            </div>
        </div>
    @endif

    @include('pre-registration.partials.interactive-modals')

    <footer class="border-t border-current/10 py-8 mt-12 text-center text-xs opacity-75">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <span>&copy; {{ date('Y') }} {{ config('aether.name', 'AetherCP') }}. All rights reserved.</span>
            <a href="{{ route('portal.home') }}" class="font-bold underline hover:opacity-100">Enter Main Website &rarr;</a>
        </div>
    </footer>

    <script>
        function preregLanding(cfg) {
            return {
                eligibleCount: cfg.initialCount,
                displayCount: 0,
                activeSection: 'hero',
                mobileNav: false,
                days: '00', hours: '00', mins: '00', secs: '00',
                openRegModal: false,
                openGuildModal: false,
                submitting: false,
                regError: '',
                regSuccess: '',
                hasReg: cfg.hasReg,
                regCode: cfg.regCode,
                regSeq: cfg.regSeq,
                regUser: cfg.regUser,
                refUrl: cfg.refUrl,
                guildSearch: '',
                guildFilter: 'all',
                form: {
                    username: '', email: '', password: '', password_confirmation: '',
                    full_name: '', country: '', discord_username: '', referral_code: '{{ $refCode ?? '' }}'
                },
                init() {
                    this.tick();
                    setInterval(() => this.tick(), 1000);
                    this.animateCountTo(this.eligibleCount);
                    this.initObservers();
                },
                animateCountTo(target) {
                    const start = this.displayCount;
                    const diff = target - start;
                    const duration = 700;
                    const startTime = performance.now();
                    const step = (now) => {
                        const progress = Math.min(1, (now - startTime) / duration);
                        const eased = 1 - Math.pow(1 - progress, 3);
                        this.displayCount = Math.round(start + diff * eased);
                        if (progress < 1) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                },
                initObservers() {
                    const els = document.querySelectorAll('.aether-reveal');
                    const obs = new IntersectionObserver((entries) => {
                        entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('is-visible'); });
                    }, { threshold: 0.12 });
                    els.forEach(el => obs.observe(el));

                    const sections = ['hero', 'milestone', 'guild-recruitment', 'early-bird', 'faq'];
                    const spy = new IntersectionObserver((entries) => {
                        entries.forEach(e => { if (e.isIntersecting && e.target.id) this.activeSection = e.target.id; });
                    }, { rootMargin: '-35% 0px -50% 0px' });
                    sections.forEach(id => { const el = document.getElementById(id); if (el) spy.observe(el); });

                    // One wheel tick = one full-screen section (same breakpoint as the CSS snap)
                    document.documentElement.classList.add('prereg-snap');
                    const snapQuery = window.matchMedia('(min-width: 1024px) and (min-height: 700px)');
                    let wheelLock = false;
                    window.addEventListener('wheel', (e) => {
                        if (!snapQuery.matches || this.openRegModal || this.openGuildModal || Math.abs(e.deltaY) < 12) return;
                        const sectionEls = sections.map(id => document.getElementById(id)).filter(Boolean);
                        if (!sectionEls.length) return;
                        const currentIdx = sectionEls.findIndex(el => el.id === this.activeSection);
                        const idx = currentIdx >= 0 ? currentIdx : 0;
                        // A section taller than the screen scrolls normally until its edge is reached
                        const rect = sectionEls[idx].getBoundingClientRect();
                        if (e.deltaY > 0 && rect.bottom > window.innerHeight + 2) return;
                        if (e.deltaY < 0 && rect.top < -2) return;
                        const nextIdx = e.deltaY > 0 ? Math.min(sectionEls.length - 1, idx + 1) : Math.max(0, idx - 1);
                        if (nextIdx !== idx) {
                            e.preventDefault();
                            if (wheelLock) return;
                            wheelLock = true;
                            sectionEls[nextIdx].scrollIntoView({ behavior: 'smooth', block: 'start' });
                            setTimeout(() => { wheelLock = false; }, 650);
                        }
                    }, { passive: false });
                },
                tick() {
                    const diff = Math.max(0, cfg.targetMs - Date.now());
                    this.days = String(Math.floor(diff / 86400000)).padStart(2, '0');
                    this.hours = String(Math.floor((diff % 86400000) / 3600000)).padStart(2, '0');
                    this.mins = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                    this.secs = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                },
                formatNum(n) {
                    return Number(n || 0).toLocaleString();
                },
                async submitPreReg() {
                    this.submitting = true;
                    this.regError = '';
                    this.regSuccess = '';
                    try {
                        const res = await fetch(cfg.submitUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': cfg.csrf
                            },
                            body: JSON.stringify(this.form)
                        });
                        const data = await res.json();
                        if (!res.ok || !data.ok) {
                            const firstErr = data.errors ? Object.values(data.errors)[0][0] : null;
                            this.regError = firstErr || data.message || 'Registration failed.';
                            return;
                        }
                        this.eligibleCount = data.eligible_count;
                        this.animateCountTo(data.eligible_count);
                        this.hasReg = true;
                        this.regCode = data.registration.registration_code;
                        this.regSeq = data.registration.sequence_number;
                        this.regUser = data.registration.username;
                        this.refUrl = data.registration.referral_url;
                        this.regSuccess = data.message;
                    } catch (e) {
                        this.regError = 'Network error. Please try again.';
                    } finally {
                        this.submitting = false;
                    }
                }
            };
        }
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined' && lucide.createIcons) lucide.createIcons();
        });
    </script>
</body>
</html>
