@extends('pre-registration.landverse.partials.shell')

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

    // Section images (Admin → Campaigns → Section Images), with bundled fallbacks
    $heroBg        = $campaign->sectionImage('hero', 'image_url') ?: asset('themes/pre-register/image-0.jpg');
    $heroChar      = $campaign->sectionImage('hero', 'char_url');
    $milestoneBg   = $campaign->sectionImage('milestones', 'image_url') ?: asset('themes/pre-register/image-1.jpg');
    $milestoneChar = $campaign->sectionImage('milestones', 'char_url');
    $guildBg       = $campaign->sectionImage('guilds', 'image_url') ?: asset('themes/pre-register/image-2.jpg');
    $earlyBirdBg   = $campaign->sectionImage('early_bird', 'image_url') ?: asset('themes/pre-register/image-3.jpg');
    $faqBg         = $campaign->sectionImage('faq', 'image_url') ?: asset('themes/pre-register/image-4.jpg');

    // Section links for the header, tab bar, mobile menu and footer (shared with the shell)
    $lvNav = \App\Models\PreRegistrationCampaign::landingNav($campaign);

    $mascot = route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']);
    $itemIcon = fn ($id) => 'https://static.divine-pride.net/images/items/item/' . $id . '.png';

    // Milestones
    $milestones = $campaign->milestones->where('is_enabled', true)->sortBy('target_count')->values();
    $displayMilestones = $milestones->take(4);
    if ($displayMilestones->isEmpty()) {
        $displayMilestones = collect([
            (object) ['target_count' => 100, 'title' => '100 Adventurers Pack', 'rewards' => [['item_id' => 501]]],
            (object) ['target_count' => 250, 'title' => '250 Adventurers Pack', 'rewards' => [['item_id' => 502]]],
            (object) ['target_count' => 500, 'title' => '500 Adventurers Pack', 'rewards' => [['item_id' => 12622]]],
            (object) ['target_count' => 1000, 'title' => '1,000 Adventurers Pack', 'rewards' => [['item_id' => 5055]]],
        ]);
    }
    $milestoneTrack = $displayMilestones->map(fn ($m) => ['target' => (int) $m->target_count, 'title' => $m->title])->values()->all();
    $maxTarget = max(1, (int) collect($milestoneTrack)->max('target'));

    // Hero tab bar: section links split around the centre Pre-Register button
    $tabSplit = (int) ceil(count($lvNav) / 2);
    $tabsLeft = array_slice($lvNav, 0, $tabSplit);
    $tabsRight = array_slice($lvNav, $tabSplit);

    $firstTier = $campaign->earlyBirdTiers->first();
@endphp

<!-- Page backdrop: hero art, softly washed out, fixed behind the panels -->
<div class="fixed inset-0 -z-10 pointer-events-none" aria-hidden="true">
    <img src="{{ $heroBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center scale-110 blur-[6px] opacity-60">
    <div class="absolute inset-0 bg-gradient-to-b from-[#EAF2FD]/80 via-[#EAF2FD]/88 to-[#E3EEFC]/95"></div>
</div>

<!-- ═════════════ HERO ═════════════ -->
<section id="hero" class="relative overflow-hidden">
    <img src="{{ $heroBg }}" alt="" class="lv-hero-art absolute inset-0 w-full h-full object-cover object-[70%_center] lg:object-center">
    <!-- Readability wash: strong on the copy side, clear over the art -->
    <div class="absolute inset-0 bg-gradient-to-b from-white/70 via-white/55 to-[#EAF2FD] lg:bg-gradient-to-r lg:from-white/92 lg:via-white/60 lg:to-white/0"></div>
    <div class="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-[#EAF2FD] to-transparent"></div>

    @if($heroChar)
        <img src="{{ $heroChar }}" alt="" class="hidden lg:block absolute right-[6%] bottom-16 h-[78%] max-w-[44%] object-contain object-bottom drop-shadow-[0_20px_40px_rgba(16,36,90,0.35)] pointer-events-none">
    @endif

    <div class="lv-container relative pt-[calc(var(--lv-header-h)+3rem)] sm:pt-[calc(var(--lv-header-h)+4rem)] pb-24 lg:pb-28 lg:min-h-[clamp(36rem,74vh,42rem)] flex items-center">
        <div class="max-w-xl lg:max-w-2xl space-y-5 text-center lg:text-left mx-auto lg:mx-0">
            <span class="lv-eyebrow reveal">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 lv-live-dot"></span>
                Official Pre-Registration
            </span>

            <div class="space-y-3 reveal" style="--reveal-delay: 80ms">
                <h1 class="font-cinzel font-black leading-[0.95] tracking-tight text-[clamp(2.6rem,8vw,4.75rem)] bg-gradient-to-b from-[#1E3A8A] to-[#10245A] bg-clip-text text-transparent drop-shadow-[0_2px_12px_rgba(255,255,255,0.9)]">
                    {{ $serverName }}
                </h1>
                <p class="font-cinzel font-extrabold text-blue-700 text-lg sm:text-2xl lg:text-[1.75rem] leading-snug">
                    See You in Grand Launch Soon!
                </p>
            </div>

            <p class="text-slate-700 text-sm sm:text-base leading-relaxed font-medium max-w-lg mx-auto lg:mx-0 reveal" style="--reveal-delay: 140ms">
                {{ $campaign->description ?: 'Reserve your adventurer name, form your guild before launch, unlock server-wide milestone rewards, and claim limited Early Bird founder packs!' }}
            </p>

            <!-- Countdown -->
            <div class="reveal" style="--reveal-delay: 200ms">
                <span class="block text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500 mb-2">Launching in</span>
                <div class="inline-grid grid-cols-4 gap-2 sm:gap-2.5">
                    @foreach(['days' => 'Days', 'hours' => 'Hours', 'mins' => 'Mins', 'secs' => 'Secs'] as $unit => $label)
                        <div class="w-[4.25rem] sm:w-20 py-2.5 rounded-xl bg-white/90 border border-white shadow-[0_6px_16px_rgba(16,36,90,0.08)] text-center">
                            <span class="block font-mono font-bold text-2xl sm:text-[1.75rem] leading-none {{ $unit === 'secs' ? 'text-blue-600' : 'text-slate-900' }}" x-text="{{ $unit }}">00</span>
                            <span class="block mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3 pt-1 reveal" style="--reveal-delay: 260ms">
                <button type="button" @click="openRegModal = true"
                        class="landverse-btn-pink lv-shine h-14 pl-2.5 pr-7 rounded-full font-black text-sm sm:text-base uppercase tracking-wider">
                    <img src="{{ $mascot }}" alt="" class="w-10 h-10 object-contain landverse-float">
                    Pre-Register Now
                </button>
                @if($campaign->guild_enabled)
                    <button type="button" @click="openGuildModal = true" class="lv-btn-ghost h-14 px-6 rounded-full font-bold text-sm">
                        <i data-lucide="flag" class="w-4 h-4 text-blue-600"></i>
                        Register a Guild
                    </button>
                @endif
            </div>

            <ul class="flex flex-wrap items-center justify-center lg:justify-start gap-x-5 gap-y-1.5 text-xs font-semibold text-slate-600 reveal" style="--reveal-delay: 320ms">
                <li class="inline-flex items-center gap-1.5"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>Free to join</li>
                <li class="inline-flex items-center gap-1.5"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>Takes under a minute</li>
                <li class="inline-flex items-center gap-1.5"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>Rewards delivered at launch</li>
            </ul>
        </div>
    </div>
</section>

<!-- ═════════════ TAB BAR ═════════════ -->
<div class="lv-container relative z-10 -mt-14">
    <nav id="lv-tabbar" class="lv-panel px-2 py-2 sm:px-3" aria-label="Page sections">
        <!-- Phones: scrollable pills -->
        <div class="sm:hidden flex gap-1.5 overflow-x-auto lv-scroll-x snap-x">
            @foreach($lvNav as $item)
                <a href="#{{ $item['id'] }}" class="snap-start shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-colors"
                   :class="activeSection === '{{ $item['id'] }}' ? 'bg-blue-600 text-white' : 'bg-white text-slate-700 border border-slate-100'">
                    <i data-lucide="{{ $item['icon'] }}" class="w-3.5 h-3.5"></i>{{ $item['label'] }}
                </a>
            @endforeach
        </div>
        <!-- Tablet & desktop: tabs split around the raised Pre-Register button -->
        <div class="hidden sm:grid grid-cols-[1fr_auto_1fr] items-center gap-2">
            <div class="grid gap-1" style="grid-template-columns: repeat({{ max(1, count($tabsLeft)) }}, minmax(0, 1fr))">
                @foreach($tabsLeft as $item)
                    <a href="#{{ $item['id'] }}" class="lv-tab" :class="activeSection === '{{ $item['id'] }}' && 'is-active'">
                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 text-blue-500"></i>{{ $item['label'] }}
                    </a>
                @endforeach
            </div>
            <button type="button" @click="openRegModal = true"
                    class="landverse-btn-pink lv-shine h-14 -my-5 pl-2.5 pr-7 rounded-full font-black text-sm uppercase tracking-wider ring-4 ring-white">
                <img src="{{ $mascot }}" alt="" class="w-10 h-10 object-contain landverse-float">
                Pre-Register
            </button>
            <div class="grid gap-1" style="grid-template-columns: repeat({{ max(1, count($tabsRight)) }}, minmax(0, 1fr))">
                @foreach($tabsRight as $item)
                    <a href="#{{ $item['id'] }}" class="lv-tab" :class="activeSection === '{{ $item['id'] }}' && 'is-active'">
                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 text-blue-500"></i>{{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </nav>
</div>

<!-- ═════════════ DASHBOARD ═════════════ -->
<div class="lv-container mt-4 sm:mt-5">
    <div class="lv-layout">

        <!-- Left rail -->
        <aside class="lv-left" aria-label="Pre-registration status">
            <div class="lv-rail space-y-3.5">
                <div class="lv-panel p-5 text-center reveal">
                    <span class="lv-tag absolute -top-3 left-1/2 -translate-x-1/2 whitespace-nowrap">Pre-Registration</span>
                    <div class="w-16 h-16 mx-auto mt-2 rounded-2xl bg-gradient-to-b from-sky-100 to-blue-50 flex items-center justify-center">
                        <img src="{{ $mascot }}" alt="" class="w-12 h-12 object-contain landverse-float">
                    </div>
                    <p class="mt-3 text-xs font-semibold text-slate-500">Welcome to</p>
                    <p class="font-cinzel font-black text-slate-900 truncate">{{ $serverName }}</p>
                    <div class="mt-3 lv-inset py-3">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Registered</span>
                        <span class="block font-cinzel font-black text-3xl text-blue-700 leading-tight" x-text="formatNum(displayCount)">{{ number_format($eligibleCount) }}</span>
                    </div>
                    <button type="button" @click="openRegModal = true" class="landverse-btn-blue w-full h-11 mt-3 rounded-xl font-bold text-xs uppercase tracking-wider">
                        Pre-Register Now
                    </button>
                </div>

                <div class="lv-panel p-5 reveal" style="--reveal-delay: 80ms">
                    <template x-if="hasReg">
                        <div class="space-y-2.5">
                            <span class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-emerald-600"><i data-lucide="badge-check" class="w-4 h-4"></i>You're registered</span>
                            <div class="lv-inset p-3 space-y-1.5 text-xs">
                                <div class="flex justify-between gap-2"><span class="text-slate-500">Code</span><strong class="font-mono text-blue-700 truncate" x-text="regCode"></strong></div>
                                <div class="flex justify-between gap-2"><span class="text-slate-500">Queue</span><strong class="font-mono text-emerald-700" x-text="'#' + regSeq"></strong></div>
                            </div>
                            <template x-if="refUrl">
                                <button type="button" @click="navigator.clipboard.writeText(refUrl)" class="lv-btn-ghost w-full h-10 rounded-xl text-xs font-bold">
                                    <i data-lucide="link" class="w-3.5 h-3.5 text-blue-600"></i> Copy referral link
                                </button>
                            </template>
                        </div>
                    </template>
                    <template x-if="!hasReg">
                        <div class="space-y-2.5">
                            <span class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-blue-600"><i data-lucide="search" class="w-4 h-4"></i>Already joined?</span>
                            <p class="text-xs text-slate-500 leading-relaxed">Look up your registration code, queue number and invite link.</p>
                            <a href="#early-bird" class="lv-btn-ghost w-full h-10 rounded-xl text-xs font-bold">Check my status</a>
                        </div>
                    </template>
                </div>
            </div>
        </aside>

        <!-- Main column -->
        <div class="lv-main @container space-y-5">

            {{-- ── Milestones ── --}}
            @if($campaign->milestone_enabled)
            <section id="milestones" class="lv-panel overflow-hidden reveal" x-data="{
                    track: @js($milestoneTrack),
                    fill(count) {
                        const n = this.track.length; if (!n) return 0;
                        const t = this.track.map(m => m.target);
                        if (count >= t[n - 1]) return 100;
                        if (count < t[0]) return (count / t[0]) * (0.5 / n) * 100;
                        for (let i = 0; i < n - 1; i++) {
                            if (count < t[i + 1]) return ((i + 0.5) + (count - t[i]) / (t[i + 1] - t[i])) / n * 100;
                        }
                        return 100;
                    },
                    next(count) { return this.track.find(m => count < m.target) || null; }
                }">
                <img src="{{ $milestoneBg }}" alt="" class="absolute inset-x-0 top-0 h-48 w-full object-cover opacity-35 pointer-events-none">
                <div class="absolute inset-x-0 top-0 h-48 bg-gradient-to-b from-white/30 to-white/95 pointer-events-none"></div>

                <div class="relative p-5 sm:p-7">
                    <div class="flex flex-col sm:flex-row items-center gap-5 sm:gap-7">
                        <div class="shrink-0 w-28 h-28 sm:w-32 sm:h-32 rounded-2xl bg-white/80 border border-white shadow-md flex items-center justify-center">
                            <img src="{{ $milestoneChar ?: $mascot }}" alt="" class="max-w-[85%] max-h-[85%] object-contain landverse-float">
                        </div>
                        <div class="flex-1 text-center sm:text-left space-y-2">
                            <span class="lv-tag"><i data-lucide="trophy" class="w-3.5 h-3.5"></i>Milestones</span>
                            <h2 class="font-cinzel font-black text-2xl sm:text-3xl text-slate-900 leading-tight">All Adventurers to Midgard!</h2>
                            <p class="text-sm text-slate-600">Every eligible registration moves the whole community closer to the next launch reward.</p>
                        </div>
                        <div class="shrink-0 lv-inset px-6 py-3 text-center">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Total</span>
                            <span class="block font-cinzel font-black text-3xl sm:text-4xl text-blue-700 leading-tight" x-text="formatNum(displayCount)">{{ number_format($eligibleCount) }}</span>
                        </div>
                    </div>

                    <!-- Reward track -->
                    <div class="mt-7 -mx-5 sm:mx-0 px-5 sm:px-0 overflow-x-auto lv-scroll-x">
                        <div class="min-w-[34rem]">
                            <div class="grid gap-3" style="grid-template-columns: repeat({{ count($milestoneTrack) }}, minmax(0, 1fr))">
                                @foreach($displayMilestones as $m)
                                    @php $rItem = $m->rewards[0] ?? null; @endphp
                                    <div class="text-center" :class="eligibleCount >= {{ (int) $m->target_count }} ? '' : 'opacity-95'">
                                        <div class="mx-auto w-20 h-20 rounded-2xl flex items-center justify-center bg-gradient-to-b from-white to-sky-50 border shadow-sm transition-colors"
                                             :class="eligibleCount >= {{ (int) $m->target_count }} ? 'border-emerald-300 ring-4 ring-emerald-100' : 'border-sky-100'">
                                            @if(!empty($rItem['item_id']))
                                                <img src="{{ $itemIcon($rItem['item_id']) }}" alt="" class="w-11 h-11 object-contain"
                                                     onerror="this.onerror=null; this.src='{{ $mascot }}'">
                                            @else
                                                <i data-lucide="gift" class="w-8 h-8 text-amber-500"></i>
                                            @endif
                                        </div>
                                        <div class="mt-2.5 font-cinzel font-black text-lg text-slate-900 leading-none">{{ number_format($m->target_count) }}</div>
                                        <div class="mt-1 text-[11px] font-medium text-slate-500 line-clamp-1 px-1">{{ $m->title }}</div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="relative mt-4 h-2.5 rounded-full bg-slate-200/80">
                                <div class="lv-progress-fill absolute inset-y-0 left-0 rounded-full bg-gradient-to-r from-blue-600 via-sky-500 to-emerald-400" :style="'width:' + fill(eligibleCount) + '%'" style="width: 0%"></div>
                                @foreach($milestoneTrack as $i => $mt)
                                    <span class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-4 h-4 rotate-45 rounded-[3px] border-2 border-white shadow transition-colors"
                                          style="left: {{ (($i + 0.5) / count($milestoneTrack)) * 100 }}%"
                                          :class="eligibleCount >= {{ $mt['target'] }} ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-3">
                        <p class="text-sm text-slate-600 text-center sm:text-left">
                            <template x-if="next(eligibleCount)">
                                <span><strong class="text-slate-900" x-text="formatNum(next(eligibleCount).target - eligibleCount)"></strong> more adventurers to unlock <strong class="text-blue-700" x-text="next(eligibleCount).title"></strong></span>
                            </template>
                            <template x-if="!next(eligibleCount)">
                                <span class="font-bold text-emerald-600">Every milestone reward is unlocked!</span>
                            </template>
                        </p>
                        <button type="button" @click="openRegModal = true" class="landverse-btn-blue h-11 px-6 rounded-xl font-bold text-xs uppercase tracking-wider shrink-0 w-full sm:w-auto">
                            Pre-Register Now
                        </button>
                    </div>
                </div>
            </section>
            @endif

            {{-- ── Perks ── --}}
            <section id="news" class="lv-panel p-5 sm:p-7 reveal">
                <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
                    <div class="space-y-2">
                        <span class="lv-tag"><i data-lucide="gift" class="w-3.5 h-3.5"></i>Launch Perks</span>
                        <h2 class="font-cinzel font-black text-2xl text-slate-900">Pre-Registration Perks</h2>
                    </div>
                    <p class="text-xs text-slate-500">Guaranteed starter bundle for every pre-registered adventurer</p>
                </div>

                <div class="grid grid-cols-1 @3xl:grid-cols-5 gap-4">
                    <article class="@3xl:col-span-3 rounded-2xl overflow-hidden border border-sky-100 bg-white flex flex-col">
                        <div class="relative h-48 sm:h-56 overflow-hidden group">
                            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/promo_banner_clean.jpg']) }}" alt="Grand Opening"
                                 class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/85 via-slate-900/25 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-5">
                                <span class="inline-block px-2.5 py-0.5 rounded-md bg-blue-600 text-white text-[10px] font-bold uppercase tracking-wider mb-1.5">Escrow & Trading</span>
                                <h3 class="font-cinzel text-xl font-black text-white leading-tight">In-Game Trading & Secure Item Delivery</h3>
                            </div>
                        </div>
                        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs flex-1">
                            <div class="flex items-start gap-3 p-3 lv-inset">
                                <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center shrink-0"><i data-lucide="package" class="w-4 h-4"></i></span>
                                <div><strong class="block text-slate-900">Instant Escrow Claims</strong><span class="text-slate-500">Send rewards to Kafra Storage or your inventory.</span></div>
                            </div>
                            <div class="flex items-start gap-3 p-3 lv-inset">
                                <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0"><i data-lucide="shield-check" class="w-4 h-4"></i></span>
                                <div><strong class="block text-slate-900">Classic rAthena Core</strong><span class="text-slate-500">Balanced mechanics and competitive WoE sieges.</span></div>
                            </div>
                        </div>
                        <a href="{{ route('portal.home') }}" class="px-5 py-3.5 border-t border-sky-100 flex items-center justify-between text-xs font-bold text-blue-600 hover:text-blue-800 hover:bg-sky-50/60 transition-colors">
                            <span class="uppercase tracking-wider">Explore the main website</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    </article>

                    <div class="@3xl:col-span-2 flex flex-col">
                        @php
                            $perks = [
                                ['id' => 501,   'name' => '[Event] Small Life Potion',     'qty' => 10],
                                ['id' => 502,   'name' => '[Event] Medium Life Potion',    'qty' => 10],
                                ['id' => 12622, 'name' => 'Boarding Halter Box (15 Days)', 'qty' => 1],
                                ['id' => 674,   'name' => 'Classic Adventure Coin',        'qty' => 5],
                                ['id' => 14533, 'name' => '[Event] Almighty Buff Scroll',  'qty' => 5],
                            ];
                        @endphp
                        <ul class="grid grid-cols-1 @xl:grid-cols-2 @3xl:grid-cols-1 gap-2 flex-1 content-start">
                            @foreach($perks as $p)
                                <li class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-white border border-slate-100 hover:border-sky-200 transition-colors">
                                    <span class="w-9 h-9 rounded-lg bg-sky-50 flex items-center justify-center shrink-0">
                                        <img src="{{ $itemIcon($p['id']) }}" alt="" class="w-7 h-7 object-contain" onerror="this.onerror=null; this.src='{{ $mascot }}'">
                                    </span>
                                    <span class="flex-1 min-w-0 text-xs font-semibold text-slate-800 truncate">{{ $p['name'] }}</span>
                                    <span class="font-mono text-xs font-bold text-blue-600 shrink-0">&times;{{ $p['qty'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <button type="button" @click="openRegModal = true" class="landverse-btn-pink w-full h-12 mt-3 rounded-xl font-black text-xs uppercase tracking-wider">
                            Pre-Register to Claim All
                        </button>
                    </div>
                </div>
            </section>

            {{-- ── Classes ── --}}
            <section id="classes" class="lv-panel p-5 sm:p-7 reveal">
                <div class="text-center space-y-2 mb-6">
                    <span class="lv-tag"><i data-lucide="swords" class="w-3.5 h-3.5"></i>Classes</span>
                    <h2 class="font-cinzel font-black text-2xl sm:text-3xl text-slate-900">Character Classes</h2>
                    <p class="text-sm text-slate-500 max-w-lg mx-auto">Choose your combat discipline and forge unforgettable memories across Rune-Midgard.</p>
                </div>
                @php
                    $classes = [
                        ['img' => 'lord_knight.png',    'bg' => 'from-red-50',     'pill' => 'bg-red-100 text-red-700',         'tag' => 'Melee Vanguard',     'name' => 'Swordman / Knight',     'desc' => 'Resilient frontline warrior wielding two-handed blades and spears.'],
                        ['img' => 'sniper.png',         'bg' => 'from-emerald-50', 'pill' => 'bg-emerald-100 text-emerald-700', 'tag' => 'Ranged DPS',         'name' => 'Archer / Hunter',       'desc' => 'Long-range precision, tactical traps and loyal falcon strikes.'],
                        ['img' => 'high_wizard.png',    'bg' => 'from-indigo-50',  'pill' => 'bg-indigo-100 text-indigo-700',   'tag' => 'Elemental AoE',      'name' => 'Magician / Wizard',     'desc' => 'Storms of fire, frost and lightning that sweep the battlefield.'],
                        ['img' => 'high_priest.png',    'bg' => 'from-sky-50',     'pill' => 'bg-sky-100 text-sky-700',         'tag' => 'Healer & Support',   'name' => 'Acolyte / Priest',      'desc' => 'Holy blessings, resurrection and sanctuary for the party.'],
                        ['img' => 'assassin_cross.png', 'bg' => 'from-purple-50',  'pill' => 'bg-purple-100 text-purple-700',   'tag' => 'Stealth & Critical', 'name' => 'Thief / Assassin',      'desc' => 'Shadow striker with rapid dual-blade criticals and poison.'],
                        ['img' => 'whitesmith.png',     'bg' => 'from-amber-50',   'pill' => 'bg-amber-100 text-amber-700',     'tag' => 'Commerce & Forge',   'name' => 'Merchant / Blacksmith', 'desc' => 'Weaponsmith and trade tycoon who crushes foes with the cart.'],
                    ];
                @endphp
                <div class="grid grid-cols-2 @xl:grid-cols-3 gap-3 sm:gap-4">
                    @foreach($classes as $i => $cls)
                        <article class="lv-card-interactive group rounded-2xl border border-slate-100 bg-gradient-to-b {{ $cls['bg'] }} to-white p-4 text-center reveal" style="--reveal-delay: {{ $i * 50 }}ms">
                            <div class="h-24 flex items-end justify-center">
                                <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/' . $cls['img']]) }}" alt="{{ $cls['name'] }}"
                                     class="max-h-24 object-contain drop-shadow-md transition-transform duration-500 group-hover:-translate-y-1 group-hover:scale-105">
                            </div>
                            <span class="mt-3 inline-block px-2 py-0.5 rounded-full {{ $cls['pill'] }} text-[10px] font-bold uppercase tracking-wider">{{ $cls['tag'] }}</span>
                            <h3 class="mt-1.5 font-cinzel font-black text-sm sm:text-[15px] text-slate-900">{{ $cls['name'] }}</h3>
                            <p class="mt-1 text-[11px] sm:text-xs text-slate-500 leading-relaxed line-clamp-3">{{ $cls['desc'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- ── Guilds ── --}}
            @if($campaign->guild_enabled)
            <section id="guilds" class="lv-panel overflow-hidden reveal">
                <div class="relative h-36 sm:h-40">
                    <img src="{{ $guildBg }}" alt="" class="absolute inset-0 w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#10245A]/90 via-[#10245A]/60 to-transparent"></div>
                    <div class="relative h-full px-5 sm:px-7 flex flex-col justify-center gap-2 text-white">
                        <span class="lv-tag self-start !bg-white/15 !shadow-none backdrop-blur"><i data-lucide="flag" class="w-3.5 h-3.5"></i>Assemble Before Launch</span>
                        <h2 class="font-cinzel font-black text-2xl sm:text-3xl leading-tight">Guild Recruitment & Rankings</h2>
                        <p class="text-xs sm:text-sm text-blue-100 max-w-md">Rally your comrades for War of Emperium and lock in founder guild rewards.</p>
                    </div>
                </div>

                <div class="p-5 sm:p-7 grid grid-cols-1 @2xl:grid-cols-5 gap-4">
                    <div class="@2xl:col-span-2 lv-inset p-5 flex flex-col">
                        <span class="w-11 h-11 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-md"><i data-lucide="crown" class="w-5 h-5"></i></span>
                        <h3 class="mt-3 font-cinzel font-black text-lg text-slate-900">Form an Alliance</h3>
                        <p class="mt-1 text-xs text-slate-600 leading-relaxed flex-1">Guild Masters get verified leader status, a recruitment invite link, and founder rewards for every approved member.</p>
                        <button type="button" @click="openGuildModal = true" class="landverse-btn-blue w-full h-11 mt-4 rounded-xl font-bold text-xs uppercase tracking-wider">
                            Become a Guild Master
                        </button>
                    </div>

                    <div class="@2xl:col-span-3 flex flex-col min-h-[16rem]">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                            <div>
                                <h3 class="font-bold text-sm text-slate-900">Approved Guilds</h3>
                                <span class="text-[11px] text-slate-400">{{ $approvedGuilds->count() }} recruiting now</span>
                            </div>
                            <label class="relative w-full sm:w-52">
                                <span class="sr-only">Search guilds</span>
                                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                <input type="text" x-model="guildSearch" placeholder="Search guild or leader"
                                       class="w-full h-10 pl-8 pr-3 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none">
                            </label>
                        </div>

                        @if($approvedGuilds->isEmpty())
                            <div class="flex-1 rounded-2xl border border-dashed border-slate-200 flex flex-col items-center justify-center text-center p-6 text-slate-400">
                                <i data-lucide="shield" class="w-9 h-9 text-slate-300"></i>
                                <p class="mt-2 text-xs font-semibold">No guilds approved yet. Be the first to establish your clan!</p>
                            </div>
                        @else
                            <ul class="space-y-2 max-h-72 overflow-y-auto pr-1">
                                @foreach($approvedGuilds as $g)
                                    <li x-show="!guildSearch || '{{ strtolower(addslashes($g->name . ' ' . $g->leader_name)) }}'.includes(guildSearch.toLowerCase())"
                                        class="flex items-center gap-3 p-3 rounded-xl bg-white border border-slate-100 hover:border-blue-200 transition-colors">
                                        <span class="w-10 h-10 rounded-xl bg-sky-50 border border-sky-100 flex items-center justify-center overflow-hidden shrink-0">
                                            @if($g->emblem_url)
                                                <img src="{{ $g->emblem_url }}" alt="" class="w-6 h-6 object-contain">
                                            @else
                                                <i data-lucide="shield" class="w-5 h-5 text-blue-600"></i>
                                            @endif
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <strong class="block text-xs font-bold text-slate-900 truncate">{{ $g->name }}</strong>
                                            <span class="block text-[11px] text-slate-500 truncate">{{ $g->leader_name }} &middot; {{ $g->guild_type }}</span>
                                        </span>
                                        <span class="text-[11px] font-mono font-bold text-blue-700 bg-blue-50 px-2 py-1 rounded-md shrink-0">{{ $g->approved_memberships_count }}/{{ $g->expected_members }}</span>
                                        <form method="POST" action="{{ route('pre-register.guild.join', $g) }}" class="shrink-0">
                                            @csrf
                                            <button type="submit" class="h-8 px-3.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors">Join</button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </section>
            @endif

            {{-- ── Early Bird & status lookup ── --}}
            @if($campaign->early_bird_enabled || $campaign->referral_enabled)
            <section id="early-bird" class="lv-panel overflow-hidden reveal">
                <div class="relative h-36 sm:h-40">
                    <img src="{{ $earlyBirdBg }}" alt="" class="absolute inset-0 w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#7C2D12]/85 via-[#9A3412]/55 to-transparent"></div>
                    <div class="relative h-full px-5 sm:px-7 flex flex-col justify-center gap-2 text-white">
                        <span class="lv-tag self-start !bg-white/15 !shadow-none backdrop-blur"><i data-lucide="crown" class="w-3.5 h-3.5"></i>Limited Slots</span>
                        <h2 class="font-cinzel font-black text-2xl sm:text-3xl leading-tight">Early Bird Founder Packs</h2>
                        <p class="text-xs sm:text-sm text-orange-100 max-w-md">The first adventurers to register claim exclusive founder rewards.</p>
                    </div>
                </div>

                <div class="p-5 sm:p-7 grid grid-cols-1 @2xl:grid-cols-5 gap-4">
                    <div class="@2xl:col-span-3 flex flex-col gap-3">
                        @if($campaign->earlyBirdTiers->isEmpty())
                            <div class="lv-inset p-5 text-center">
                                <p class="text-sm font-bold text-slate-800">Early Bird founder bonuses are active!</p>
                                <p class="mt-1 text-xs text-slate-500">First-wave registrants get priority launch access and founder titles.</p>
                            </div>
                        @else
                            @foreach($campaign->earlyBirdTiers as $tier)
                                @php
                                    $claimed = (int) ($tier->qualified_claims_count ?? 0);
                                    $max = max(1, (int) $tier->max_slots);
                                    $pct = min(100, round(($claimed / $max) * 100));
                                    $left = max(0, $max - $claimed);
                                @endphp
                                <div class="p-4 rounded-xl bg-white border border-slate-100">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <strong class="block font-cinzel font-black text-sm text-slate-900">{{ $tier->name }}</strong>
                                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $tier->description ?: 'Exclusive early registration reward crate.' }}</p>
                                        </div>
                                        <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-md {{ $left > 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $left > 0 ? $left . ' left' : 'Full' }}
                                        </span>
                                    </div>
                                    <div class="mt-3 flex items-center gap-3">
                                        <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-orange-500" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <span class="text-[10px] font-mono font-bold text-slate-500">{{ $claimed }}/{{ $max }}</span>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                        <button type="button" @click="openRegModal = true" class="landverse-btn-blue w-full h-11 rounded-xl font-bold text-xs uppercase tracking-wider mt-auto">
                            Claim Your Founder Slot
                        </button>
                    </div>

                    <div class="@2xl:col-span-2 lv-inset p-5 flex flex-col gap-3">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Check Status</span>
                            <h3 class="font-cinzel font-black text-lg text-slate-900">Already Pre-Registered?</h3>
                        </div>

                        <template x-if="hasReg">
                            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2 text-xs">
                                <div class="flex justify-between gap-2"><span class="text-slate-500">Username</span><strong class="text-slate-900 truncate" x-text="regUser"></strong></div>
                                <div class="flex justify-between gap-2"><span class="text-slate-500">Code</span><strong class="font-mono text-blue-700" x-text="regCode"></strong></div>
                                <div class="flex justify-between gap-2"><span class="text-slate-500">Queue</span><strong class="font-mono text-emerald-700" x-text="'#' + regSeq"></strong></div>
                                <template x-if="refUrl">
                                    <div class="pt-2 border-t border-emerald-200/70 flex gap-1.5">
                                        <input type="text" readonly :value="refUrl" aria-label="Referral link" class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg bg-white border border-emerald-200 text-[10px] font-mono text-slate-700">
                                        <button type="button" @click="navigator.clipboard.writeText(refUrl)" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition-colors">Copy</button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <form method="POST" action="{{ route('pre-register.lookup', ['slug' => $campaign->slug]) }}" class="space-y-2.5 mt-auto">
                            @csrf
                            <p class="text-xs text-slate-500">Enter your registration email or code to see your status and invite link.</p>
                            <label class="sr-only" for="lv-lookup">Email or registration code</label>
                            <input id="lv-lookup" type="text" name="identifier" required placeholder="Email or registration code"
                                   class="w-full h-11 px-3.5 rounded-xl bg-white border border-slate-200 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none">
                            <button type="submit" class="w-full h-11 rounded-xl bg-[#10245A] hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider transition-colors">
                                Check Status
                            </button>
                        </form>
                    </div>
                </div>
            </section>
            @endif

            {{-- ── FAQ ── --}}
            @php
                $faqs = $campaign->faqs->where('is_published', true)->values();
                if ($faqs->isEmpty()) {
                    $faqs = collect([
                        (object) ['id' => 1, 'question' => 'What is pre-registration and why should I register early?', 'answer' => 'Pre-registration lets you reserve your adventurer name, unlock milestone reward crates, secure limited Early Bird founder packs, and set up your guild before the server launches.'],
                        (object) ['id' => 2, 'question' => 'Is pre-registration free?', 'answer' => 'Yes, it is completely free. Sign up with your username and email to join the launch queue.'],
                        (object) ['id' => 3, 'question' => 'How do I claim my rewards at launch?', 'answer' => 'When the server opens, log in to your account and open your Escrow Inbox. From there, send rewards to your Kafra Storage or character inventory.'],
                        (object) ['id' => 4, 'question' => 'Can I register my guild before launch?', 'answer' => 'Yes. Guild Masters can submit a guild registration. Once approved, you get a recruitment invite link and members can join right away.'],
                    ]);
                }
            @endphp
            <section id="faq" class="lv-panel p-5 sm:p-7 reveal">
                <div class="text-center space-y-2 mb-6">
                    <span class="lv-tag"><i data-lucide="help-circle" class="w-3.5 h-3.5"></i>FAQ</span>
                    <h2 class="font-cinzel font-black text-2xl sm:text-3xl text-slate-900">Frequently Asked Questions</h2>
                </div>
                <div class="grid grid-cols-1 @2xl:grid-cols-[14rem_1fr] gap-5 items-start">
                    <div class="rounded-2xl overflow-hidden border border-sky-100 bg-white">
                        <img src="{{ $faqBg }}" alt="" class="w-full h-40 @2xl:h-48 object-cover">
                        <div class="p-4 text-center">
                            <h3 class="font-cinzel font-black text-sm text-slate-900">Need more help?</h3>
                            <p class="mt-1 text-xs text-slate-500">Our Game Masters are ready to help before launch.</p>
                            <a href="{{ route('portal.home') }}" class="lv-btn-ghost mt-3 w-full h-10 rounded-xl text-xs font-bold">
                                <i data-lucide="life-buoy" class="w-4 h-4 text-blue-600"></i> Visit Help Center
                            </a>
                        </div>
                    </div>

                    <div class="space-y-2.5" x-data="{ openFaq: @js($faqs->first()?->id) }">
                        @foreach($faqs as $f)
                            <div class="rounded-xl bg-white border transition-colors" :class="openFaq === {{ (int) $f->id }} ? 'border-blue-200 shadow-sm' : 'border-slate-100'">
                                <button type="button" @click="openFaq = (openFaq === {{ (int) $f->id }} ? null : {{ (int) $f->id }})"
                                        :aria-expanded="(openFaq === {{ (int) $f->id }}).toString()"
                                        class="w-full px-4 sm:px-5 py-4 text-left text-sm font-bold text-slate-800 flex items-center justify-between gap-4 hover:text-blue-700 transition-colors">
                                    <span>{{ $f->question }}</span>
                                    <span class="w-7 h-7 rounded-full bg-slate-50 flex items-center justify-center shrink-0 transition-transform duration-300" :class="openFaq === {{ (int) $f->id }} && 'rotate-180 bg-blue-50 text-blue-600'">
                                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                                    </span>
                                </button>
                                <div x-show="openFaq === {{ (int) $f->id }}" x-cloak
                                     x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                                     class="px-4 sm:px-5 pb-4 -mt-1 text-sm text-slate-600 leading-relaxed">
                                    {{ $f->answer }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

        </div>

        <!-- Right rail -->
        <aside class="lv-right" aria-label="Founder packs and community">
            <div class="lv-rail space-y-3.5">
                @if($campaign->early_bird_enabled)
                    <div class="lv-panel overflow-hidden reveal">
                        <div class="relative h-28">
                            <img src="{{ $earlyBirdBg }}" alt="" class="absolute inset-0 w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-white via-white/30 to-transparent"></div>
                            <span class="lv-tag absolute top-3 left-3"><i data-lucide="crown" class="w-3.5 h-3.5"></i>Founder Packs</span>
                        </div>
                        <div class="p-5 pt-2 text-center">
                            @if($firstTier)
                                @php
                                    $ftClaimed = (int) ($firstTier->qualified_claims_count ?? 0);
                                    $ftMax = max(1, (int) $firstTier->max_slots);
                                @endphp
                                <p class="font-cinzel font-black text-sm text-slate-900">{{ $firstTier->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ max(0, $ftMax - $ftClaimed) }} of {{ $ftMax }} slots left</p>
                                <div class="mt-2.5 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-orange-500" style="width: {{ min(100, round($ftClaimed / $ftMax * 100)) }}%"></div>
                                </div>
                            @else
                                <p class="text-xs text-slate-500 leading-relaxed">Register early to secure limited founder rewards before launch.</p>
                            @endif
                            <a href="#early-bird" class="landverse-btn-blue w-full h-10 mt-4 rounded-xl font-bold text-xs uppercase tracking-wider">View Founder Packs</a>
                        </div>
                    </div>
                @endif

                <div class="lv-panel p-5 reveal" style="--reveal-delay: 80ms">
                    <h3 class="text-center text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">Community</h3>
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        <a href="{{ route('portal.home') }}" class="flex flex-col items-center gap-1 py-2.5 rounded-xl bg-sky-50 hover:bg-blue-100 text-blue-700 text-[10px] font-bold transition-colors" title="Official Website">
                            <i data-lucide="globe" class="w-4 h-4"></i>Website
                        </a>
                        @if(config('aether.community.discord'))
                            <a href="{{ config('aether.community.discord') }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-1 py-2.5 rounded-xl bg-sky-50 hover:bg-blue-100 text-blue-700 text-[10px] font-bold transition-colors" title="Discord">
                                <i data-lucide="message-circle" class="w-4 h-4"></i>Discord
                            </a>
                        @else
                            <a href="#guilds" class="flex flex-col items-center gap-1 py-2.5 rounded-xl bg-sky-50 hover:bg-blue-100 text-blue-700 text-[10px] font-bold transition-colors">
                                <i data-lucide="users" class="w-4 h-4"></i>Guilds
                            </a>
                        @endif
                        <a href="#faq" class="flex flex-col items-center gap-1 py-2.5 rounded-xl bg-sky-50 hover:bg-blue-100 text-blue-700 text-[10px] font-bold transition-colors">
                            <i data-lucide="help-circle" class="w-4 h-4"></i>FAQ
                        </a>
                    </div>
                </div>
            </div>
        </aside>

    </div>
</div>
@endsection
