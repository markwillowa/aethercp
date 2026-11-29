@extends('pre-registration.partials.shell', [
    'themeSlug' => 'aether-prestige',
    'themeCss' => route('theme.asset', ['theme' => 'aether-prestige', 'path' => 'theme.css']),
    'bodyClass' => 'min-h-screen bg-[#0B111C] text-[#F4F5F7] antialiased',
])

@section('landing_content')
<header class="fixed top-0 inset-x-0 z-40 border-b border-white/[0.08] bg-[#0B111C]/90 backdrop-blur">
    <div class="prestige-container h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-[#101725] border border-[#C6A76A]/50 flex items-center justify-center text-[#C6A76A]">
                <i data-lucide="gem" class="w-5 h-5"></i>
            </div>
            <span class="font-cinzel font-bold text-sm uppercase text-white">{{ config('aether.name', 'AetherCP') }}</span>
        </div>
        <a href="{{ route('portal.home') }}" class="prestige-btn-primary text-xs py-2 px-4">
            <span>Official Website</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>
</header>

<section id="hero" class="relative min-h-[82vh] flex flex-col justify-between pt-24 pb-10 overflow-hidden bg-[#0B111C] border-b border-white/[0.08]">
    <img src="{{ route('theme.asset', ['theme' => 'aether-prestige', 'path' => 'images/hero-bg.jpg']) }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-30">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/paladin.png']) }}" alt="" class="hidden lg:block absolute right-[10%] bottom-0 h-[78%] object-contain opacity-95 pointer-events-none drop-shadow-2xl">
    <div class="absolute inset-0 bg-gradient-to-b from-[#0B111C]/65 via-[#0B111C]/45 to-[#0B111C]"></div>

    <div class="prestige-container w-full relative z-10 my-auto space-y-5">
        <span class="px-3.5 py-1 rounded-full text-[11px] font-semibold bg-[#101725] text-[#C6A76A] border border-[#C6A76A]/40">
            PRESTIGE LAUNCH
        </span>
        <h1 class="font-cinzel text-4xl sm:text-6xl font-extrabold text-white leading-tight max-w-2xl">{{ $campaign->name }}</h1>
        @if($campaign->description)<p class="text-sm sm:text-base text-[#AAB3C1] max-w-xl">{{ $campaign->description }}</p>@endif
        <div class="flex flex-wrap gap-3 pt-2">
            <button type="button" @click="openRegModal = true" class="prestige-btn-primary py-3 px-7 cursor-pointer hover:scale-105 transition-transform">Pre-Register Now</button>
            <a href="{{ route('portal.home') }}" class="px-6 py-3 rounded-xl bg-[#101725] border border-white/10 text-xs font-bold text-[#D8BE8A] uppercase tracking-wider">Enter Main Website &rarr;</a>
        </div>
    </div>

    <div class="prestige-container w-full relative z-10 pt-10">
        <div class="grid grid-cols-4 gap-2 text-center text-[11px] font-cinzel font-bold text-[#D8BE8A] mb-2">
            <span>Pre-Registration</span><span>Milestone Rewards</span><span>Guild Recruitment</span><span>Grand Launch</span>
        </div>
        <div class="h-1.5 rounded-full bg-[#101725] border border-white/10 overflow-hidden">
            <div class="h-full w-1/3 bg-[#C6A76A]"></div>
        </div>
    </div>
</section>

@if($campaign->milestone_enabled)
<section id="milestone" class="py-16 border-b border-white/[0.08] bg-[#101725]/60">
    <div class="prestige-container grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-8 space-y-8">
            <div>
                <span class="text-xs font-cinzel font-bold uppercase tracking-widest text-[#C6A76A] flex items-center gap-2"><i data-lucide="award" class="w-4 h-4"></i> Milestone</span>
                <div class="font-cinzel text-5xl sm:text-7xl font-black text-white mt-2" x-text="formatNum(eligibleCount)">{{ number_format($eligibleCount) }}</div>
                <p class="text-sm text-[#AAB3C1] mt-1">Global Pre-registrations</p>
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
                            <div class="w-20 h-20 rounded-full mx-auto flex items-center justify-center border-2 bg-[#0B111C]"
                                 :class="eligibleCount >= {{ $m->target_count }} ? 'border-[#C6A76A]' : 'border-white/10'">
                                @if(!empty($rItem['item_id']))
                                    <img src="https://static.divine-pride.net/images/items/item/{{ $rItem['item_id'] }}.png" alt="" class="w-10 h-10 object-contain">
                                @else
                                    <i data-lucide="gift" class="w-8 h-8 text-[#C6A76A]"></i>
                                @endif
                            </div>
                            <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                  :class="eligibleCount >= {{ $m->target_count }} ? 'bg-[#C6A76A] text-[#0B111C]' : 'bg-[#0B111C] text-[#788394]'"
                                  x-text="eligibleCount >= {{ $m->target_count }} ? 'Achieved' : 'Not Achieved'"></span>
                            <div class="text-xs font-mono font-bold text-white">{{ number_format($m->target_count) }}</div>
                            <div class="text-[11px] text-[#788394]">{{ $m->title }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="h-1.5 rounded-full bg-[#0B111C] border border-white/10 overflow-hidden">
                    <div class="h-full bg-[#C6A76A] transition-all duration-500" :style="'width:' + Math.min(100, Math.round((eligibleCount / {{ $maxTarget }}) * 100)) + '%'"></div>
                </div>
            </div>
            @endif
        </div>
        <div class="hidden lg:flex lg:col-span-4 justify-center">
            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/champion.png']) }}" alt="" class="max-h-80 object-contain drop-shadow-2xl">
        </div>
    </div>
</section>
@endif

@include('pre-registration.partials.sections', [
    'panelClass' => 'prestige-card p-6',
    'subPanelClass' => 'bg-[#101725] border border-white/[0.08] rounded-xl p-4',
    'inputClass' => 'prestige-input',
    'headingClass' => 'font-cinzel text-xl font-bold text-white',
    'mutedClass' => 'text-xs text-[#788394]',
])
@endsection
