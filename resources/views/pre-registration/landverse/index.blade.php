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

    // Section Background Images & Optional Character Art (Admin configurable with /themes/pre-register fallback)
    $heroBg       = $campaign->sectionImage('hero', 'image_url') ?: asset('themes/pre-register/image-0.jpg');
    $heroChar     = $campaign->sectionImage('hero', 'char_url');
    $milestoneBg  = $campaign->sectionImage('milestones', 'image_url') ?: asset('themes/pre-register/image-1.jpg');
    $milestoneChar = $campaign->sectionImage('milestones', 'char_url');
    $guildBg      = $campaign->sectionImage('guilds', 'image_url') ?: asset('themes/pre-register/image-2.jpg');
    $earlyBirdBg  = $campaign->sectionImage('early_bird', 'image_url') ?: asset('themes/pre-register/image-3.jpg');
    $faqBg        = $campaign->sectionImage('faq', 'image_url') ?: asset('themes/pre-register/image-4.jpg');

    $milestones = $campaign->milestones->where('is_enabled', true);
    $maxTarget = max(1, $milestones->max('target_count') ?: 1000);
@endphp

<!-- SECTION 1: FULL-BLEED HERO WITH DIRECTIONAL LIGHT CLOUD VEIL -->
<section id="hero" class="prereg-section relative flex items-center overflow-hidden bg-[#EFF6FF]">
    <!-- Full-Bleed Hero Background Art -->
    <img src="{{ $heroBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none">

    <!-- Soft Celestial Light Wash: Crisp readability on left while letting hero illustration shine on right -->
    <div class="absolute inset-0 bg-gradient-to-r from-[#EFF6FF]/95 via-[#EFF6FF]/85 lg:via-[#EFF6FF]/75 to-[#EFF6FF]/20 pointer-events-none"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#EFF6FF] via-transparent to-white/40 pointer-events-none"></div>

    <div class="w-full max-w-6xl mx-auto px-4 sm:px-6 relative z-10 py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            
            <!-- Left Column: Headlines, Compact Countdown Bar & Action Buttons -->
            <div class="lg:col-span-7 space-y-5 text-left">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/90 backdrop-blur-sm border border-sky-200 text-blue-700 text-[11px] font-bold uppercase tracking-wider shadow-sm">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span>Official Pre-Registration Launch</span>
                    </div>

                    <h1 class="font-cinzel text-4xl sm:text-5xl lg:text-6xl font-black text-slate-900 tracking-tight leading-none drop-shadow-[0_2px_10px_rgba(255,255,255,0.9)]">
                        {{ $serverName }}
                    </h1>
                    <p class="text-lg sm:text-2xl font-extrabold text-blue-700 font-cinzel drop-shadow-[0_1px_6px_rgba(255,255,255,0.9)]">
                        See You in Grand Launch Soon!
                    </p>
                </div>

                <p class="text-slate-700 text-sm sm:text-base leading-relaxed max-w-xl font-medium">
                    {{ $campaign->description ?: 'Reserve your adventurer name, form your guild before launch, unlock server-wide milestone rewards, and claim limited Early Bird founder packs!' }}
                </p>

                <!-- Sleek Unified Countdown Bar -->
                <div>
                    <div class="inline-flex items-center divide-x divide-sky-200/80 bg-white/90 backdrop-blur-md border border-sky-200 rounded-2xl shadow-lg px-2 py-2.5">
                        <div class="px-3.5 sm:px-5 text-center">
                            <span class="text-xl sm:text-2xl font-black font-mono text-slate-900 block leading-none" x-text="days">00</span>
                            <span class="text-[9px] sm:text-[10px] font-bold text-slate-500 uppercase tracking-wider block mt-1">Days</span>
                        </div>
                        <div class="px-3.5 sm:px-5 text-center">
                            <span class="text-xl sm:text-2xl font-black font-mono text-slate-900 block leading-none" x-text="hours">00</span>
                            <span class="text-[9px] sm:text-[10px] font-bold text-slate-500 uppercase tracking-wider block mt-1">Hours</span>
                        </div>
                        <div class="px-3.5 sm:px-5 text-center">
                            <span class="text-xl sm:text-2xl font-black font-mono text-slate-900 block leading-none" x-text="mins">00</span>
                            <span class="text-[9px] sm:text-[10px] font-bold text-slate-500 uppercase tracking-wider block mt-1">Mins</span>
                        </div>
                        <div class="px-3.5 sm:px-5 text-center">
                            <span class="text-xl sm:text-2xl font-black font-mono text-blue-600 block leading-none" x-text="secs">00</span>
                            <span class="text-[9px] sm:text-[10px] font-bold text-slate-500 uppercase tracking-wider block mt-1">Secs</span>
                        </div>
                    </div>
                </div>

                <!-- Primary Action Buttons -->
                <div class="flex flex-wrap items-center gap-3.5">
                    <button type="button" @click="openRegModal = true"
                            class="landverse-btn-blue font-cinzel font-black text-xs sm:text-sm uppercase tracking-wider px-7 sm:px-9 py-3.5 rounded-xl inline-flex items-center gap-2.5 cursor-pointer">
                        <span>Pre-Register Now</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>

                    @if($campaign->guild_enabled)
                        <button type="button" @click="openGuildModal = true"
                                class="px-6 py-3.5 rounded-xl bg-white/95 hover:bg-white border border-sky-200 hover:border-blue-500 text-slate-800 hover:text-blue-700 font-cinzel font-bold text-xs sm:text-sm uppercase tracking-wider transition-all shadow-md cursor-pointer">
                            Guild Recruitment
                        </button>
                    @endif
                </div>
            </div>

            <!-- Right Column: Optional Custom Character Art Cutout + Live Novice Badge -->
            <div class="lg:col-span-5 flex flex-col items-center lg:items-end justify-center relative gap-4">
                @if($heroChar)
                    <img src="{{ $heroChar }}" alt="Hero Character" class="max-h-72 sm:max-h-80 object-contain drop-shadow-2xl">
                @endif

                <!-- Live Novice Counter Widget -->
                <div class="bg-white/92 backdrop-blur-md border border-sky-200 rounded-2xl p-4 shadow-xl flex items-center gap-4 w-full max-w-xs">
                    <div class="w-12 h-12 rounded-xl bg-sky-100 flex items-center justify-center shrink-0">
                        <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}" alt="" class="w-9 h-9 object-contain landverse-float">
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 block">Adventurers Joined</span>
                        <div class="text-2xl font-black font-cinzel text-slate-900 leading-tight" x-text="formatNum(displayCount)">
                            {{ number_format($eligibleCount) }}
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold uppercase shrink-0">Live</span>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- FLOATING / STICKY CENTER PILL SUB-NAV -->
<div class="fixed bottom-6 inset-x-0 z-30 px-4 pointer-events-none">
    <div class="max-w-4xl mx-auto flex justify-center pointer-events-auto">
        <nav class="landverse-subnav rounded-full px-3 sm:px-6 py-1.5 flex flex-wrap items-center justify-center gap-1 sm:gap-4">
            <a href="#milestones" class="text-[11px] sm:text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors uppercase tracking-wider px-2.5 py-1.5">
                Milestones
            </a>
            <a href="#news" class="hidden sm:inline-block text-[11px] sm:text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors uppercase tracking-wider px-2.5 py-1.5">
                Perks
            </a>
            <a href="#classes" class="text-[11px] sm:text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors uppercase tracking-wider px-2.5 py-1.5">
                Classes
            </a>

            <!-- Centerpiece Pink Poring CTA -->
            <button type="button" @click="openRegModal = true"
                    class="landverse-btn-pink px-4 sm:px-6 py-2 rounded-full font-cinzel font-black text-[11px] sm:text-xs uppercase tracking-wider inline-flex items-center gap-2 cursor-pointer shrink-0">
                <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}" alt="" class="w-5 h-5 object-contain landverse-float shrink-0">
                <span class="whitespace-nowrap">Pre-Register</span>
            </button>

            @if($campaign->guild_enabled)
                <a href="#guilds" class="text-[11px] sm:text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors uppercase tracking-wider px-2.5 py-1.5">
                    Guilds
                </a>
            @endif
            @if($campaign->early_bird_enabled)
                <a href="#early-bird" class="hidden md:inline-block text-[11px] sm:text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors uppercase tracking-wider px-2.5 py-1.5">
                    Early Bird
                </a>
            @endif
            <a href="#faq" class="text-[11px] sm:text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors uppercase tracking-wider px-2.5 py-1.5">
                FAQ
            </a>
        </nav>
    </div>
</div>

<!-- SECTION 2: MILESTONES ("All Adventurers to Midgard!" WITH FULL BACKGROUND ART) -->
@if($campaign->milestone_enabled)
<section id="milestones" class="prereg-section relative flex items-center overflow-hidden bg-[#EFF6FF]">
    <!-- Section Background Art -->
    <img src="{{ $milestoneBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none">
    <!-- Light Celestial Veil so landscape art gently shines through -->
    <div class="absolute inset-0 bg-gradient-to-b from-[#EFF6FF]/90 via-[#EFF6FF]/70 to-[#EFF6FF]/90 pointer-events-none"></div>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 relative z-10 w-full py-16 space-y-8">
        
        <!-- Header Row with Optional Seal / Art -->
        <div class="flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="text-center md:text-left space-y-2 max-w-2xl">
                <span class="px-3.5 py-1 rounded-full bg-white/90 border border-sky-200 text-blue-700 text-[11px] font-bold uppercase tracking-wider inline-block shadow-sm">
                    Server-Wide Milestones
                </span>
                <h2 class="font-cinzel text-3xl sm:text-4xl font-black text-slate-900">All Adventurers to Midgard!</h2>
                <p class="text-slate-700 text-xs sm:text-sm font-medium">
                    Unlock progressive launch crates together. Every eligible registration advances the community bar!
                </p>
            </div>

            <div class="flex items-center gap-4 bg-white/92 backdrop-blur-md border border-sky-200 rounded-2xl px-6 py-3.5 shadow-lg shrink-0">
                @if($milestoneChar)
                    <img src="{{ $milestoneChar }}" alt="" class="w-12 h-12 object-contain shrink-0">
                @endif
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Progress</span>
                    <div class="flex items-baseline gap-1.5">
                        <strong class="text-2xl sm:text-3xl font-black font-cinzel text-blue-600" x-text="formatNum(displayCount)">{{ number_format($eligibleCount) }}</strong>
                        <span class="text-xs font-bold text-slate-400">/ {{ number_format($maxTarget) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Milestones Track Grid -->
        <div class="bg-white/88 backdrop-blur-md border border-sky-200/80 rounded-3xl p-6 sm:p-8 shadow-xl space-y-6">
            @php
                $displayMilestones = $milestones->take(4);
                if ($displayMilestones->isEmpty()) {
                    $displayMilestones = collect([
                        (object)['target_count' => 100, 'title' => '100 Adventurers Pack', 'rewards' => [['item_id' => 501]]],
                        (object)['target_count' => 250, 'title' => '250 Adventurers Pack', 'rewards' => [['item_id' => 502]]],
                        (object)['target_count' => 500, 'title' => '500 Adventurers Pack', 'rewards' => [['item_id' => 12622]]],
                        (object)['target_count' => 1000, 'title' => '1,000 Adventurers Pack', 'rewards' => [['item_id' => 5055]]],
                    ]);
                }
            @endphp

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                @foreach($displayMilestones as $m)
                    @php
                        $isAchieved = $eligibleCount >= $m->target_count;
                        $rItem = $m->rewards[0] ?? null;
                    @endphp
                    <div class="flex flex-col items-center text-center p-4 sm:p-5 rounded-2xl bg-gradient-to-b from-white to-sky-50/70 border {{ $isAchieved ? 'border-emerald-300 shadow-md' : 'border-sky-100' }} hover:border-blue-400 transition-all space-y-3">
                        <div class="w-16 h-16 rounded-full flex items-center justify-center bg-white shadow-md border-2 {{ $isAchieved ? 'border-emerald-500' : 'border-sky-200' }}">
                            @if(!empty($rItem['item_id']))
                                <img src="https://static.divine-pride.net/images/items/item/{{ $rItem['item_id'] }}.png" alt="" class="w-9 h-9 object-contain"
                                     onerror="this.onerror=null; this.src='{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}'">
                            @else
                                <i data-lucide="gift" class="w-7 h-7 text-amber-500"></i>
                            @endif
                        </div>

                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $isAchieved ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $isAchieved ? 'Achieved' : 'Not Achieved' }}
                        </span>

                        <div>
                            <div class="text-base font-black font-cinzel text-slate-900">{{ number_format($m->target_count) }}</div>
                            <div class="text-[11px] font-medium text-slate-500 mt-0.5 line-clamp-1">{{ $m->title }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Illuminated Progress Bar -->
            <div>
                <div class="h-3 rounded-full bg-slate-100 border border-slate-200 overflow-hidden p-0.5">
                    <div class="h-full rounded-full bg-gradient-to-r from-blue-600 via-sky-500 to-emerald-400 transition-all duration-700"
                         :style="'width:' + Math.min(100, Math.round((eligibleCount / {{ $maxTarget }}) * 100)) + '%'"></div>
                </div>
            </div>
        </div>

    </div>
</section>
@endif

<!-- SECTION 3: TRADING ROADMAP & LAUNCH PERKS (Distinct Asymmetric Split) -->
<section id="news" class="prereg-section bg-white overflow-hidden flex items-center">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 w-full">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            
            <!-- Left (7 cols): Visual Feature Showcase -->
            <div class="lg:col-span-7 landverse-card overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="relative h-52 sm:h-60 overflow-hidden">
                        <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/promo_banner_clean.jpg']) }}"
                             alt="Grand Opening Roadmap"
                             class="w-full h-full object-cover object-center">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-slate-900/20 to-transparent flex items-end p-6">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-600 text-white text-[10px] font-bold uppercase tracking-wider inline-block mb-1.5">
                                    Escrow & Trading Hub
                                </span>
                                <h3 class="font-cinzel text-xl sm:text-2xl font-black text-white leading-tight">
                                    In-Game Trading & Secure Item Delivery
                                </h3>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="flex items-start gap-3 p-3 rounded-xl bg-sky-50/70 border border-sky-100">
                            <i data-lucide="package" class="w-5 h-5 text-blue-600 shrink-0 mt-0.5"></i>
                            <div>
                                <strong class="text-slate-900 block font-bold">Instant Escrow Claims</strong>
                                <span class="text-slate-500">Transfer rewards straight to Kafra Storage or Character Inventory.</span>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 rounded-xl bg-sky-50/70 border border-sky-100">
                            <i data-lucide="shield-check" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
                            <div>
                                <strong class="text-slate-900 block font-bold">Classic rAthena Core</strong>
                                <span class="text-slate-500">Balanced mechanics, competitive WoE sieges, and smooth gameplay.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between text-xs">
                    <a href="{{ route('portal.home') }}" class="inline-flex items-center gap-1.5 font-bold uppercase tracking-wider text-blue-600 hover:text-blue-800">
                        <span>Explore Main Website</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                    <span class="text-slate-400 font-medium">Grand Opening {{ date('Y') }}</span>
                </div>
            </div>

            <!-- Right (5 cols): Pre-Registration Perks Checklist -->
            <div class="lg:col-span-5 landverse-card p-6 flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h4 class="font-cinzel font-black text-lg text-slate-900 leading-none">Pre-Registration Perks</h4>
                            <span class="text-[11px] text-slate-400">Guaranteed launch starter bundle</span>
                        </div>
                        <i data-lucide="award" class="w-5 h-5 text-amber-500"></i>
                    </div>
                    
                    <div class="space-y-2.5 text-xs">
                        @php
                            $perks = [
                                ['id' => 501,   'name' => '[Event] Small Life Potion',       'qty' => 'x 10'],
                                ['id' => 502,   'name' => '[Event] Medium Life Potion',      'qty' => 'x 10'],
                                ['id' => 12622, 'name' => 'Boarding Halter Box (15 Days)',   'qty' => 'x 1'],
                                ['id' => 674,   'name' => 'Classic Adventure Coin',          'qty' => 'x 5'],
                                ['id' => 14533, 'name' => '[Event] Almighty Buff Scroll',    'qty' => 'x 5'],
                            ];
                        @endphp
                        @foreach($perks as $p)
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50/90 border border-slate-100">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="https://static.divine-pride.net/images/items/item/{{ $p['id'] }}.png" alt="" class="w-7 h-7 object-contain shrink-0"
                                         onerror="this.onerror=null; this.src='{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}'">
                                    <span class="font-semibold text-slate-800 truncate">{{ $p['name'] }}</span>
                                </div>
                                <span class="font-mono font-bold text-blue-600 shrink-0 ml-2">{{ $p['qty'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="button" @click="openRegModal = true"
                        class="w-full py-3.5 rounded-xl landverse-btn-pink font-cinzel font-black uppercase tracking-wider text-xs shadow-md cursor-pointer mt-5">
                    Pre-Register to Claim All
                </button>
            </div>

        </div>
    </div>
</section>

<!-- SECTION 4: CHARACTER CLASSES (Aligned 6-Card Grid with Class Sprites) -->
<section id="classes" class="prereg-section bg-gradient-to-b from-[#F0F7FF] to-white overflow-hidden flex items-center">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 lg:py-8 w-full space-y-10 lg:space-y-6">
        
        <div class="text-center space-y-2">
            <span class="px-3.5 py-1 rounded-full bg-blue-100 text-blue-700 text-[11px] font-bold uppercase tracking-wider inline-block">
                Hero Specializations
            </span>
            <h2 class="font-cinzel text-3xl sm:text-4xl font-black text-slate-900">Character Classes</h2>
            <p class="text-slate-500 text-xs sm:text-sm max-w-xl mx-auto">
                Choose your combat discipline and forge unforgettable memories across Rune-Midgard.
            </p>
        </div>

        @php
            $classes = [
                ['img' => 'lord_knight.png',    'bg' => 'bg-red-50',     'pill' => 'bg-red-100 text-red-700',       'tag' => 'Melee Vanguard',    'name' => 'Swordman / Knight',     'desc' => 'Resilient frontline warrior with high vitality, wielding two-handed blades and spears.'],
                ['img' => 'sniper.png',         'bg' => 'bg-emerald-50', 'pill' => 'bg-emerald-100 text-emerald-700','tag' => 'Ranged DPS',        'name' => 'Archer / Hunter',       'desc' => 'Master of long-range precision, tactical traps, and loyal falcon strikes.'],
                ['img' => 'high_wizard.png',    'bg' => 'bg-indigo-50',  'pill' => 'bg-indigo-100 text-indigo-700', 'tag' => 'Elemental AoE',     'name' => 'Magician / Wizard',     'desc' => 'Commands elemental storms of Fire, Frost, and Lightning to sweep entire battlefields.'],
                ['img' => 'high_priest.png',    'bg' => 'bg-sky-50',     'pill' => 'bg-sky-100 text-sky-700',       'tag' => 'Healer & Support',  'name' => 'Acolyte / Priest',      'desc' => 'Devoted party guardian dispensing holy blessings, resurrection, and sanctuary wards.'],
                ['img' => 'assassin_cross.png', 'bg' => 'bg-purple-50',  'pill' => 'bg-purple-100 text-purple-700', 'tag' => 'Stealth & Critical','name' => 'Thief / Assassin',      'desc' => 'Elusive shadow striker dealing rapid dual-blade critical bursts and deadly poison.'],
                ['img' => 'whitesmith.png',     'bg' => 'bg-amber-50',   'pill' => 'bg-amber-100 text-amber-700',   'tag' => 'Commerce & Forge',  'name' => 'Merchant / Blacksmith', 'desc' => 'Master weaponsmith and trade tycoon empowering allies and crushing foes with Cart Termination.'],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 items-stretch">
            @foreach($classes as $cls)
                <div class="landverse-card p-6 lg:p-5 flex flex-col items-center text-center justify-between h-full group">
                    <div class="w-full">
                        <div class="h-32 lg:h-24 flex items-center justify-center relative mb-4 lg:mb-3">
                            <div class="w-24 h-24 lg:w-20 lg:h-20 rounded-full {{ $cls['bg'] }} absolute"></div>
                            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/' . $cls['img']]) }}"
                                 alt="{{ $cls['name'] }}"
                                 class="h-28 lg:h-24 object-contain relative z-10 group-hover:scale-110 transition-transform duration-300 drop-shadow-md">
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full {{ $cls['pill'] }} text-[10px] font-bold uppercase tracking-wider inline-block mb-2">{{ $cls['tag'] }}</span>
                        <h4 class="font-cinzel font-black text-base text-slate-900 mb-1.5">{{ $cls['name'] }}</h4>
                        <p class="text-xs text-slate-500 leading-relaxed">{{ $cls['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

    </div>
</section>

<!-- SECTION 5: GUILD RECRUITMENT & RANKINGS (Full Background Art) -->
@if($campaign->guild_enabled)
<section id="guilds" class="prereg-section relative flex items-center overflow-hidden bg-[#EFF6FF]">
    <img src="{{ $guildBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none">
    <div class="absolute inset-0 bg-gradient-to-b from-white/90 via-[#EFF6FF]/80 to-[#EFF6FF]/92 pointer-events-none"></div>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 relative z-10 w-full py-16 space-y-10">
        
        <div class="text-center space-y-2">
            <span class="px-3.5 py-1 rounded-full bg-white/90 border border-sky-200 text-blue-700 text-[11px] font-bold uppercase tracking-wider inline-block shadow-sm">
                Assemble Before Launch
            </span>
            <h2 class="font-cinzel text-3xl sm:text-4xl font-black text-slate-900">Guild Recruitment & Rankings</h2>
            <p class="text-slate-700 text-xs sm:text-sm max-w-xl mx-auto font-medium">
                Rally your comrades for War of Emperium castle sieges and lock in exclusive founder guild banners!
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            
            <!-- Left (5 cols): Form Alliance Card -->
            <div class="lg:col-span-5 landverse-card p-6 sm:p-7 flex flex-col justify-between space-y-5">
                <div class="space-y-4">
                    <div class="rounded-2xl overflow-hidden shadow-sm border border-sky-100">
                        <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/feat_pvp_woe.jpg']) }}"
                             alt="War of Emperium"
                             class="w-full h-40 object-cover object-center">
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                            <i data-lucide="flag" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <strong class="text-base font-cinzel font-black text-slate-900 block leading-tight">Form an Alliance</strong>
                            <span class="text-xs text-slate-500">Pre-register your guild before launch</span>
                        </div>
                    </div>

                    <p class="text-xs text-slate-600 leading-relaxed">
                        Guild Masters gain verified leader status, custom recruitment invite links, and automated founder rewards for every approved member.
                    </p>
                </div>

                <button type="button" @click="openGuildModal = true"
                        class="w-full py-3.5 rounded-xl landverse-btn-blue font-cinzel font-black uppercase tracking-wider text-xs shadow-md cursor-pointer">
                    Become a Guild Master
                </button>
            </div>

            <!-- Right (7 cols): Searchable Guild Rankings -->
            <div class="lg:col-span-7 landverse-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <div>
                            <h4 class="font-cinzel font-black text-base text-slate-900">Approved Clans & Guilds</h4>
                            <span class="text-[11px] text-slate-400">{{ $approvedGuilds->count() }} Verified Guild(s) Recruiting</span>
                        </div>
                        <input type="text" x-model="guildSearch" placeholder="Search guild or leader..."
                               class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:outline-none w-full sm:w-52">
                    </div>

                    @if($approvedGuilds->isEmpty())
                        <div class="text-center py-12 space-y-2 text-slate-400">
                            <i data-lucide="shield" class="w-10 h-10 mx-auto text-slate-300"></i>
                            <p class="text-xs font-semibold">No guilds approved yet. Be the first to establish your clan!</p>
                        </div>
                    @else
                        <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
                            @foreach($approvedGuilds as $g)
                                <div x-show="!guildSearch || '{{ strtolower(addslashes($g->name . ' ' . $g->leader_name)) }}'.includes(guildSearch.toLowerCase())"
                                     class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50/90 border border-slate-200/80 hover:bg-white hover:border-blue-300 transition-all">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0 shadow-sm">
                                            @if($g->emblem_url)
                                                <img src="{{ $g->emblem_url }}" alt="" class="w-6 h-6 object-contain">
                                            @else
                                                <i data-lucide="shield" class="w-5 h-5 text-blue-600"></i>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <strong class="text-xs font-bold text-slate-900 block truncate">{{ $g->name }}</strong>
                                            <span class="text-[10px] text-slate-500 block truncate">Leader: <span class="font-semibold text-slate-700">{{ $g->leader_name }}</span> &bull; {{ $g->guild_type }}</span>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center gap-2.5 shrink-0">
                                        <span class="text-[11px] font-mono font-bold text-blue-700 bg-blue-100/70 px-2.5 py-1 rounded-full">
                                            {{ $g->approved_memberships_count }}/{{ $g->expected_members }}
                                        </span>
                                        
                                        <form method="POST" action="{{ route('pre-register.guild.join', $g) }}">
                                            @csrf
                                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors shadow-sm cursor-pointer">
                                                Join
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

        </div>

    </div>
</section>
@endif

<!-- SECTION 6: EARLY BIRD REWARDS & REGISTRATION LOOKUP (Full Background Art) -->
@if($campaign->early_bird_enabled || $campaign->referral_enabled)
<section id="early-bird" class="prereg-section relative flex items-center overflow-hidden bg-white">
    <img src="{{ $earlyBirdBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none">
    <div class="absolute inset-0 bg-gradient-to-b from-[#EFF6FF]/90 via-white/80 to-[#EFF6FF]/90 pointer-events-none"></div>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 relative z-10 w-full py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            
            <!-- Left (7 cols): Early Bird Tiers -->
            <div class="lg:col-span-7 landverse-card p-6 sm:p-7 flex flex-col justify-between space-y-5">
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-600 block">Limited Slots</span>
                            <h3 class="font-cinzel font-black text-xl text-slate-900">Early Bird Founder Packs</h3>
                        </div>
                        <i data-lucide="crown" class="w-6 h-6 text-amber-500"></i>
                    </div>

                    @if($campaign->earlyBirdTiers->isEmpty())
                        <div class="p-6 rounded-2xl bg-sky-50/70 border border-sky-100 text-center space-y-2">
                            <p class="text-xs font-bold text-slate-700">Early Bird Founder Bonuses Active!</p>
                            <p class="text-[11px] text-slate-500">First wave registrants receive priority launch queue & exclusive account founder titles.</p>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            @foreach($campaign->earlyBirdTiers as $tier)
                                @php
                                    $claimed = (int) ($tier->qualified_claims_count ?? 0);
                                    $max = max(1, (int) $tier->max_slots);
                                    $pct = min(100, round(($claimed / $max) * 100));
                                @endphp
                                <div class="p-4 rounded-2xl bg-slate-50/90 border border-sky-100 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <strong class="text-xs font-cinzel font-bold text-slate-900">{{ $tier->title }}</strong>
                                        <span class="text-[10px] font-mono font-bold text-blue-600">{{ $claimed }}/{{ $max }}</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-slate-200 overflow-hidden">
                                        <div class="h-full bg-gradient-to-r from-amber-400 to-orange-500" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <p class="text-[11px] text-slate-500">{{ $tier->description ?: 'Exclusive early registration reward crate.' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <button type="button" @click="openRegModal = true"
                        class="w-full py-3 rounded-xl landverse-btn-blue font-cinzel font-bold uppercase tracking-wider text-xs cursor-pointer">
                    Claim Your Founder Slot
                </button>
            </div>

            <!-- Right (5 cols): Status Lookup / Referral Code -->
            <div class="lg:col-span-5 landverse-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
                <div class="space-y-4">
                    <div class="pb-3 border-b border-slate-100">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 block">Check Status</span>
                        <h3 class="font-cinzel font-black text-xl text-slate-900">Already Pre-Registered?</h3>
                    </div>

                    <template x-if="hasReg">
                        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-2.5 text-xs">
                            <div class="flex justify-between"><span class="text-slate-500">Username:</span><strong class="text-slate-900" x-text="regUser"></strong></div>
                            <div class="flex justify-between"><span class="text-slate-500">Reg Code:</span><strong class="font-mono text-blue-700" x-text="regCode"></strong></div>
                            <div class="flex justify-between"><span class="text-slate-500">Sequence:</span><strong class="font-mono text-emerald-700" x-text="'#' + regSeq"></strong></div>
                            <template x-if="refUrl">
                                <div class="pt-2 border-t border-emerald-200/70 space-y-1.5">
                                    <span class="text-[11px] font-bold text-emerald-800 block">Referral Link:</span>
                                    <div class="flex gap-1.5">
                                        <input type="text" readonly :value="refUrl" class="flex-1 px-2.5 py-1.5 rounded-lg bg-white border border-emerald-200 text-[10px] font-mono text-slate-700">
                                        <button type="button" @click="navigator.clipboard.writeText(refUrl)" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold text-[11px] cursor-pointer">Copy</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <form method="POST" action="{{ route('pre-register.lookup', ['slug' => $campaign->slug]) }}" class="space-y-3 text-xs">
                        @csrf
                        <p class="text-slate-500">Enter your registration email or code to check your status and get your invite link.</p>
                        <input type="text" name="identifier" required placeholder="Email or Registration Code"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:outline-none">
                        <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 hover:bg-blue-600 text-white font-bold uppercase tracking-wider transition-colors cursor-pointer">
                            Check Status
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>
@endif

<!-- SECTION 7: FAQ ACCORDION (Full Background Art + Guide Portrait) -->
<section id="faq" class="prereg-section relative flex items-center overflow-hidden bg-[#EFF6FF]">
    <img src="{{ $faqBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none">
    <div class="absolute inset-0 bg-gradient-to-b from-[#EFF6FF]/92 via-white/85 to-[#EFF6FF]/95 pointer-events-none"></div>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 relative z-10 w-full py-16 space-y-10">
        
        <div class="text-center space-y-2">
            <span class="px-3.5 py-1 rounded-full bg-white/90 border border-sky-200 text-blue-700 text-[11px] font-bold uppercase tracking-wider inline-block shadow-sm">
                Midgard Knowledge Base
            </span>
            <h2 class="font-cinzel text-3xl sm:text-4xl font-black text-slate-900">Frequently Asked Questions</h2>
            <p class="text-slate-700 text-xs sm:text-sm max-w-xl mx-auto font-medium">
                Everything you need to know about our pre-registration event and server launch.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Left (4 cols): Midgard Guide Card -->
            <div class="lg:col-span-4 landverse-card p-5 text-center space-y-4">
                <div class="rounded-2xl overflow-hidden shadow-sm border border-sky-100 bg-sky-50">
                    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/promo_chronicles_girl.jpg']) }}"
                         alt="Midgard Guide"
                         class="w-full h-56 sm:h-64 object-cover object-top">
                </div>
                
                <div>
                    <h4 class="font-cinzel font-black text-base text-slate-900">Need More Assistance?</h4>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Our Community Game Masters and moderators are ready to assist you before grand opening.
                    </p>
                </div>

                <a href="{{ route('portal.home') }}"
                   class="inline-flex items-center justify-center gap-2 w-full py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition-colors">
                    <i data-lucide="help-circle" class="w-4 h-4"></i>
                    <span>Visit Help Center</span>
                </a>
            </div>

            <!-- Right (8 cols): Interactive Accordion Questions -->
            <div class="lg:col-span-8 space-y-3" x-data="{ openFaq: 1 }">
                @php
                    $faqs = $campaign->faqs->where('is_published', true);
                    if ($faqs->isEmpty()) {
                        $faqs = collect([
                            (object)['id' => 1, 'question' => 'What is pre-registration and why should I register early?', 'answer' => 'Pre-registration allows you to reserve your adventurer nickname, unlock exclusive milestone reward crates, secure limited early bird founder packages, and establish your guild before the server officially launches.'],
                            (object)['id' => 2, 'question' => 'Is pre-registration completely free?', 'answer' => 'Yes! Pre-registration is 100% free. Simply sign up with your desired username and email address to instantly enter the launch queue.'],
                            (object)['id' => 3, 'question' => 'How do I claim my pre-registration rewards at launch?', 'answer' => 'When the server opens, log in to your account control panel and visit your Escrow Inbox. From there, transfer rewards directly to your Kafra Storage or Character Inventory.'],
                            (object)['id' => 4, 'question' => 'Can I register my guild and recruit members before launch?', 'answer' => 'Absolutely! Guild Masters can submit a guild registration request. Once approved, you receive a dedicated recruitment invite link and members can join immediately.'],
                        ]);
                    }
                @endphp

                @foreach($faqs as $f)
                    <div class="landverse-card overflow-hidden">
                        <button type="button" @click="openFaq = (openFaq === {{ $f->id }} ? null : {{ $f->id }})"
                                class="w-full px-6 py-4 text-left font-bold text-sm text-slate-800 flex items-center justify-between gap-4 cursor-pointer hover:text-blue-600 transition-colors">
                            <span>{{ $f->question }}</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform duration-200 shrink-0" :class="openFaq === {{ $f->id }} ? 'rotate-180 text-blue-600' : ''"></i>
                        </button>
                        <div x-show="openFaq === {{ $f->id }}" x-collapse class="px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                            {{ $f->answer }}
                        </div>
                    </div>
                @endforeach
            </div>

        </div>

    </div>
</section>

@endsection
