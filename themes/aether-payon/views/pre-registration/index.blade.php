@extends('pre-registration.partials.shell', [
    'themeSlug' => 'aether-payon',
    'themeCss' => route('theme.asset', ['theme' => 'aether-payon', 'path' => 'theme.css']),
    'bodyClass' => 'min-h-screen bg-[#F2E8CF] text-[#35291F] antialiased',
])

@section('landing_content')
<header class="payon-nav-signboard sticky top-0 z-40">
    <div class="payon-container h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-md bg-[#493322] border border-[#A88950] flex items-center justify-center text-[#FFF8E8]">
                <i data-lucide="trees" class="w-5 h-5 text-[#A88950]"></i>
            </div>
            <span class="font-cinzel font-bold text-sm uppercase text-[#FFF8E8]">{{ config('aether.name', 'AetherCP') }}</span>
        </div>
        <a href="{{ route('portal.home') }}" class="payon-btn-gold text-xs py-2 px-4">
            <span>Official Website</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>
</header>

<section id="hero" class="relative min-h-[80vh] flex flex-col justify-between pt-20 pb-10 overflow-hidden bg-[#263D2C] text-[#FFF8E8] border-b-4 border-[#493322]">
    <img src="{{ route('theme.asset', ['theme' => 'aether-payon', 'path' => 'images/hero-payon.jpg']) }}" alt="Payon" class="absolute inset-0 w-full h-full object-cover opacity-45">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/sniper.png']) }}" alt="" class="hidden lg:block absolute right-[10%] bottom-0 h-[78%] object-contain opacity-95 pointer-events-none drop-shadow-2xl">
    <div class="absolute inset-0 bg-gradient-to-r from-[#263D2C]/92 via-[#263D2C]/70 to-[#263D2C]/45"></div>

    <div class="payon-container w-full relative z-10 my-auto space-y-5">
        <span class="inline-block px-3.5 py-1 rounded text-[11px] font-bold uppercase tracking-wider bg-[#493322] text-[#E7D8B5] border border-[#A88950]">
            Eastern Kingdom Launch
        </span>
        <h1 class="font-cinzel text-4xl sm:text-6xl font-bold text-[#FFF8E8] drop-shadow-lg leading-tight max-w-2xl">{{ $campaign->name }}</h1>
        @if($campaign->description)<p class="text-sm sm:text-base text-[#E7D8B5] max-w-xl">{{ $campaign->description }}</p>@endif
        <div class="flex flex-wrap gap-3 pt-2">
            <button type="button" @click="openRegModal = true" class="payon-btn-gold py-3 px-7 cursor-pointer hover:scale-105 transition-transform">Pre-Register Now</button>
            <a href="{{ route('portal.home') }}" class="payon-btn-wood py-3 px-6">Enter Main Website &rarr;</a>
        </div>
    </div>

    <div class="payon-container w-full relative z-10 pt-10">
        <div class="grid grid-cols-4 gap-2 text-center text-[11px] font-cinzel font-bold text-[#E7D8B5] mb-2">
            <span>Pre-Registration</span><span>Milestone Rewards</span><span>Guild Recruitment</span><span>Grand Launch</span>
        </div>
        <div class="h-2 rounded-full bg-[#493322] border border-[#A88950] overflow-hidden">
            <div class="h-full w-1/3 bg-[#A88950]"></div>
        </div>
    </div>
</section>

@if($campaign->milestone_enabled)
<section id="milestone" class="py-16 border-b-4 border-[#493322] bg-gradient-to-b from-[#FFF8E8] to-[#F2E8CF]">
    <div class="payon-container grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-8 space-y-8">
            <div>
                <span class="text-xs font-cinzel font-bold uppercase tracking-widest text-[#526D3A] flex items-center gap-2"><i data-lucide="award" class="w-4 h-4 text-[#A88950]"></i> Milestone</span>
                <div class="font-cinzel text-5xl sm:text-7xl font-black text-[#263D2C] mt-2" x-text="formatNum(eligibleCount)">{{ number_format($eligibleCount) }}</div>
                <p class="text-sm font-bold text-[#80633B] mt-1">Global Pre-registrations</p>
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
                            <div class="w-20 h-20 rounded-full mx-auto flex items-center justify-center border-2 bg-[#FFF8E8] shadow-md"
                                 :class="eligibleCount >= {{ $m->target_count }} ? 'border-[#263D2C]' : 'border-[#A88950]'">
                                @if(!empty($rItem['item_id']))
                                    <img src="https://static.divine-pride.net/images/items/item/{{ $rItem['item_id'] }}.png" alt="" class="w-10 h-10 object-contain">
                                @else
                                    <i data-lucide="gift" class="w-8 h-8 text-[#526D3A]"></i>
                                @endif
                            </div>
                            <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                  :class="eligibleCount >= {{ $m->target_count }} ? 'bg-[#263D2C] text-[#FFF8E8]' : 'bg-[#E7D8B5] text-[#80633B]'"
                                  x-text="eligibleCount >= {{ $m->target_count }} ? 'Achieved' : 'Not Achieved'"></span>
                            <div class="text-xs font-mono font-bold text-[#35291F]">{{ number_format($m->target_count) }}</div>
                            <div class="text-[11px] text-[#80633B]">{{ $m->title }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="h-2 rounded-full bg-[#E7D8B5] border border-[#A88950] overflow-hidden">
                    <div class="h-full bg-[#526D3A] transition-all duration-500" :style="'width:' + Math.min(100, Math.round((eligibleCount / {{ $maxTarget }}) * 100)) + '%'"></div>
                </div>
            </div>
            @endif
        </div>
        <div class="hidden lg:flex lg:col-span-4 justify-center">
            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/clown.png']) }}" alt="" class="max-h-80 object-contain drop-shadow-xl">
        </div>
    </div>
</section>
@endif

@include('pre-registration.partials.sections', [
    'panelClass' => 'payon-wood-frame p-6',
    'subPanelClass' => 'payon-parchment-panel p-4',
    'inputClass' => 'w-full px-3.5 py-2.5 rounded-md text-sm',
    'headingClass' => 'font-cinzel text-xl font-bold text-[#35291F]',
    'mutedClass' => 'text-xs text-[#80633B]',
])
@endsection
