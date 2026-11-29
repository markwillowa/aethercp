@extends('pre-registration.partials.shell', [
    'themeSlug' => 'aether-chronicles',
    'themeCss' => route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'theme.css']),
    'bodyClass' => 'min-h-screen bg-[#17121D] text-[#E8DCC9] antialiased',
])

@section('landing_content')
<header class="fixed top-0 inset-x-0 z-40 bg-[#17121D]/90 backdrop-blur border-b border-[#4A3E56]">
    <div class="chronicles-container h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-b from-[#FFE894] to-[#8C5E09] flex items-center justify-center text-[#1A1202] font-black border border-[#FFEAA5]">
                <i data-lucide="crown" class="w-5 h-5"></i>
            </div>
            <span class="font-cinzel font-bold text-sm uppercase text-[#FFE4A0]">{{ config('aether.name', 'AetherCP') }}</span>
        </div>
        <a href="{{ route('portal.home') }}" class="chronicles-btn-gold text-xs py-2 px-4">
            <span>Official Website</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>
</header>

<section id="hero" class="relative min-h-[82vh] flex flex-col justify-between pt-24 pb-10 overflow-hidden bg-[#17121D] border-b border-[#4A3E56]">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/header_chronicles_hero_hd.jpg']) }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-40">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/assassin_cross.png']) }}" alt="" class="hidden lg:block absolute right-[10%] bottom-0 h-[78%] object-contain opacity-95 pointer-events-none drop-shadow-2xl">
    <div class="absolute inset-0 bg-gradient-to-b from-[#17121D]/60 via-[#17121D]/45 to-[#17121D]"></div>

    <div class="chronicles-container w-full relative z-10 my-auto space-y-5">
        <span class="px-3.5 py-1 rounded text-[11px] font-cinzel font-bold uppercase tracking-widest bg-[#251A33] text-[#FFD700] border border-[#D4AF37]/50">
            Royal Chronicle Launch
        </span>
        <h1 class="font-cinzel text-4xl sm:text-6xl font-black text-[#FFE4A0] drop-shadow-xl leading-tight max-w-2xl">{{ $campaign->name }}</h1>
        @if($campaign->description)<p class="text-sm sm:text-base text-[#EAD2B0] max-w-xl">{{ $campaign->description }}</p>@endif
        <div class="flex flex-wrap gap-3 pt-2">
            <button type="button" @click="openRegModal = true" class="chronicles-btn-gold py-3 px-7 text-xs cursor-pointer hover:scale-105 transition-transform">Pre-Register Now</button>
            <a href="{{ route('portal.home') }}" class="chronicles-btn-dark py-3 px-6 text-xs">Enter Main Website &rarr;</a>
        </div>
    </div>

    <div class="chronicles-container w-full relative z-10 pt-10">
        <div class="grid grid-cols-4 gap-2 text-center text-[11px] font-cinzel font-bold text-[#F3E5AB] mb-2">
            <span>Pre-Registration</span><span>Milestone Rewards</span><span>Guild Recruitment</span><span>Grand Launch</span>
        </div>
        <div class="h-2 rounded-full bg-[#251D2E] border border-[#4A3E56] overflow-hidden">
            <div class="h-full w-1/3 bg-gradient-to-r from-[#8C5E09] to-[#FFE894]"></div>
        </div>
    </div>
</section>

@if($campaign->milestone_enabled)
<section id="milestone" class="py-16 border-b border-[#4A3E56] bg-gradient-to-b from-[#1F1728] to-[#17121D]">
    <div class="chronicles-container grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-8 space-y-8">
            <div>
                <span class="text-xs font-cinzel font-bold uppercase tracking-widest text-[#D4AF37] flex items-center gap-2"><i data-lucide="award" class="w-4 h-4"></i> Milestone</span>
                <div class="font-cinzel text-5xl sm:text-7xl font-black text-[#FFE4A0] mt-2" x-text="formatNum(eligibleCount)">{{ number_format($eligibleCount) }}</div>
                <p class="text-sm font-semibold text-[#EAD2B0] mt-1">Global Pre-registrations</p>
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
                            <div class="w-20 h-20 rounded-full mx-auto flex items-center justify-center border-2 bg-[#251D2E] shadow-lg"
                                 :class="eligibleCount >= {{ $m->target_count }} ? 'border-[#FFD700]' : 'border-[#5A4A68]'">
                                @if(!empty($rItem['item_id']))
                                    <img src="https://static.divine-pride.net/images/items/item/{{ $rItem['item_id'] }}.png" alt="" class="w-10 h-10 object-contain">
                                @else
                                    <i data-lucide="gift" class="w-8 h-8 text-[#D4AF37]"></i>
                                @endif
                            </div>
                            <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                  :class="eligibleCount >= {{ $m->target_count }} ? 'bg-[#8C5E09] text-[#FFE894]' : 'bg-[#251D2E] text-[#A396AD]'"
                                  x-text="eligibleCount >= {{ $m->target_count }} ? 'Achieved' : 'Not Achieved'"></span>
                            <div class="text-xs font-mono font-bold text-[#F3E5AB]">{{ number_format($m->target_count) }}</div>
                            <div class="text-[11px] text-[#A396AD]">{{ $m->title }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="h-2 rounded-full bg-[#251D2E] border border-[#4A3E56] overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-[#8C5E09] to-[#FFD700] transition-all duration-500" :style="'width:' + Math.min(100, Math.round((eligibleCount / {{ $maxTarget }}) * 100)) + '%'"></div>
                </div>
            </div>
            @endif
        </div>
        <div class="hidden lg:flex lg:col-span-4 justify-center">
            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/high_wizard.png']) }}" alt="" class="max-h-80 object-contain drop-shadow-2xl">
        </div>
    </div>
</section>
@endif

@include('pre-registration.partials.sections', [
    'panelClass' => 'chronicles-panel p-6',
    'subPanelClass' => 'bg-[#17121D] border border-[#4A3E56] rounded-xl p-4',
    'inputClass' => 'w-full px-3.5 py-2.5 rounded-lg bg-[#17121D] border border-[#5A4A68] text-sm text-[#E8DCC9]',
    'headingClass' => 'font-cinzel text-xl font-bold text-[#FFE4A0]',
    'mutedClass' => 'text-xs text-[#A396AD]',
])
@endsection
