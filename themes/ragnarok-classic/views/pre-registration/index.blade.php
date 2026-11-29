@extends('pre-registration.partials.shell', [
    'themeSlug' => 'ragnarok-classic',
    'themeCss' => route('theme.asset', ['theme' => 'ragnarok-classic', 'path' => 'theme.css']),
    'bodyClass' => 'min-h-screen bg-[#F4EFE6] text-[#2C241B] antialiased',
])

@section('landing_content')
<!-- Classic Prontera Floating Header -->
<header class="fixed top-0 inset-x-0 z-40 bg-[#1B3B6F]/90 backdrop-blur border-b-2 border-[#D4AF37] text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded bg-[#D4AF37] text-[#1B3B6F] flex items-center justify-center font-black">
                <i data-lucide="shield" class="w-5 h-5"></i>
            </div>
            <span class="font-cinzel font-bold text-sm uppercase tracking-wider">{{ config('aether.name', 'AetherCP') }}</span>
        </div>
        <a href="{{ route('portal.home') }}" class="px-5 py-2 rounded-full bg-gradient-to-b from-[#FDE68A] to-[#D4AF37] text-[#1B3B6F] font-extrabold text-xs uppercase tracking-wider shadow">
            Official Website
        </a>
    </div>
</header>

<!-- SECTION 1: PRONTERA GATE HERO -->
<section id="hero" class="relative min-h-[82vh] flex flex-col justify-between pt-24 pb-10 overflow-hidden bg-[#1B3B6F] text-white border-b-4 border-[#D4AF37]">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/screenshot_prontera.jpg']) }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-50">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/high_priest.png']) }}" alt="" class="hidden lg:block absolute left-[6%] bottom-0 h-[76%] object-contain opacity-95 pointer-events-none drop-shadow-2xl">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/paladin.png']) }}" alt="" class="hidden lg:block absolute right-[8%] bottom-0 h-[76%] object-contain opacity-95 pointer-events-none drop-shadow-2xl">
    <div class="absolute inset-0 bg-gradient-to-b from-[#1B3B6F]/45 via-[#1B3B6F]/35 to-[#1B3B6F]/90"></div>

    <div class="max-w-4xl mx-auto px-4 w-full relative z-10 my-auto text-center space-y-5">
        <span class="inline-block px-4 py-1 rounded-full bg-[#D4AF37] text-[#1B3B6F] text-[11px] font-extrabold uppercase tracking-widest">Rune-Midgard Launch Event</span>
        <h1 class="font-cinzel text-4xl sm:text-6xl font-black text-white drop-shadow-xl leading-tight">{{ $campaign->name }}</h1>
        @if($campaign->description)<p class="text-sm sm:text-base text-blue-50 max-w-2xl mx-auto drop-shadow">{{ $campaign->description }}</p>@endif
        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <button type="button" @click="openRegModal = true" class="px-8 py-3.5 rounded-xl bg-gradient-to-b from-[#FDE68A] to-[#D4AF37] text-[#1B3B6F] font-extrabold text-xs uppercase tracking-wider shadow-2xl border-2 border-white/70 cursor-pointer hover:scale-105 transition-transform">
                Pre-Register Now
            </button>
            <a href="{{ route('portal.home') }}" class="px-6 py-3.5 rounded-xl bg-[#102547]/90 border border-[#D4AF37]/60 text-[#FDE68A] font-bold text-xs uppercase tracking-wider">
                Enter Main Website &rarr;
            </a>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 w-full relative z-10 pt-10">
        <div class="grid grid-cols-4 gap-2 text-center text-[11px] font-bold text-[#FDE68A] mb-2">
            <span>Pre-Registration</span>
            <span>Milestone Rewards</span>
            <span>Guild Recruitment</span>
            <span>Grand Launch</span>
        </div>
        <div class="h-2 rounded-full bg-[#102547] border border-[#D4AF37]/50 overflow-hidden">
            <div class="h-full w-1/3 bg-[#D4AF37]"></div>
        </div>
    </div>
</section>

<!-- SECTION 2: BRIGHT PARCHMENT MILESTONE SHOWCASE (Closest to Ragnarok 3 Image 2) -->
@if($campaign->milestone_enabled)
<section id="milestone" class="py-16 bg-gradient-to-b from-[#FAF7F0] to-[#F4EFE6] border-b-4 border-[#D4AF37] overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-8 space-y-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-[#1B3B6F] flex items-center gap-2"><i data-lucide="award" class="w-4 h-4 text-[#D4AF37]"></i> Milestone</span>
                <div class="text-5xl sm:text-7xl font-black font-mono text-[#C59B43] tracking-tight mt-2" x-text="formatNum(eligibleCount)">{{ number_format($eligibleCount) }}</div>
                <p class="text-sm font-bold text-[#2C241B] mt-1">Global Pre-registrations</p>
            </div>

            @php
                $ms = $campaign->milestones->where('is_enabled', true)->take(4);
                $maxTarget = max(1, $ms->max('target_count'));
            @endphp
            @if($ms->isNotEmpty())
            <div class="space-y-5">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach($ms as $m)
                        @php $rItem = $m->rewards[0] ?? null; @endphp
                        <div class="text-center space-y-2">
                            <div class="w-20 h-20 rounded-full mx-auto flex items-center justify-center border-2 bg-white shadow-md"
                                 :class="eligibleCount >= {{ $m->target_count }} ? 'border-[#D4AF37]' : 'border-[#C8B89A]'">
                                @if(!empty($rItem['item_id']))
                                    <img src="https://static.divine-pride.net/images/items/item/{{ $rItem['item_id'] }}.png" alt="" class="w-10 h-10 object-contain">
                                @else
                                    <i data-lucide="gift" class="w-8 h-8 text-[#C59B43]"></i>
                                @endif
                            </div>
                            <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                  :class="eligibleCount >= {{ $m->target_count }} ? 'bg-[#B95B56] text-white' : 'bg-[#6F9DC5] text-white'"
                                  x-text="eligibleCount >= {{ $m->target_count }} ? 'Achieved' : 'Not Achieved'"></span>
                            <div class="text-xs font-mono font-bold text-[#2C241B]">{{ number_format($m->target_count) }}</div>
                            <div class="text-[11px] text-[#6B5B4B]">{{ $m->title }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="h-2 rounded-full bg-[#E5DEC9] border border-[#C8B89A] overflow-hidden">
                    <div class="h-full bg-[#C59B43] transition-all duration-500" :style="'width:' + Math.min(100, Math.round((eligibleCount / {{ $maxTarget }}) * 100)) + '%'"></div>
                </div>
            </div>
            @endif
        </div>
        <div class="hidden lg:flex lg:col-span-4 justify-center">
            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/sniper.png']) }}" alt="" class="max-h-80 object-contain drop-shadow-xl">
        </div>
    </div>
</section>
@endif

@include('pre-registration.partials.sections', [
    'panelClass' => 'bg-white border-2 border-[#D4AF37]/60 rounded-xl p-6 shadow-sm text-[#2C241B]',
    'subPanelClass' => 'bg-[#F4EFE6] border border-[#C8B89A] rounded-lg p-4 text-[#2C241B]',
    'inputClass' => 'w-full px-3.5 py-2.5 rounded-lg bg-[#FAF7F0] border border-[#C8B89A] text-sm text-[#2C241B]',
    'headingClass' => 'font-cinzel text-xl font-bold text-[#1B3B6F]',
    'mutedClass' => 'text-xs text-[#6B5B4B]',
])
@endsection
