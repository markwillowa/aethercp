@extends('pre-registration.partials.shell', [
    'themeSlug' => 'elysian',
    'themeCss' => route('theme.asset', ['theme' => 'elysian', 'path' => 'theme.css']),
    'bodyClass' => 'min-h-screen bg-[#080d1a] text-slate-100 antialiased',
])

@section('landing_content')
<header class="fixed top-0 inset-x-0 z-40 border-b border-amber-500/25 bg-[#080d1a]/90 backdrop-blur">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-full bg-amber-500/20 border border-amber-400/50 flex items-center justify-center text-amber-300">
                <i data-lucide="sun" class="w-5 h-5"></i>
            </div>
            <span class="font-bold text-sm uppercase tracking-wider text-amber-200">{{ config('aether.name', 'AetherCP') }}</span>
        </div>
        <a href="{{ route('portal.home') }}" class="px-4 py-2 rounded-full bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs uppercase tracking-wider">
            Official Website &rarr;
        </a>
    </div>
</header>

<section id="hero" class="relative min-h-[82vh] flex flex-col justify-between pt-24 pb-10 overflow-hidden bg-[#080d1a] border-b border-amber-500/20">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/hero/road-to-midgard.jpg']) }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-35">
    <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/high_wizard.png']) }}" alt="" class="hidden lg:block absolute right-[10%] bottom-0 h-[78%] object-contain opacity-95 pointer-events-none drop-shadow-2xl">
    <div class="absolute inset-0 bg-gradient-to-b from-[#080d1a]/60 via-[#080d1a]/45 to-[#080d1a]"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 w-full relative z-10 my-auto space-y-5">
        <span class="px-3.5 py-1 rounded-full text-[11px] font-bold uppercase bg-amber-500/15 text-amber-300 border border-amber-500/30">Celestial Awakening</span>
        <h1 class="text-4xl sm:text-6xl font-extrabold text-white leading-tight max-w-2xl">{{ $campaign->name }}</h1>
        @if($campaign->description)<p class="text-sm sm:text-base text-slate-300 max-w-xl">{{ $campaign->description }}</p>@endif
        <div class="flex flex-wrap gap-3 pt-2">
            <button type="button" @click="openRegModal = true" class="px-7 py-3.5 rounded-full bg-gradient-to-r from-amber-400 to-amber-600 text-slate-950 font-extrabold text-xs uppercase cursor-pointer hover:scale-105 transition-transform">Pre-Register Now</button>
            <a href="{{ route('portal.home') }}" class="px-6 py-3.5 rounded-full bg-slate-950/90 border border-amber-500/30 text-amber-200 font-bold text-xs uppercase">Enter Main Website &rarr;</a>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 w-full relative z-10 pt-10">
        <div class="grid grid-cols-4 gap-2 text-center text-[11px] font-bold text-amber-200 mb-2">
            <span>Pre-Registration</span><span>Milestone Rewards</span><span>Guild Recruitment</span><span>Grand Launch</span>
        </div>
        <div class="h-2 rounded-full bg-[#0c1322] border border-amber-500/25 overflow-hidden">
            <div class="h-full w-1/3 bg-gradient-to-r from-amber-500 to-yellow-300"></div>
        </div>
    </div>
</section>

@if($campaign->milestone_enabled)
<section id="milestone" class="py-16 border-b border-amber-500/20 bg-[#0c1322]/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-8 space-y-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-400 flex items-center gap-2"><i data-lucide="award" class="w-4 h-4"></i> Milestone</span>
                <div class="text-5xl sm:text-7xl font-black font-mono text-amber-300 mt-2" x-text="formatNum(eligibleCount)">{{ number_format($eligibleCount) }}</div>
                <p class="text-sm text-slate-300 mt-1">Global Pre-registrations</p>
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
                            <div class="w-20 h-20 rounded-full mx-auto flex items-center justify-center border-2 bg-[#080d1a]"
                                 :class="eligibleCount >= {{ $m->target_count }} ? 'border-amber-400' : 'border-slate-800'">
                                @if(!empty($rItem['item_id']))
                                    <img src="https://static.divine-pride.net/images/items/item/{{ $rItem['item_id'] }}.png" alt="" class="w-10 h-10 object-contain">
                                @else
                                    <i data-lucide="gift" class="w-8 h-8 text-amber-300"></i>
                                @endif
                            </div>
                            <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                  :class="eligibleCount >= {{ $m->target_count }} ? 'bg-amber-400 text-slate-950' : 'bg-slate-800 text-slate-400'"
                                  x-text="eligibleCount >= {{ $m->target_count }} ? 'Achieved' : 'Not Achieved'"></span>
                            <div class="text-xs font-mono font-bold text-white">{{ number_format($m->target_count) }}</div>
                            <div class="text-[11px] text-slate-400">{{ $m->title }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="h-2 rounded-full bg-[#080d1a] border border-amber-500/25 overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-amber-500 to-yellow-300 transition-all duration-500" :style="'width:' + Math.min(100, Math.round((eligibleCount / {{ $maxTarget }}) * 100)) + '%'"></div>
                </div>
            </div>
            @endif
        </div>
        <div class="hidden lg:flex lg:col-span-4 justify-center">
            <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/characters/gypsy.png']) }}" alt="" class="max-h-80 object-contain drop-shadow-2xl">
        </div>
    </div>
</section>
@endif

@include('pre-registration.partials.sections', [
    'panelClass' => 'bg-[#0c1322] border border-amber-500/25 rounded-2xl p-6',
    'subPanelClass' => 'bg-[#080d1a] border border-slate-800 rounded-xl p-4',
    'inputClass' => 'w-full px-3.5 py-2.5 rounded-xl bg-[#080d1a] border border-slate-800 text-sm text-white',
    'headingClass' => 'text-xl font-bold text-amber-200',
    'mutedClass' => 'text-xs text-slate-400',
])
@endsection
