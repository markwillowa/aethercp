<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $rawServerName = \App\Models\SiteSetting::get('server_name', config('aether.server_name', ''));
        if (!empty($rawServerName) && !in_array($rawServerName, ['My Ragnarok Online', 'Ragnarok Online', 'Ragnarok'])) {
            $resolvedServerName = $rawServerName;
        } elseif (preg_match('/^(\S+(?:RO|ro|\s+RO|\s+ro|\s+Online)?)/', $campaign->name, $matches)) {
            $resolvedServerName = $matches[1];
        } else {
            $resolvedServerName = $rawServerName ?: 'FreynixRO';
        }
    @endphp

    <title>{{ $campaign->name }} — {{ $resolvedServerName }}</title>
    <meta name="description" content="{{ $campaign->description ?: 'Official Pre-Registration event. Reserve your name, form your guild, and claim exclusive launch rewards!' }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <!-- Production Vite CSS Bundle -->
    @php
        $manifestPath = public_path('build/manifest.json');
        $viteCss = null;
        if (file_exists($manifestPath)) {
            $manifest = json_decode(file_get_contents($manifestPath), true);
            if (isset($manifest['resources/css/app.css']['file'])) {
                $viteCss = asset('build/' . $manifest['resources/css/app.css']['file']);
            }
        }
    @endphp

    @if($viteCss)
        <link rel="stylesheet" href="{{ $viteCss }}">
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        [x-cloak] { display: none !important; }

        html, body {
            height: 100%;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #EFF6FF;
            color: #1E293B;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .font-cinzel { font-family: 'Cinzel', serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }

        .landverse-card {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(191, 219, 254, 0.75);
            box-shadow: 0 10px 30px rgba(15, 35, 75, 0.06);
            border-radius: 1.25rem;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }
        .landverse-card:hover {
            border-color: #93C5FD;
            box-shadow: 0 18px 40px rgba(37, 99, 235, 0.1);
            transform: translateY(-2px);
        }

        .landverse-btn-pink {
            background: linear-gradient(135deg, #FF4B80 0%, #FF6591 50%, #FF85A7 100%);
            color: #FFFFFF !important;
            box-shadow: 0 6px 20px rgba(255, 75, 128, 0.38);
            border: 2px solid #FFFFFF;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .landverse-btn-pink:hover {
            box-shadow: 0 10px 28px rgba(255, 75, 128, 0.55);
            transform: scale(1.04);
        }

        .landverse-btn-blue {
            background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 50%, #3B82F6 100%);
            color: #FFFFFF !important;
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
            transition: all 0.25s ease;
        }
        .landverse-btn-blue:hover {
            background: linear-gradient(135deg, #1E40AF 0%, #1D4ED8 50%, #2563EB 100%);
            box-shadow: 0 10px 28px rgba(37, 99, 235, 0.45);
            transform: translateY(-1px);
        }

        .landverse-subnav {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(191, 219, 254, 0.85);
            box-shadow: 0 10px 30px rgba(15, 35, 75, 0.1);
        }

        @keyframes landverseFloat {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-5px) rotate(2deg); }
        }
        .landverse-float {
            animation: landverseFloat 3.2s ease-in-out infinite;
        }

        /* ── Full-screen sections ──
           Each section fills the space between the sticky 4rem header and the bottom of the viewport,
           and reserves 5.5rem at the bottom so the floating section nav never covers its content. */
        html { scroll-padding-top: 4rem; }
        .prereg-section  {
            box-sizing: border-box;
            min-height: calc(100vh - 4rem);
            min-height: calc(100svh - 4rem);
            padding-bottom: 5.5rem;
            width: 100%;
            overflow: hidden;
        }
        /* Scroll-snap (one wheel tick = one section) only where a section actually fits on screen */
        @media (min-width: 1024px) and (min-height: 700px) {
            html.prereg-snap { scroll-snap-type: y mandatory; scroll-behavior: smooth; }
            html.prereg-snap .prereg-section { scroll-snap-align: start; scroll-snap-stop: always; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#EFF6FF] text-slate-800 antialiased"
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
        <div class="bg-amber-400 text-slate-950 font-bold px-4 py-2 text-xs flex items-center justify-between sticky top-0 z-50 shadow-sm">
            <span><strong>Admin Preview Mode:</strong> {{ $campaign->name }} ({{ strtoupper($campaign->status) }}) &bull; Theme: Landverse Crystal Light</span>
            <a href="{{ route('admin.pre-registration.index', ['campaign_id' => $campaign->id]) }}" class="underline hover:opacity-80">Back to Admin Panel</a>
        </div>
    @endif

    <!-- Top Navigation Header -->
    <header class="sticky top-0 inset-x-0 z-40 bg-white/90 backdrop-blur-md shadow-[0_2px_16px_rgba(15,35,75,0.05)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <!-- Brand Logo -->
            <a href="{{ route('portal.home') }}" class="flex items-center gap-3 group shrink-0">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-sky-500 flex items-center justify-center text-white shadow-md shadow-blue-500/20 group-hover:scale-105 transition-transform">
                    <i data-lucide="shield" class="w-4 h-4 text-white"></i>
                </div>
                <div class="flex flex-col">
                    <span class="font-black text-sm tracking-wider uppercase text-slate-900 font-cinzel leading-none">{{ $resolvedServerName }}</span>
                    <span class="text-[9px] uppercase tracking-[0.22em] text-blue-600 font-bold leading-none mt-1">Official Pre-Registration</span>
                </div>
            </a>

            <!-- Right Actions -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('portal.home') }}" aria-label="Official Website" title="Official Website" class="inline-flex items-center gap-1.5 px-2.5 sm:px-4 py-2 rounded-full border border-slate-200 bg-white text-slate-700 hover:text-blue-600 hover:border-blue-400 font-bold text-xs transition-colors">
                    <i data-lucide="globe" class="w-3.5 h-3.5 text-blue-500"></i>
                    <span class="hidden sm:inline">Official Website</span>
                </a>

                @auth
                    <a href="{{ route('account.profile') }}" class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 max-w-[9rem] sm:max-w-none rounded-full bg-slate-900 text-white font-bold text-xs hover:bg-blue-600 transition-colors shadow-sm">
                        <i data-lucide="user" class="w-3.5 h-3.5 text-sky-400"></i>
                        <span class="truncate">{{ Auth::user()->username ?? 'Account' }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" aria-label="Login" title="Login" class="inline-flex items-center gap-2 px-2.5 sm:px-5 py-2 rounded-full bg-[#10243E] hover:bg-blue-600 text-white font-bold text-xs transition-colors shadow-sm">
                        <i data-lucide="log-in" class="w-3.5 h-3.5 text-sky-400"></i>
                        <span class="hidden sm:inline">Login</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- ULTRA-WIDE FLOATING LEFT SIDEBAR (Appears cleanly outside 1152px center container on >=1536px screens with zero overlap) -->
    <aside class="hidden 2xl:flex fixed left-6 top-1/2 -translate-y-1/2 z-30 w-44 flex-col landverse-card p-4 space-y-3 shadow-xl">
        <div class="flex items-center justify-between">
            <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[9px] font-bold uppercase tracking-wider">To be Novice</span>
            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-blue-500"></i>
        </div>
        <div class="text-center pt-1">
            <div class="w-11 h-11 mx-auto rounded-full bg-sky-100 flex items-center justify-center mb-1.5">
                <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}" alt="" class="w-8 h-8 object-contain landverse-float">
            </div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Welcome to</span>
            <strong class="text-xs font-cinzel font-black text-slate-800 block truncate">{{ $resolvedServerName }}</strong>
            <div class="text-2xl font-black font-cinzel text-blue-600 mt-1 leading-none" x-text="formatNum(displayCount)">
                {{ number_format($eligibleCount) }}
            </div>
            <span class="text-[9px] text-slate-400 uppercase tracking-wider font-semibold block mt-1">Pre-Registered</span>
        </div>
        <button type="button" @click="openRegModal = true"
                class="w-full py-2 rounded-xl landverse-btn-blue text-white font-bold text-[11px] uppercase tracking-wider shadow-md cursor-pointer">
            Pre-Register
        </button>
    </aside>

    <!-- ULTRA-WIDE FLOATING RIGHT SIDEBAR -->
    <aside class="hidden 2xl:flex fixed right-6 top-1/2 -translate-y-1/2 z-30 w-48 flex-col landverse-card p-4 space-y-3 shadow-xl">
        <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                <i data-lucide="gift" class="w-4 h-4"></i>
            </span>
            <div class="leading-tight">
                <strong class="text-xs font-bold text-slate-900 block">Founder Packs</strong>
                <span class="text-[9px] text-amber-600 font-bold uppercase">Launch Exclusive</span>
            </div>
        </div>
        <p class="text-[11px] text-slate-500 leading-relaxed">
            Reserve early to secure limited headgears, milestone drops, and founder status!
        </p>
        <a href="#early-bird"
           class="w-full py-2 rounded-xl border border-blue-600 text-blue-600 hover:bg-blue-50 font-bold text-[11px] text-center block transition-colors">
            View Perks
        </a>
        <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-slate-400 text-xs">
            <span class="text-[10px] uppercase font-bold text-slate-400">Portal</span>
            <div class="flex items-center gap-1.5 text-slate-600">
                <a href="{{ route('portal.home') }}" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-blue-100 hover:text-blue-600 flex items-center justify-center transition-colors"><i data-lucide="globe" class="w-3.5 h-3.5"></i></a>
                <a href="#faq" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-blue-100 hover:text-blue-600 flex items-center justify-center transition-colors"><i data-lucide="help-circle" class="w-3.5 h-3.5"></i></a>
            </div>
        </div>
    </aside>

    <!-- Main Content Flow -->
    <main>
        @yield('landing_content')
    </main>

    <!-- Interactive Modals -->
    @include('pre-registration.landverse.partials.modals')

    <!-- Landverse Modern Light Footer -->
    <footer class="bg-white py-10 text-slate-500 text-xs shadow-[0_-4px_24px_rgba(15,35,75,0.03)]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col md:flex-row items-center justify-between gap-6 text-center md:text-left">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold shadow-sm">
                    <i data-lucide="shield" class="w-4 h-4"></i>
                </div>
                <div>
                    <span class="font-cinzel font-black text-slate-900 block text-sm">{{ $resolvedServerName }}</span>
                    <span class="text-[11px] text-slate-400">&copy; {{ date('Y') }} {{ $resolvedServerName }}. All rights reserved.</span>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-5 sm:gap-7 font-semibold text-slate-600">
                <a href="#hero" class="hover:text-blue-600 transition-colors">Top</a>
                <a href="#milestones" class="hover:text-blue-600 transition-colors">Milestones</a>
                <a href="#classes" class="hover:text-blue-600 transition-colors">Classes</a>
                <a href="#guilds" class="hover:text-blue-600 transition-colors">Guilds</a>
                <a href="#faq" class="hover:text-blue-600 transition-colors">FAQ</a>
                <a href="{{ route('portal.home') }}" class="text-blue-600 font-bold hover:underline">Official Website &rarr;</a>
            </div>
        </div>
    </footer>

    <!-- Alpine.js Pre-Registration Landing Logic -->
    <script>
        function preregLanding(cfg) {
            return {
                eligibleCount: cfg.initialCount,
                displayCount: 0,
                activeSection: 'hero',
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
                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                },
                animateCountTo(target) {
                    const start = this.displayCount;
                    const diff = target - start;
                    const duration = 800;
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
                    const sections = ['hero', 'milestones', 'news', 'classes', 'guilds', 'early-bird', 'faq'];

                    // Scroll-spy: track which section is in view
                    const spy = new IntersectionObserver((entries) => {
                        entries.forEach(e => { if (e.isIntersecting && e.target.id) this.activeSection = e.target.id; });
                    }, { rootMargin: '-35% 0px -50% 0px' });
                    sections.forEach(id => { const el = document.getElementById(id); if (el) spy.observe(el); });

                    // Activate CSS scroll-snap
                    document.documentElement.classList.add('prereg-snap');

                    // One wheel tick = advance one full-screen section (same breakpoint as the CSS snap)
                    const snapQuery = window.matchMedia('(min-width: 1024px) and (min-height: 700px)');
                    const headerH = 64;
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
                        if (e.deltaY < 0 && rect.top < headerH - 2) return;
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
                        this.refUrl = data.referral_url || '';
                        this.regSuccess = data.message || 'Pre-registration completed successfully!';
                    } catch (err) {
                        this.regError = 'An unexpected network error occurred.';
                    } finally {
                        this.submitting = false;
                        this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
                    }
                }
            };
        }
    </script>
</body>
</html>
