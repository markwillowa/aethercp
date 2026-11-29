@php
    $guildBg = $campaign->sectionImage('guilds', 'image_url') ?: asset('themes/pre-register/image-2.jpg');
    $earlyBirdBg = $campaign->sectionImage('early_bird', 'image_url') ?: asset('themes/pre-register/image-3.jpg');
    $faqBg = $campaign->sectionImage('faq', 'image_url') ?: asset('themes/pre-register/image-4.jpg');
@endphp

<div class="space-y-0">
    <!-- SECTION: GUILD RECRUITMENT & RANKINGS -->
    @if($campaign->guild_enabled)
    <section id="guild-recruitment" class="prereg-section relative min-h-screen w-full flex items-center overflow-hidden py-20 lg:py-24 border-b border-slate-800/80 bg-[#060D1A]">
        @if($guildBg)
            <img src="{{ $guildBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center opacity-45 pointer-events-none">
            <div class="absolute inset-0 bg-gradient-to-r from-[#060D1A]/90 via-[#060D1A]/60 to-transparent pointer-events-none"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#060D1A] via-transparent via-25% to-[#060D1A] pointer-events-none"></div>
        @endif
        <div class="w-full max-w-[1440px] mx-auto px-6 sm:px-10 lg:px-16 relative z-10 aether-reveal">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left: Guild Recruitment Countdown & Actions -->
                <div class="lg:col-span-5 prereg-panel p-6 sm:p-8 space-y-6 text-center">
                    <div class="space-y-2">
                        <span class="text-[11px] font-bold uppercase tracking-[0.25em] text-cyan-300 block drop-shadow">Guild Recruitment</span>
                        <h2 class="text-2xl sm:text-3xl font-bold font-cinzel text-amber-200" style="text-shadow: 0 2px 10px rgba(6, 13, 26, 0.95);">Recruitment Ends In:</h2>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Assemble your guild before launch or join an approved clan.</p>
                    </div>

                    <!-- Countdown Mini Bar -->
                    <div class="grid grid-cols-4 gap-2.5 font-mono max-w-sm mx-auto">
                        <div class="prereg-subpanel !p-3">
                            <span class="text-2xl sm:text-3xl font-black block text-amber-300 leading-none" x-text="days">00</span>
                            <span class="text-[9px] uppercase tracking-wider text-amber-200/80 font-bold block mt-1">Days</span>
                        </div>
                        <div class="prereg-subpanel !p-3">
                            <span class="text-2xl sm:text-3xl font-black block text-amber-300 leading-none" x-text="hours">00</span>
                            <span class="text-[9px] uppercase tracking-wider text-amber-200/80 font-bold block mt-1">Hours</span>
                        </div>
                        <div class="prereg-subpanel !p-3">
                            <span class="text-2xl sm:text-3xl font-black block text-amber-300 leading-none" x-text="mins">00</span>
                            <span class="text-[9px] uppercase tracking-wider text-amber-200/80 font-bold block mt-1">Mins</span>
                        </div>
                        <div class="prereg-subpanel !p-3">
                            <span class="text-2xl sm:text-3xl font-black block text-amber-300 leading-none" x-text="secs">00</span>
                            <span class="text-[9px] uppercase tracking-wider text-amber-200/80 font-bold block mt-1">Secs</span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        @if($campaign->isAcceptingRegistrations())
                            <button type="button" @click="openGuildModal = true"
                                    class="aether-shimmer-btn py-3.5 px-4 rounded-xl bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#D97706] hover:from-[#FEF08A] hover:to-[#B45309] text-[#3D1A00] font-cinzel font-black text-xs uppercase tracking-wider shadow-[0_4px_16px_rgba(245,158,11,0.4)] hover:scale-105 active:scale-95 transition-all cursor-pointer border border-[#FEF9C3]/50">
                                Become a Guild Master
                            </button>
                        @endif
                        <button type="button" @click="hasReg ? document.getElementById('guild-rankings-board')?.scrollIntoView({behavior:'smooth'}) : (openRegModal = true)"
                                class="py-3.5 px-4 rounded-xl bg-gradient-to-r from-cyan-600 via-blue-600 to-indigo-700 hover:from-cyan-500 hover:to-indigo-600 text-white font-cinzel font-black text-xs uppercase tracking-wider shadow-[0_4px_16px_rgba(37,99,235,0.4)] hover:scale-105 active:scale-95 transition-all cursor-pointer border border-cyan-300/30">
                            Join as a Member
                        </button>
                    </div>

                    @if($managedGuild)
                        <div class="prereg-subpanel text-left space-y-3 text-xs p-4 border-amber-400/40">
                            <div class="flex items-center justify-between">
                                <strong class="text-amber-200 font-cinzel">Leader Panel: {{ $managedGuild->name }}</strong>
                                <span class="uppercase font-bold text-emerald-400 px-2 py-0.5 rounded bg-emerald-950/80 border border-emerald-500/30">{{ $managedGuild->recruitment_status }}</span>
                            </div>
                            @if($managedGuild->pendingMemberships->isNotEmpty())
                                @foreach($managedGuild->pendingMemberships as $pm)
                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-white/10">
                                        <span class="text-slate-200">{{ $pm->registration->username }} ({{ $pm->registration->registration_code }})</span>
                                        <div class="flex gap-1.5">
                                            <form method="POST" action="{{ route('pre-register.guild.decide', $pm) }}">@csrf<input type="hidden" name="decision" value="approved"><button class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition-colors">Approve</button></form>
                                            <form method="POST" action="{{ route('pre-register.guild.decide', $pm) }}">@csrf<input type="hidden" name="decision" value="rejected"><button class="px-2.5 py-1 rounded bg-red-700 hover:bg-red-600 text-white font-bold transition-colors">Reject</button></form>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Right: Guild Rankings Board -->
                <div id="guild-rankings-board" class="lg:col-span-7 prereg-panel p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-white/10">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="shield" class="w-5 h-5 text-amber-400"></i>
                            <h3 class="text-xl sm:text-2xl font-bold font-cinzel text-amber-200">Guild Rankings</h3>
                        </div>
                        <div class="flex items-center gap-2 text-xs w-full sm:w-auto">
                            <input type="text" x-model="guildSearch" placeholder="Search Guild / Leader..." aria-label="Search guilds" class="flex-1 min-w-0 sm:flex-none sm:w-48 px-3.5 py-1.5 rounded-lg bg-[#040914] border border-slate-700 text-xs text-white placeholder:text-slate-500 focus:border-amber-400 focus:outline-none">
                            <select x-model="guildFilter" aria-label="Filter guilds" class="shrink-0 px-3 py-1.5 rounded-lg bg-[#040914] border border-slate-700 text-xs text-white focus:border-amber-400 focus:outline-none">
                                <option value="all">All Guilds</option>
                                <option value="open">Open</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($approvedGuilds as $gIdx => $g)
                            @php
                                $isFull = $g->recruitment_status === 'closed' || $g->approved_memberships_count >= $g->expected_members;
                                $rankBadge = $gIdx === 0
                                    ? 'bg-gradient-to-b from-[#FFD700] to-[#B8860B] text-slate-950 font-black shadow-[0_0_10px_rgba(255,215,0,0.5)]'
                                    : ($gIdx === 1
                                        ? 'bg-gradient-to-b from-[#E2E8F0] to-[#94A3B8] text-slate-950 font-black shadow-[0_0_8px_rgba(226,232,240,0.4)]'
                                        : ($gIdx === 2
                                            ? 'bg-gradient-to-b from-[#D97706] to-[#78350F] text-white font-black'
                                            : 'bg-[#0B152A] border border-white/10 text-slate-300'));
                            @endphp
                            <div x-show="(guildSearch === '' || '{{ strtolower($g->name . ' ' . $g->leader_name) }}'.includes(guildSearch.toLowerCase())) && (guildFilter === 'all' || guildFilter === '{{ $g->recruitment_status }}')"
                                 class="prereg-subpanel !py-3 !px-3 sm:!px-4 flex items-center justify-between gap-2 sm:gap-3 text-xs hover:border-amber-400/50 transition-all hover:bg-[#08152B]/90">
                                <div class="flex items-center gap-2.5 sm:gap-3.5 min-w-0 flex-1">
                                    <span class="w-8 h-8 rounded-lg font-mono font-black flex items-center justify-center shrink-0 {{ $rankBadge }}">{{ $gIdx + 1 }}</span>
                                    @if($g->emblem_url)
                                        <img src="{{ $g->emblem_url }}" alt="" class="hidden sm:block w-8 h-8 rounded-md object-cover shrink-0 border border-white/10">
                                    @endif
                                    <div class="min-w-0">
                                        <strong class="block truncate text-white font-cinzel text-sm">{{ $g->name }}</strong>
                                        <span class="block truncate text-[11px] text-slate-400"><span class="hidden sm:inline">Leader: </span><span class="text-amber-200/90 font-medium">{{ $g->leader_name }}</span></span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 sm:gap-3 shrink-0 font-mono">
                                    <span class="text-slate-300 font-semibold">{{ $g->approved_memberships_count }}/{{ $g->expected_members }}</span>
                                    @if($myRegistration && !$myMembership && !$isFull)
                                        <form method="POST" action="{{ route('pre-register.guild.join', $g) }}">@csrf<button type="submit" class="px-3.5 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-sans font-bold text-[11px] transition-colors shadow">Join</button></form>
                                    @else
                                        <span class="px-3 py-1 rounded-full bg-black/40 border border-white/10 text-[10px] uppercase font-sans font-bold text-slate-400">{{ $isFull ? 'Full' : ucfirst($g->recruitment_status) }}</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="prereg-subpanel text-center text-slate-400 py-8 text-xs">No approved guilds yet. Be the first Guild Master!</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- SECTION: YOUR REGISTRATION / LOOKUP + EARLY BIRD -->
    <section id="early-bird" class="prereg-section relative min-h-screen w-full flex items-center overflow-hidden py-20 lg:py-24 border-b border-slate-800/80 bg-[#060D1A]">
        @if($earlyBirdBg)
            <img src="{{ $earlyBirdBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center opacity-45 pointer-events-none">
            <div class="absolute inset-0 bg-gradient-to-r from-[#060D1A]/90 via-[#060D1A]/60 to-transparent pointer-events-none"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#060D1A] via-transparent via-25% to-[#060D1A] pointer-events-none"></div>
        @endif
        <div class="w-full max-w-[1440px] mx-auto px-6 sm:px-10 lg:px-16 relative z-10 aether-reveal">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left: Registration Lookup or Confirmed Card -->
                <div class="lg:col-span-5 prereg-panel p-6 sm:p-8 space-y-4">
                    <template x-if="hasReg">
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between pb-2 border-b border-white/10">
                                <h3 class="text-base font-bold text-white font-cinzel">Your Pre-Registration</h3>
                                <span class="px-3 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-950 text-emerald-300 border border-emerald-500/40 shadow">Confirmed</span>
                            </div>
                            <div class="prereg-subpanel p-4 space-y-2.5 text-xs">
                                <div class="flex justify-between"><span class="text-slate-400">Registration #</span><strong class="font-mono text-amber-300 text-sm" x-text="regCode"></strong></div>
                                <div class="flex justify-between"><span class="text-slate-400">Sequence</span><strong class="font-mono text-white text-sm" x-text="'#' + regSeq"></strong></div>
                                <div class="flex justify-between"><span class="text-slate-400">Username</span><strong class="text-white text-sm" x-text="regUser"></strong></div>
                                <template x-if="refUrl">
                                    <div class="pt-2.5 border-t border-white/10 space-y-1.5" x-data="{ copied: false }">
                                        <span class="text-slate-400 block font-medium">Your Referral Link:</span>
                                        <div class="flex gap-2">
                                            <input type="text" readonly :value="refUrl" class="flex-1 px-3 py-1.5 rounded-lg bg-[#040914] border border-slate-700 text-[11px] font-mono text-cyan-300 select-all">
                                            <button type="button" @click="navigator.clipboard.writeText(refUrl); copied=true; setTimeout(()=>copied=false, 2000)"
                                                    class="px-4 py-1.5 rounded-lg bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-slate-950 text-xs font-bold transition-all shadow cursor-pointer">
                                                <span x-text="copied ? 'Copied!' : 'Copy'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template x-if="!hasReg">
                        <div class="space-y-4">
                            <div class="space-y-1">
                                <h3 class="text-lg font-bold text-white font-cinzel">Already Pre-Registered?</h3>
                                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Load your registration code and email to copy your referral link or join a guild.</p>
                            </div>
                            <form method="POST" action="{{ route('pre-register.lookup', ['slug' => $campaign->slug]) }}" class="space-y-3.5">
                                @csrf
                                <input type="text" name="registration_code" required placeholder="Registration Code (e.g. PR-1-00001)" class="w-full px-3.5 py-2.5 rounded-xl bg-[#040914] border border-slate-700/80 text-sm text-white font-mono focus:border-amber-400 focus:outline-none">
                                <input type="email" name="email" required placeholder="Registered Email Address" class="w-full px-3.5 py-2.5 rounded-xl bg-[#040914] border border-slate-700/80 text-sm text-white focus:border-amber-400 focus:outline-none">
                                <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-slate-800 to-slate-900 hover:from-slate-700 hover:to-slate-800 border border-slate-600 text-white text-xs font-cinzel font-bold uppercase tracking-wider transition-all cursor-pointer shadow-lg">Load My Registration</button>
                            </form>
                        </div>
                    </template>
                </div>

                <!-- Right: Early Bird Founder Rewards -->
                @if($campaign->early_bird_enabled && $campaign->earlyBirdTiers->isNotEmpty())
                <div class="lg:col-span-7 prereg-panel p-6 sm:p-8 space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-white/10">
                        <i data-lucide="crown" class="w-5 h-5 text-amber-400"></i>
                        <h3 class="text-xl sm:text-2xl font-bold font-cinzel text-amber-200">Early Bird Founder Rewards</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        @foreach($campaign->earlyBirdTiers->where('is_enabled', true) as $tier)
                            @php
                                $claimed = $tier->qualified_claims_count ?? $tier->qualifiedClaims()->count();
                                $remaining = max(0, $tier->max_slots - $claimed);
                            @endphp
                            <div class="prereg-subpanel p-4 space-y-2.5 hover:border-amber-400/50 transition-all hover:bg-[#08152B]/90">
                                <span class="text-[10px] font-bold uppercase text-amber-300 tracking-wider block">First {{ number_format($tier->max_slots) }}</span>
                                <strong class="block text-sm text-white font-cinzel">{{ $tier->name }}</strong>
                                <p class="text-xs text-slate-300 leading-relaxed line-clamp-3">{{ $tier->description }}</p>
                                <div class="pt-2 border-t border-white/10 font-mono text-[11px] flex justify-between items-center">
                                    <span class="text-slate-400">{{ $claimed }}/{{ $tier->max_slots }}</span>
                                    <span class="text-emerald-400 font-bold px-2 py-0.5 rounded bg-emerald-950/60 border border-emerald-500/20">{{ $remaining }} left</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
    </section>

    <!-- SECTION: FAQ -->
    @if($campaign->faqs->isNotEmpty())
    <section id="faq" class="prereg-section relative min-h-screen w-full flex items-center overflow-hidden py-20 lg:py-24 bg-[#060D1A]">
        @if($faqBg)
            <img src="{{ $faqBg }}" alt="" class="absolute inset-0 w-full h-full object-cover object-center opacity-45 pointer-events-none">
            <div class="absolute inset-0 bg-gradient-to-r from-[#060D1A]/95 via-[#060D1A]/75 to-transparent pointer-events-none"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#060D1A] via-transparent via-25% to-[#060D1A] pointer-events-none"></div>
        @endif
        <div class="w-full max-w-[1440px] mx-auto px-6 sm:px-10 lg:px-16 relative z-10 aether-reveal">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left: FAQ Intro Card -->
                <div class="lg:col-span-5 prereg-panel p-6 sm:p-8 space-y-5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">
                        <i data-lucide="help-circle" class="w-3.5 h-3.5"></i> Launch Guide
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-bold font-cinzel text-amber-200">Frequently Asked Questions</h2>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Everything you need to know about reserving your adventurer name, unlocking milestone tiers, forming a guild, and claiming launch rewards.</p>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <button type="button" @click="openRegModal = true"
                                class="aether-shimmer-btn px-7 py-3 rounded-full bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#D97706] hover:from-[#FEF08A] hover:to-[#B45309] text-[#3D1A00] font-cinzel font-black text-xs uppercase tracking-wider hover:scale-105 active:scale-95 transition-all shadow-[0_4px_16px_rgba(245,158,11,0.4)] cursor-pointer border border-[#FEF9C3]/50">
                            Pre-Register Now
                        </button>
                        <a href="{{ route('portal.home') }}"
                           class="px-6 py-3 rounded-full bg-[#08152B] border border-slate-700 hover:border-amber-400/50 text-slate-200 hover:text-white font-cinzel font-bold text-xs uppercase tracking-wider transition-all">
                            Official Website &rarr;
                        </a>
                    </div>
                </div>

                <!-- Right: FAQ Accordion -->
                <div class="lg:col-span-7 space-y-3.5">
                    @foreach($campaign->faqs as $fIdx => $faq)
                        <div class="prereg-subpanel p-0 overflow-hidden transition-all shadow-lg hover:border-amber-400/50"
                             x-data="{ open: {{ $fIdx === 0 ? 'true' : 'false' }} }">
                            <button type="button" @click="open = !open"
                                    class="w-full px-5 py-4 text-left flex items-center justify-between gap-3 text-xs sm:text-sm font-bold cursor-pointer">
                                <span class="flex items-center gap-3">
                                    <span class="w-8 h-8 rounded-lg bg-amber-400/15 border border-amber-400/30 text-amber-300 font-mono text-xs flex items-center justify-center shrink-0">0{{ $fIdx + 1 }}</span>
                                    <span class="text-white font-medium">{{ $faq->question }}</span>
                                </span>
                                <i data-lucide="chevron-down" class="w-4 h-4 text-amber-400 transition-transform shrink-0" :class="{ 'rotate-180': open }"></i>
                            </button>
                            <div x-show="open" x-cloak class="px-5 pb-5 pl-16 text-xs text-slate-200 leading-relaxed border-t border-white/10 pt-3">
                                {{ $faq->answer }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endif
</div>
