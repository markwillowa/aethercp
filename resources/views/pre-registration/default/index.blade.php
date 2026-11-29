@extends('pre-registration.partials.shell', [
    'themeSlug' => 'default',
    'bodyClass' => 'min-h-screen bg-[#060D1A] text-slate-100 antialiased overflow-x-hidden selection:bg-amber-500 selection:text-slate-950',
])

@section('landing_content')
@php
    $rawServerName = \App\Models\SiteSetting::get('server_name', config('aether.server_name', ''));
    if (!empty($rawServerName) && !in_array($rawServerName, ['My Ragnarok Online', 'Ragnarok Online', 'Ragnarok'])) {
        $serverName = $rawServerName;
    } elseif (preg_match('/^(\S+(?:RO|ro|\s+RO|\s+ro|\s+Online)?)/', $campaign->name, $matches)) {
        $serverName = $matches[1];
    } else {
        $serverName = $rawServerName ?: 'FreynixRO';
    }
    $heroBg = $campaign->sectionImage('hero', 'image_url') ?: asset('themes/pre-register/image-0.jpg');
    $heroChar = $campaign->sectionImage('hero', 'char_url');
    $milestoneBg = $campaign->sectionImage('milestones', 'image_url') ?: asset('themes/pre-register/image-1.jpg');
    $milestoneChar = $campaign->sectionImage('milestones', 'char_url') ?: route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/chronicle-seal.png']);
@endphp

<!-- Sleek Floating Top Navigation Bar -->
<header class="fixed top-0 inset-x-0 z-50 bg-[#060D1A]/85 backdrop-blur-md border-b border-white/10 shadow-[0_4px_24px_rgba(0,0,0,0.5)]">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-8 lg:px-10 xl:px-16 h-16 sm:h-20 flex items-center justify-between gap-4 xl:gap-6">
        <!-- Brand Logo -->
        <a href="{{ route('portal.home') }}" class="flex items-center gap-3 group shrink-0">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-cyan-500 to-blue-600 flex items-center justify-center text-slate-950 font-black shadow-lg shadow-cyan-500/30 group-hover:scale-105 transition-transform border border-cyan-300/40">
                <i data-lucide="shield" class="w-5 h-5 text-white"></i>
            </div>
            <div class="flex flex-col">
                <span class="font-black text-base tracking-wider uppercase text-white font-cinzel leading-none" style="text-shadow: 0 2px 8px rgba(0,0,0,0.9);">{{ config('aether.name', 'AETHERCP') }}</span>
                <span class="text-[9px] uppercase tracking-[0.25em] text-cyan-300 font-bold leading-none mt-1">Official Portal</span>
            </div>
        </a>

        <!-- Center Nav Links with Explicit Spacing -->
        <nav class="hidden lg:flex items-center gap-6 xl:gap-8 text-xs font-bold text-slate-200 tracking-wide whitespace-nowrap" aria-label="Sections">
            <a href="{{ route('portal.home') }}" class="hover:text-amber-300 transition-colors py-1">Home</a>
            <a href="#hero" class="text-amber-300 font-extrabold flex items-center gap-1.5 py-1">
                <span>Pre-Registration</span>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 opacity-70"></i>
            </a>
            <a href="#milestone" class="hover:text-amber-300 transition-colors py-1">Milestones</a>
            <a href="#guild-recruitment" class="hover:text-amber-300 transition-colors py-1">Guilds</a>
            <a href="#early-bird" class="hover:text-amber-300 transition-colors py-1">Early Bird</a>
            <a href="#faq" class="hover:text-amber-300 transition-colors py-1">FAQ</a>
        </nav>

        <!-- Right Action Button Group -->
        <div class="flex items-center gap-2 xl:gap-3 shrink-0">
            @if(config('aether.community.discord'))
                <a href="{{ config('aether.community.discord') }}" target="_blank" rel="noopener" class="w-9 h-9 rounded-full bg-[#08152B] border border-white/15 flex items-center justify-center text-slate-200 hover:text-amber-300 hover:border-amber-400/50 transition-colors shadow" title="Discord Community">
                    <i data-lucide="message-circle" class="w-4 h-4"></i>
                </a>
            @endif
            <a href="{{ route('portal.home') }}" aria-label="Official Website" title="Official Website" class="px-2.5 sm:px-5 py-2 rounded-full bg-[#08152B] border border-amber-400/40 hover:border-amber-400 text-amber-200 hover:text-white font-cinzel font-bold text-xs uppercase tracking-wider transition-all shadow flex items-center gap-1.5">
                <i data-lucide="globe" class="w-3.5 h-3.5 text-cyan-400"></i>
                <span class="hidden sm:inline">Official Website</span>
            </a>
            @guest
                <a href="{{ route('login') }}" aria-label="Login" title="Login" class="px-2.5 sm:px-5 py-2 rounded-full bg-white text-slate-950 hover:bg-amber-300 font-cinzel font-bold text-xs uppercase tracking-wider shadow-lg flex items-center gap-1.5 transition-all">
                    <i data-lucide="user" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Login</span>
                </a>
            @endguest
            <!-- Section menu (phones & tablets) -->
            <button type="button" @click="mobileNav = !mobileNav" :aria-expanded="mobileNav.toString()" aria-controls="prereg-mobile-nav" aria-label="Menu"
                    class="lg:hidden w-9 h-9 rounded-full bg-[#08152B] border border-white/15 flex items-center justify-center text-slate-200 hover:text-amber-300 hover:border-amber-400/50 transition-colors">
                <i data-lucide="menu" class="w-4 h-4" x-show="!mobileNav"></i>
                <i data-lucide="x" class="w-4 h-4" x-show="mobileNav" x-cloak></i>
            </button>
        </div>
    </div>

    <!-- Section menu panel (phones & tablets) -->
    <div id="prereg-mobile-nav" x-show="mobileNav" x-cloak @click.outside="mobileNav = false" @keydown.escape.window="mobileNav = false"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="lg:hidden border-t border-white/10 bg-[#060D1A]/97 backdrop-blur-md">
        <nav class="max-w-[1440px] mx-auto px-4 sm:px-8 py-3 grid grid-cols-2 gap-1.5 text-sm font-bold" aria-label="Sections">
            @foreach(['hero' => 'Pre-Registration', 'milestone' => 'Milestones', 'guild-recruitment' => 'Guilds', 'early-bird' => 'Early Bird', 'faq' => 'FAQ'] as $navId => $navLabel)
                <a href="#{{ $navId }}" @click="mobileNav = false"
                   class="px-3.5 py-3 rounded-xl transition-colors"
                   :class="activeSection === '{{ $navId }}' ? 'bg-amber-400/15 text-amber-300' : 'text-slate-200 hover:bg-white/5'">{{ $navLabel }}</a>
            @endforeach
            <a href="{{ route('portal.home') }}" class="px-3.5 py-3 rounded-xl text-slate-200 hover:bg-white/5 transition-colors">Home</a>
        </nav>
    </div>
</header>

<!-- SECTION 1: FULL-SCREEN HERO SECTION -->
<section id="hero" class="prereg-section relative min-h-screen w-full flex flex-col justify-between pt-28 pb-6 overflow-hidden border-b border-slate-800/80 bg-[#060D1A]">
    <!-- Background Hero Image -->
    @if($heroBg)
        <img src="{{ $heroBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none">
    @endif

    <!-- Soft directional gradient overlay tuned to match background tones:
         Rich navy shadow on upper-left so letters have maximum readability over white clouds/water,
         softening to completely transparent over the center/right character artwork,
         and anchoring cleanly at the bottom for feature cards. -->
    <div class="absolute inset-0 bg-gradient-to-r from-[#060D1A]/85 via-[#060D1A]/50 via-40% to-transparent pointer-events-none"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#060D1A] via-transparent via-30% to-[#060D1A]/60 pointer-events-none"></div>

    <!-- Optional Hero Character Art (Admin → Campaigns → Section Images) -->
    @if($heroChar)
        <img src="{{ $heroChar }}" alt="" class="hidden lg:block absolute right-[4%] bottom-28 h-[62%] max-w-[42%] object-contain object-bottom pointer-events-none drop-shadow-[0_10px_30px_rgba(0,0,0,0.8)] aether-float">
    @endif

    <!-- Main Content Container: Left-Anchored, Clean Vertical Clearance Below Navbar -->
    <div class="w-full max-w-[1440px] mx-auto px-6 sm:px-10 lg:px-16 relative z-10 pt-6 sm:pt-10">
        <div class="max-w-3xl text-left space-y-4 sm:space-y-5">
            <!-- Stylized Dynamic Server Name & Pre-Registration Title Badge -->
            <div class="space-y-1.5">
                <div class="flex items-center gap-2.5">
                    <span class="font-cinzel text-3xl sm:text-4xl lg:text-5xl font-black italic tracking-wide text-transparent bg-clip-text bg-gradient-to-b from-[#FFFFFF] via-[#7DD3FC] to-[#0284C7]"
                          style="-webkit-text-stroke: 1.5px #082142; filter: drop-shadow(0 2px 8px rgba(56, 189, 248, 0.9)) drop-shadow(0 4px 16px rgba(6, 13, 26, 0.95));">
                        {{ $serverName }}
                    </span>
                </div>

                <!-- PRE-REGISTRATION TITLE (Crisp Gold with Dark Navy Stroke & Multi-Layer Shadows for Maximum Contrast) -->
                <h1 class="font-cinzel text-[clamp(1.75rem,7.2vw,4.5rem)] font-black uppercase tracking-wider leading-none whitespace-nowrap"
                    style="background: linear-gradient(180deg, #FFFFFF 0%, #FFF4C2 22%, #F5C028 50%, #C87E12 80%, #78350F 100%);
                           -webkit-background-clip: text;
                           -webkit-text-fill-color: transparent;
                           -webkit-text-stroke: 2px #0A162B;
                           filter: drop-shadow(0 2px 0 #0A162B) drop-shadow(0 4px 12px rgba(6, 13, 26, 0.95)) drop-shadow(0 8px 24px rgba(0, 0, 0, 0.8));">
                    Pre-Registration
                </h1>

                <!-- Sub-banner Divider: "✦ Your Adventure Begins Here! ✦" in Clean Dark Pill -->
                <div class="pt-1">
                    <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-[#08152B]/85 border border-amber-400/40 shadow-md">
                        <span class="text-amber-400 text-xs font-bold">✦</span>
                        <span class="font-cinzel italic text-xs sm:text-sm lg:text-base text-amber-100 font-bold tracking-wide">
                            Your Adventure Begins Here!
                        </span>
                        <span class="text-amber-400 text-xs font-bold">✦</span>
                    </div>
                </div>
            </div>

            <!-- Description with high-contrast text shadow for effortless legibility -->
            <p class="text-xs sm:text-sm lg:text-base text-slate-100 leading-relaxed max-w-xl font-medium"
               style="text-shadow: 0 2px 8px rgba(6, 13, 26, 0.98), 0 4px 16px rgba(0, 0, 0, 0.9);">
                {{ $campaign->description ?: 'Register early, unlock exclusive rewards, and be part of our grand journey!' }}
            </p>

            <!-- Sleek Horizontal Countdown Bar (Deep royal navy & gold palette matching the background art) -->
            <div class="pt-1">
                <div class="inline-flex items-center divide-x divide-amber-400/30 bg-gradient-to-r from-[#08152B]/95 via-[#0B1C38]/95 to-[#08152B]/95 border border-amber-400/60 rounded-2xl p-2 sm:p-2.5 shadow-[0_12px_36px_rgba(6,13,26,0.9)] max-w-full">
                    <!-- Days -->
                    <div class="px-2.5 sm:px-5 py-1 flex items-center gap-2.5">
                        <i data-lucide="calendar" class="hidden sm:block w-4 h-4 text-amber-400 shrink-0"></i>
                        <div class="text-left leading-none">
                            <span class="text-xl sm:text-2xl font-black font-mono text-white block leading-none" style="text-shadow: 0 2px 6px rgba(0,0,0,0.8);" x-text="days">00</span>
                            <span class="text-[9px] sm:text-[10px] text-amber-200 font-bold uppercase tracking-wider block mt-1">Days</span>
                        </div>
                    </div>
                    <!-- Hours -->
                    <div class="px-2.5 sm:px-5 py-1 flex items-center gap-2.5">
                        <i data-lucide="clock" class="hidden sm:block w-4 h-4 text-amber-400 shrink-0"></i>
                        <div class="text-left leading-none">
                            <span class="text-xl sm:text-2xl font-black font-mono text-white block leading-none" style="text-shadow: 0 2px 6px rgba(0,0,0,0.8);" x-text="hours">00</span>
                            <span class="text-[9px] sm:text-[10px] text-amber-200 font-bold uppercase tracking-wider block mt-1">Hours</span>
                        </div>
                    </div>
                    <!-- Minutes -->
                    <div class="px-2.5 sm:px-5 py-1 flex items-center gap-2.5">
                        <i data-lucide="hourglass" class="hidden sm:block w-4 h-4 text-amber-400 shrink-0"></i>
                        <div class="text-left leading-none">
                            <span class="text-xl sm:text-2xl font-black font-mono text-white block leading-none" style="text-shadow: 0 2px 6px rgba(0,0,0,0.8);" x-text="mins">00</span>
                            <span class="text-[9px] sm:text-[10px] text-amber-200 font-bold uppercase tracking-wider block mt-1">Minutes</span>
                        </div>
                    </div>
                    <!-- Seconds -->
                    <div class="px-2.5 sm:px-5 py-1 flex items-center gap-2.5">
                        <i data-lucide="star" class="hidden sm:block w-4 h-4 text-amber-400 shrink-0"></i>
                        <div class="text-left leading-none">
                            <span class="text-xl sm:text-2xl font-black font-mono text-white block leading-none" style="text-shadow: 0 2px 6px rgba(0,0,0,0.8);" x-text="secs">00</span>
                            <span class="text-[9px] sm:text-[10px] text-amber-200 font-bold uppercase tracking-wider block mt-1">Seconds</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Glowing Radiant Gold Pill Register Now Button -->
            <div class="pt-2">
                <button type="button" @click="openRegModal = true"
                        class="aether-shimmer-btn group inline-flex items-center gap-3 px-10 sm:px-12 py-3.5 sm:py-4 rounded-full bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#D97706] hover:from-[#FEF08A] hover:via-[#FBBF24] hover:to-[#B45309] text-[#3D1A00] font-cinzel font-black text-sm sm:text-base uppercase tracking-wider border-2 border-[#FEF9C3] shadow-[0_8px_32px_rgba(245,158,11,0.6)] hover:shadow-[0_12px_44px_rgba(245,158,11,0.85)] hover:scale-105 active:scale-95 transition-all duration-300 cursor-pointer">
                    <span>Register Now</span>
                    <i data-lucide="chevron-right" class="w-5 h-5 stroke-[3] group-hover:translate-x-1.5 transition-transform"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Bottom 4 Feature Cards (Docked cleanly at the bottom edge with solid navy styling, NO milky blur) -->
    <div class="w-full max-w-[1440px] mx-auto px-6 sm:px-10 lg:px-16 relative z-10 pt-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- Card 1: Milestone Rewards -->
            <a href="#milestone" class="prereg-card p-3.5 sm:p-4 flex items-center gap-3.5 group">
                <div class="w-11 h-11 rounded-lg bg-amber-400/20 border border-amber-400/40 flex items-center justify-center text-amber-300 shrink-0 group-hover:scale-105 transition-transform shadow-inner">
                    <i data-lucide="gift" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <strong class="font-cinzel text-xs sm:text-sm text-amber-200 block group-hover:text-white transition-colors truncate">Milestone Rewards</strong>
                    <span class="text-[11px] text-slate-300 block truncate">Reach registration goals for rewards!</span>
                </div>
            </a>

            <!-- Card 2: Early Bird Rewards -->
            <a href="#early-bird" class="prereg-card p-3.5 sm:p-4 flex items-center gap-3.5 group">
                <div class="w-11 h-11 rounded-lg bg-amber-400/20 border border-amber-400/40 flex items-center justify-center text-amber-300 shrink-0 group-hover:scale-105 transition-transform shadow-inner">
                    <i data-lucide="crown" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <strong class="font-cinzel text-xs sm:text-sm text-amber-200 block group-hover:text-white transition-colors truncate">Early Bird Rewards</strong>
                    <span class="text-[11px] text-slate-300 block truncate">Claim limited founder packs!</span>
                </div>
            </a>

            <!-- Card 3: Guild Pre-Registration -->
            <a href="#guild-recruitment" class="prereg-card p-3.5 sm:p-4 flex items-center gap-3.5 group">
                <div class="w-11 h-11 rounded-lg bg-amber-400/20 border border-amber-400/40 flex items-center justify-center text-amber-300 shrink-0 group-hover:scale-105 transition-transform shadow-inner">
                    <i data-lucide="shield" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <strong class="font-cinzel text-xs sm:text-sm text-amber-200 block group-hover:text-white transition-colors truncate">Guild Pre-Registration</strong>
                    <span class="text-[11px] text-slate-300 block truncate">Bring your guild and grow together!</span>
                </div>
            </a>

            <!-- Card 4: Referral Program -->
            <a href="#early-bird" class="prereg-card p-3.5 sm:p-4 flex items-center gap-3.5 group">
                <div class="w-11 h-11 rounded-lg bg-amber-400/20 border border-amber-400/40 flex items-center justify-center text-amber-300 shrink-0 group-hover:scale-105 transition-transform shadow-inner">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <strong class="font-cinzel text-xs sm:text-sm text-amber-200 block group-hover:text-white transition-colors truncate">Referral Program</strong>
                    <span class="text-[11px] text-slate-300 block truncate">Invite friends &amp; earn bonus rewards!</span>
                </div>
            </a>
        </div>
    </div>
</section>

<!-- SECTION 2: FULL-SCREEN MILESTONE SHOWCASE (Tuned for image-1.jpg green/blue landscape) -->
@if($campaign->milestone_enabled)
<section id="milestone" class="prereg-section relative min-h-screen w-full flex items-center py-20 border-b border-slate-800/80 bg-[#060D1A] overflow-hidden">
    @if($milestoneBg)
        <img src="{{ $milestoneBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none opacity-85">
    @endif
    <!-- Seamless gradient blend: soft left vignette for text readability without obscuring the meadow & crystal spire -->
    <div class="absolute inset-0 bg-gradient-to-r from-[#060D1A]/90 via-[#060D1A]/50 via-45% to-transparent pointer-events-none"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#060D1A] via-transparent via-25% to-[#060D1A]/70 pointer-events-none"></div>

    <div class="w-full max-w-[1440px] mx-auto px-6 sm:px-10 lg:px-16 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center relative z-10 aether-reveal">
        <div class="lg:col-span-8 space-y-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.3em] text-cyan-300 flex items-center gap-2"
                      style="text-shadow: 0 2px 8px rgba(6, 13, 26, 0.98);">
                    <i data-lucide="award" class="w-4 h-4"></i> Milestone
                </span>
                <!-- Giant Gold Milestone Count with Stroke and Shadow -->
                <div class="text-6xl sm:text-8xl font-black font-mono tracking-tight mt-1"
                     style="background: linear-gradient(180deg, #FFFFFF 0%, #FFE599 30%, #F5B942 65%, #B87314 100%);
                            -webkit-background-clip: text;
                            -webkit-text-fill-color: transparent;
                            -webkit-text-stroke: 1.5px #0A162B;
                            filter: drop-shadow(0 4px 16px rgba(6, 13, 26, 0.95)) drop-shadow(0 2px 4px rgba(6, 13, 26, 0.95));"
                     x-text="formatNum(displayCount)">
                    {{ number_format($eligibleCount) }}
                </div>
                <p class="text-sm sm:text-base font-bold text-slate-100 mt-1"
                   style="text-shadow: 0 2px 10px rgba(6, 13, 26, 0.98);">
                    Global Pre-registrations
                </p>
            </div>

            @php
                $ms = $campaign->milestones->where('is_enabled', true)->take(4);
                $maxTarget = max(1, $ms->max('target_count'));
            @endphp
            @if($ms->isNotEmpty())
            <div class="space-y-6">
                <!-- 4 Circular Medallion Tiers (Fixed 88px Circles, Never Stretched!) -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach($ms as $m)
                        @php $rItem = $m->rewards[0] ?? null; @endphp
                        <div class="text-center space-y-2.5 transition-transform hover:-translate-y-1">
                            <!-- Circular Medallion -->
                            <div class="prereg-circle-node border-2 shadow-2xl transition-all"
                                 :class="eligibleCount >= {{ $m->target_count }}
                                    ? 'border-amber-400 bg-gradient-to-b from-[#2A1D0E] to-[#120B04] shadow-[0_0_24px_rgba(245,185,66,0.5)] ring-4 ring-amber-400/25 scale-105'
                                    : 'border-slate-600/80 bg-gradient-to-b from-[#0B152A] to-[#040A14] ring-2 ring-white/5'">
                                @if($m->reward_image_url)
                                    <img src="{{ $m->reward_image_url }}" alt="" class="w-12 h-12 object-contain rounded-full drop-shadow">
                                @elseif(!empty($rItem['item_id']))
                                    <img src="https://static.divine-pride.net/images/items/item/{{ $rItem['item_id'] }}.png" alt="" class="w-11 h-11 object-contain drop-shadow">
                                @else
                                    <i data-lucide="gift" class="w-9 h-9 text-amber-300 drop-shadow"></i>
                                @endif
                            </div>

                            <!-- Status Pill -->
                            <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase shadow"
                                  :class="eligibleCount >= {{ $m->target_count }}
                                    ? 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-rose-500/30'
                                    : 'bg-[#0B152A] text-slate-300 border border-slate-700/80'"
                                  x-text="eligibleCount >= {{ $m->target_count }} ? 'Achieved' : 'Not Achieved'"></span>

                            <!-- Target & Title -->
                            <div class="text-xs font-mono font-bold text-white" style="text-shadow: 0 2px 8px rgba(6, 13, 26, 0.98);">{{ number_format($m->target_count) }}</div>
                            <div class="text-[11px] text-amber-200/90 font-medium" style="text-shadow: 0 2px 8px rgba(6, 13, 26, 0.98);">{{ $m->title }}</div>
                        </div>
                    @endforeach
                </div>

                <!-- Progress Track Connecting the Nodes -->
                <div class="h-3 rounded-full bg-[#040914] border border-amber-500/30 overflow-hidden shadow-inner ring-1 ring-white/10">
                    <div class="h-full bg-gradient-to-r from-amber-400 via-cyan-400 to-blue-500 transition-all duration-700 shadow-[0_0_12px_rgba(245,185,66,0.6)]"
                         :style="'width:' + Math.min(100, Math.round((eligibleCount / {{ $maxTarget }}) * 100)) + '%'"></div>
                </div>
            </div>
            @endif
        </div>

        <div class="hidden lg:flex lg:col-span-4 justify-center">
            @if($milestoneChar)
                <img src="{{ $milestoneChar }}" alt="" class="max-h-84 object-contain drop-shadow-[0_10px_30px_rgba(0,0,0,0.8)] aether-float">
            @endif
        </div>
    </div>
</section>
@endif

@include('pre-registration.partials.sections')
@endsection
