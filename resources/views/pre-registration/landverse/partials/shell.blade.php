<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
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

        // Section links shared by the header, the hero tab bar, the mobile menu and the footer
        // (built by the page, which renders first; rebuilt here only if the page didn't)
        $lvNav = $lvNav ?? \App\Models\PreRegistrationCampaign::landingNav($campaign);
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

    <script>document.documentElement.classList.add('js');</script>

    <style>
        [x-cloak] { display: none !important; }

        :root {
            --lv-header-h: 4.5rem;
            --lv-navy: #10245A;
            --lv-blue: #2563EB;
            --lv-sky: #EAF2FD;
            --lv-line: rgba(191, 219, 254, 0.75);
            --lv-ease: cubic-bezier(0.22, 1, 0.36, 1);
        }

        html { scroll-padding-top: calc(var(--lv-header-h) + 1.25rem); }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--lv-sky);
            color: #1E293B;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }
        .font-cinzel { font-family: 'Cinzel', serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }

        /* ── Layout ── */
        .lv-container { width: 100%; max-width: 77.5rem; margin-inline: auto; padding-inline: 1rem; }
        @media (min-width: 640px)  { .lv-container { padding-inline: 1.5rem; } }

        /* Three-column dashboard: sticky side rails + stacked panels */
        .lv-layout { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); grid-template-areas: "main" "right"; }
        .lv-main  { grid-area: main; min-width: 0; }
        .lv-left  { grid-area: left; display: none; }
        .lv-right { grid-area: right; }
        @media (min-width: 1024px) {
            .lv-layout { grid-template-columns: minmax(0, 1fr) 16rem; grid-template-areas: "main left" "main right"; grid-template-rows: auto 1fr; }
            .lv-left { display: block; }
        }
        @media (min-width: 1280px) {
            .lv-layout { grid-template-columns: 15rem minmax(0, 1fr) 15rem; grid-template-areas: "left main right"; grid-template-rows: auto; gap: 0.875rem; }
            .lv-rail { position: sticky; top: calc(var(--lv-header-h) + 1.25rem); }
        }

        /* ── Surfaces ── */
        .lv-panel, .landverse-card {
            position: relative;
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(16px) saturate(1.2);
            -webkit-backdrop-filter: blur(16px) saturate(1.2);
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 1px 2px rgba(16, 36, 90, 0.05), 0 10px 28px rgba(16, 36, 90, 0.09);
            border-radius: 1rem;
        }
        .lv-inset { background: rgba(241, 247, 255, 0.85); border: 1px solid #DBEAFE; border-radius: 0.875rem; }
        .lv-card-interactive { transition: transform 0.35s var(--lv-ease), box-shadow 0.35s var(--lv-ease), border-color 0.35s var(--lv-ease); }
        .lv-card-interactive:hover { transform: translateY(-3px); border-color: #93C5FD; box-shadow: 0 16px 34px rgba(37, 99, 235, 0.14); }

        /* Navy tag chip that sits on a panel's top edge */
        .lv-tag {
            display: inline-flex; align-items: center; gap: 0.35rem;
            padding: 0.3rem 0.75rem; border-radius: 0.5rem;
            background: linear-gradient(180deg, #1E3A8A, var(--lv-navy)); color: #fff;
            font-size: 0.6875rem; font-weight: 800; letter-spacing: 0.04em;
            box-shadow: 0 4px 12px rgba(16, 36, 90, 0.25);
        }
        .lv-eyebrow {
            display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.3rem 0.85rem; border-radius: 9999px;
            background: rgba(255, 255, 255, 0.9); border: 1px solid #BFDBFE; color: #1D4ED8;
            font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;
        }

        /* ── Buttons ── */
        .landverse-btn-blue, .landverse-btn-pink, .lv-btn-ghost {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; cursor: pointer;
            transition: transform 0.2s var(--lv-ease), box-shadow 0.2s var(--lv-ease), background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }
        .landverse-btn-blue {
            background: linear-gradient(180deg, #2F5BEA 0%, #1E40AF 100%); color: #fff !important;
            box-shadow: 0 6px 18px rgba(30, 64, 175, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.22);
        }
        .landverse-btn-blue:hover { transform: translateY(-2px); box-shadow: 0 12px 26px rgba(30, 64, 175, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.22); }
        .landverse-btn-pink {
            background: linear-gradient(180deg, #FFA3C0 0%, #FF6B98 55%, #F2467C 100%); color: #fff !important;
            box-shadow: 0 8px 22px rgba(242, 70, 124, 0.32), inset 0 1px 0 rgba(255, 255, 255, 0.45);
            text-shadow: 0 1px 2px rgba(160, 20, 70, 0.35);
        }
        .landverse-btn-pink:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(242, 70, 124, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.45); }
        .lv-btn-ghost { background: #fff; border: 1px solid #BFDBFE; color: #0F172A; box-shadow: 0 4px 12px rgba(16, 36, 90, 0.06); }
        .lv-btn-ghost:hover { border-color: #3B82F6; color: #1D4ED8; transform: translateY(-2px); }
        .landverse-btn-blue:active, .landverse-btn-pink:active, .lv-btn-ghost:active { transform: translateY(0) scale(0.98); }
        .landverse-btn-blue:disabled, .landverse-btn-pink:disabled { transform: none; cursor: not-allowed; opacity: 0.6; }

        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
            outline: 2px solid #2563EB; outline-offset: 3px;
        }

        /* ── Header ── */
        .lv-header { transition: box-shadow 0.3s ease, background-color 0.3s ease; }
        .lv-header.is-scrolled { background: rgba(255, 255, 255, 0.94); box-shadow: 0 10px 30px rgba(16, 36, 90, 0.12); }
        .lv-navlink { position: relative; padding: 0.5rem 0.1rem; font-size: 0.8125rem; font-weight: 700; color: #475569; transition: color 0.2s ease; white-space: nowrap; }
        .lv-navlink::after {
            content: ''; position: absolute; left: 0; right: 0; bottom: 0.1rem; height: 2px; border-radius: 2px;
            background: linear-gradient(90deg, #2563EB, #38BDF8); transform: scaleX(0); transition: transform 0.3s var(--lv-ease);
        }
        .lv-navlink:hover, .lv-navlink.is-active { color: #1D4ED8; }
        .lv-navlink.is-active::after { transform: scaleX(1); }

        /* Hero tab bar */
        .lv-tab { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.2rem; padding: 0.6rem 0.25rem; border-radius: 0.75rem; color: #334155; font-size: 0.8125rem; font-weight: 700; transition: color 0.2s ease, background-color 0.2s ease; white-space: nowrap; }
        .lv-tab:hover, .lv-tab.is-active { color: #1D4ED8; background: rgba(219, 234, 254, 0.6); }
        .lv-scroll-x { scrollbar-width: none; }
        .lv-scroll-x::-webkit-scrollbar { display: none; }

        /* ── Motion ── */
        @keyframes landverseFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
        .landverse-float { animation: landverseFloat 3.6s ease-in-out infinite; }
        @keyframes lvPulse { 0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.45); } 100% { box-shadow: 0 0 0 7px rgba(16, 185, 129, 0); } }
        .lv-live-dot { animation: lvPulse 1.6s ease-out infinite; }
        @keyframes lvShine { from { transform: translateX(-120%) skewX(-20deg); } to { transform: translateX(260%) skewX(-20deg); } }
        .lv-shine { position: relative; overflow: hidden; }
        .lv-shine::after { content: ''; position: absolute; inset: 0; width: 40%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.45), transparent); transform: translateX(-120%) skewX(-20deg); animation: lvShine 3.2s ease-in-out 1.5s infinite; pointer-events: none; }
        .lv-progress-fill { transition: width 1.2s var(--lv-ease); }
        .lv-hero-art { transform: scale(1.04); transition: transform 1.6s var(--lv-ease); }
        .lv-hero-art.is-loaded { transform: scale(1); }

        /* Fade-up reveal (only when JS runs, so nothing stays hidden without it) */
        html.js .reveal { opacity: 0; transform: translateY(16px); transition: opacity 0.7s var(--lv-ease), transform 0.7s var(--lv-ease); transition-delay: var(--reveal-delay, 0ms); }
        html.js .reveal.is-visible { opacity: 1; transform: none; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: 0.01ms !important; scroll-behavior: auto !important; }
            html.js .reveal { opacity: 1; transform: none; }
        }
    </style>
</head>
<body class="min-h-screen text-slate-800 antialiased pb-[calc(4.5rem+env(safe-area-inset-bottom))] lg:pb-0"
      x-data="preregLanding({
          initialCount: {{ (int) $eligibleCount }},
          targetMs: {{ $campaign->launch_at ? $campaign->launch_at->timestamp * 1000 : (now()->addDays(14)->timestamp * 1000) }},
          submitUrl: '{{ route('pre-register.store', ['slug' => $campaign->slug]) }}',
          csrf: '{{ csrf_token() }}',
          hasReg: {{ $myRegistration ? 'true' : 'false' }},
          regCode: '{{ $myRegistration?->registration_code ?? '' }}',
          regSeq: {{ (int) ($myRegistration?->sequence_number ?? 0) }},
          regUser: '{{ $myRegistration?->username ?? '' }}',
          refUrl: '{{ $myRegistration ? route('pre-register.campaign', ['slug' => $campaign->slug, 'ref' => $myRegistration->referral_code]) : '' }}',
          sections: @js(array_column($lvNav, 'id'))
      })"
      :class="(openRegModal || openGuildModal) ? 'overflow-hidden' : ''">

    @if(!empty($isPreview))
        <div class="relative z-50 bg-amber-400 text-slate-950 font-bold px-4 py-2 text-xs flex flex-wrap items-center justify-between gap-2">
            <span><strong>Admin Preview Mode:</strong> {{ $campaign->name }} ({{ strtoupper($campaign->status) }}) &bull; Theme: Landverse Crystal Light</span>
            <a href="{{ route('admin.pre-registration.index', ['campaign_id' => $campaign->id]) }}" class="underline hover:opacity-80">Back to Admin Panel</a>
        </div>
    @endif

    <!-- Floating header -->
    <div class="sticky top-0 z-40 pt-3 sm:pt-4 -mb-[calc(var(--lv-header-h)+1rem)] pointer-events-none">
        <div class="lv-container">
            <header class="lv-header pointer-events-auto relative h-[var(--lv-header-h)] rounded-2xl bg-white/80 backdrop-blur-xl border border-white/90 shadow-[0_6px_20px_rgba(16,36,90,0.08)] px-3 sm:px-5 flex items-center justify-between gap-3"
                    :class="scrolled && 'is-scrolled'">
                <!-- Brand -->
                <a href="#top" class="flex items-center gap-2.5 group shrink-0 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-sky-500 flex items-center justify-center text-white shadow-md shadow-blue-500/25 transition-transform duration-300 group-hover:scale-105 shrink-0">
                        <i data-lucide="shield" class="w-5 h-5"></i>
                    </span>
                    <span class="flex flex-col min-w-0">
                        <span class="font-black text-[15px] tracking-wide uppercase text-slate-900 font-cinzel leading-none truncate">{{ $resolvedServerName }}</span>
                        <span class="text-[9px] uppercase tracking-[0.2em] text-blue-600 font-bold leading-none mt-1.5">Pre-Registration</span>
                    </span>
                </a>

                <!-- Section links (desktop) -->
                <nav class="hidden lg:flex items-center gap-5 xl:gap-7" aria-label="Sections">
                    @foreach($lvNav as $item)
                        <a href="#{{ $item['id'] }}" class="lv-navlink" :class="activeSection === '{{ $item['id'] }}' && 'is-active'">{{ $item['label'] }}</a>
                    @endforeach
                </nav>

                <!-- Actions -->
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('portal.home') }}" aria-label="Official Website" title="Official Website"
                       class="hidden md:inline-flex items-center justify-center w-10 h-10 rounded-full border border-slate-200 bg-white text-slate-600 hover:text-blue-600 hover:border-blue-400 transition-colors">
                        <i data-lucide="globe" class="w-4 h-4"></i>
                    </a>
                    @auth
                        <a href="{{ route('account.profile') }}" title="My Account"
                           class="inline-flex items-center gap-2 h-10 px-3 sm:px-4 max-w-[9.5rem] rounded-full bg-[#10245A] hover:bg-blue-700 text-white font-bold text-xs transition-colors">
                            <i data-lucide="user" class="w-4 h-4 shrink-0"></i>
                            <span class="truncate hidden sm:inline">{{ Auth::user()->username ?? 'Account' }}</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" aria-label="Login" title="Login"
                           class="inline-flex items-center gap-2 h-10 px-3 sm:px-4 rounded-full bg-[#10245A] hover:bg-blue-700 text-white font-bold text-xs transition-colors">
                            <i data-lucide="user" class="w-4 h-4"></i>
                            <span class="hidden sm:inline">Login</span>
                        </a>
                    @endauth
                    {{-- Breakpoint lives on the wrapper: x-show would override display classes on the button itself --}}
                    <span class="hidden lg:contents">
                        <button type="button" @click="openRegModal = true"
                                x-show="scrolled" x-cloak
                                x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-2" x-transition:enter-end="opacity-100 translate-x-0"
                                class="landverse-btn-pink h-10 pl-2 pr-4 rounded-full font-black text-xs uppercase tracking-wider">
                            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}" alt="" class="w-7 h-7 object-contain -my-2">
                            Pre-Register
                        </button>
                    </span>

                    <!-- Mobile menu toggle -->
                    <button type="button" @click="mobileNav = !mobileNav" :aria-expanded="mobileNav.toString()" aria-controls="lv-mobile-nav" aria-label="Menu"
                            class="lg:hidden w-10 h-10 rounded-full border border-slate-200 bg-white text-slate-700 flex items-center justify-center hover:border-blue-400 hover:text-blue-600 transition-colors">
                        <i data-lucide="menu" class="w-4 h-4" x-show="!mobileNav"></i>
                        <i data-lucide="x" class="w-4 h-4" x-show="mobileNav" x-cloak></i>
                    </button>
                </div>

                <!-- Mobile menu -->
                <div id="lv-mobile-nav" x-show="mobileNav" x-cloak @click.outside="mobileNav = false" @keydown.escape.window="mobileNav = false"
                     x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                     class="lg:hidden absolute inset-x-0 top-full mt-2 rounded-2xl bg-white border border-sky-100 shadow-[0_18px_40px_rgba(16,36,90,0.16)] p-3">
                    <nav class="grid grid-cols-2 gap-1.5" aria-label="Sections">
                        @foreach($lvNav as $item)
                            <a href="#{{ $item['id'] }}" @click="mobileNav = false"
                               class="flex items-center gap-2 px-3 py-3 rounded-xl text-sm font-bold transition-colors"
                               :class="activeSection === '{{ $item['id'] }}' ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-50'">
                                <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 text-blue-500"></i>{{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                    <a href="{{ route('portal.home') }}" class="mt-2 flex items-center justify-center gap-1.5 h-11 rounded-xl border border-slate-200 text-slate-700 font-bold text-xs">
                        <i data-lucide="globe" class="w-4 h-4 text-blue-500"></i> Official Website
                    </a>
                </div>
            </header>
        </div>
    </div>

    <main id="top">
        @yield('landing_content')
    </main>

    <!-- Interactive Modals -->
    @include('pre-registration.landverse.partials.modals')

    <!-- Mobile sticky call-to-action -->
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-xl border-t border-sky-100 shadow-[0_-8px_24px_rgba(16,36,90,0.08)] pb-[env(safe-area-inset-bottom)]"
         x-show="!openRegModal && !openGuildModal" x-transition.opacity>
        <div class="lv-container h-[4.5rem] flex items-center gap-3">
            <div class="min-w-0 flex-1 leading-tight">
                <span class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 lv-live-dot"></span> Live
                </span>
                <span class="text-sm font-black text-slate-900"><span x-text="formatNum(displayCount)">{{ number_format($eligibleCount) }}</span> <span class="font-semibold text-slate-500 text-xs">adventurers joined</span></span>
            </div>
            <button type="button" @click="openRegModal = true" class="landverse-btn-pink h-12 pl-2 pr-5 rounded-full font-black text-xs uppercase tracking-wider shrink-0">
                <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}" alt="" class="w-8 h-8 object-contain">
                Pre-Register
            </button>
        </div>
    </div>

    <!-- Footer -->
    <footer class="mt-6 bg-white/90 backdrop-blur border-t border-white text-slate-500 text-xs">
        <div class="lv-container py-8 flex flex-col md:flex-row items-center justify-between gap-5 text-center md:text-left">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-sky-500 flex items-center justify-center text-white shadow-sm">
                    <i data-lucide="shield" class="w-4 h-4"></i>
                </span>
                <div>
                    <span class="font-cinzel font-black text-slate-900 block text-sm">{{ $resolvedServerName }}</span>
                    <span class="text-[11px] text-slate-400">&copy; {{ date('Y') }} {{ $resolvedServerName }}. All rights reserved.</span>
                </div>
            </div>
            <nav class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 font-semibold text-slate-600" aria-label="Footer">
                @foreach($lvNav as $item)
                    <a href="#{{ $item['id'] }}" class="hover:text-blue-600 transition-colors">{{ $item['label'] }}</a>
                @endforeach
                <a href="{{ route('portal.home') }}" class="text-blue-600 font-bold hover:underline">Official Website &rarr;</a>
            </nav>
        </div>
    </footer>

    <!-- Alpine.js Pre-Registration Landing Logic -->
    <script>
        function preregLanding(cfg) {
            return {
                eligibleCount: cfg.initialCount,
                displayCount: 0,
                activeSection: '',
                scrolled: false,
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
                    this.$watch('openRegModal', open => { if (open) this.mobileNav = false; });
                    if (window.lucide) window.lucide.createIcons();
                },
                animateCountTo(target) {
                    const start = this.displayCount;
                    const diff = target - start;
                    const duration = 900;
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
                    // Header state: compact look + pink CTA once the hero tab bar is out of view
                    const onScroll = () => {
                        const bar = document.getElementById('lv-tabbar');
                        this.scrolled = bar ? bar.getBoundingClientRect().bottom < 80 : window.scrollY > 240;
                    };
                    window.addEventListener('scroll', onScroll, { passive: true });
                    onScroll();

                    // Scroll-spy for header / tab bar highlighting
                    const spy = new IntersectionObserver((entries) => {
                        entries.forEach(e => { if (e.isIntersecting && e.target.id) this.activeSection = e.target.id; });
                    }, { rootMargin: '-30% 0px -60% 0px' });
                    (cfg.sections || []).forEach(id => { const el = document.getElementById(id); if (el) spy.observe(el); });

                    // Fade-up reveal
                    const reveal = new IntersectionObserver((entries, obs) => {
                        entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('is-visible'); obs.unobserve(e.target); } });
                    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
                    document.querySelectorAll('.reveal').forEach(el => reveal.observe(el));

                    // Gentle settle-in for the hero art once it has loaded
                    document.querySelectorAll('.lv-hero-art').forEach(img => {
                        if (img.complete) img.classList.add('is-loaded');
                        else img.addEventListener('load', () => img.classList.add('is-loaded'), { once: true });
                    });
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
