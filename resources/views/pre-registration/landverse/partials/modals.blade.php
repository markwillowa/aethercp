@php
    $fieldCfg = $campaign->field_config ?? \App\Models\PreRegistrationCampaign::defaultFieldConfig();
@endphp

<!-- Individual Pre-Registration Modal (Landverse Light Multi-Step Clean Style) -->
<div x-show="openRegModal" x-cloak x-transition.opacity.duration.200ms role="dialog" aria-modal="true" aria-label="Pre-registration" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-md" @keydown.escape.window="openRegModal = false">
    <div x-show="openRegModal" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-2 sm:scale-[0.98]" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         class="w-full max-w-2xl max-h-[92dvh] sm:max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-t-3xl sm:rounded-3xl bg-white border border-sky-100 text-slate-800 shadow-[0_25px_60px_rgba(15,35,75,0.18)] flex flex-col md:flex-row" @click.outside="openRegModal = false">
        
        <!-- Left Column: Step Guide & Visuals (Landverse Style) -->
        <div class="hidden md:flex w-full md:w-5/12 bg-gradient-to-b from-[#F0F7FF] via-[#E8F2FC] to-[#DDEBFA] p-6 sm:p-8 flex-col justify-between border-b md:border-b-0 md:border-r border-sky-100">
            <div class="space-y-6">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-md">
                        <i data-lucide="sparkles" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-blue-600 uppercase tracking-widest block">Step-By-Step</span>
                        <strong class="text-sm font-cinzel font-black text-slate-900 block leading-tight">Pre-Registration</strong>
                    </div>
                </div>

                <!-- Steps Progression -->
                <div class="space-y-4 pt-2 text-xs">
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow">1</div>
                        <div>
                            <strong class="text-slate-800 block font-bold">Account Identity</strong>
                            <span class="text-slate-500 text-[11px]">Choose your adventurer handle</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-sky-200 text-blue-800 flex items-center justify-center font-bold text-xs shrink-0">2</div>
                        <div>
                            <strong class="text-slate-800 block font-bold">Secure Password</strong>
                            <span class="text-slate-500 text-[11px]">Protect your game journey</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-sky-200 text-blue-800 flex items-center justify-center font-bold text-xs shrink-0">3</div>
                        <div>
                            <strong class="text-slate-800 block font-bold">Region & Referrals</strong>
                            <span class="text-slate-500 text-[11px]">Unlock bonuses with friend codes</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs shrink-0">4</div>
                        <div>
                            <strong class="text-slate-800 block font-bold">Ready for Midgard!</strong>
                            <span class="text-slate-500 text-[11px]">Receive code & escrow delivery</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 mt-6 border-t border-sky-200/80 text-center">
                <img src="{{ route('theme.asset', ['theme' => 'aether-chronicles', 'path' => 'images/angeling_transparent.png']) }}" alt="" class="w-14 h-14 mx-auto object-contain landverse-float">
                <span class="text-[11px] font-semibold text-slate-500 block mt-1">Official RO Launch Event</span>
            </div>
        </div>

        <!-- Right Column: Registration Form & Success State -->
        <div class="w-full md:w-7/12 p-6 sm:p-8 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                    <div>
                        <h3 class="font-cinzel font-black text-lg text-slate-900">Join the Adventure</h3>
                        <p class="text-xs text-slate-500">Fast one-click pre-registration</p>
                    </div>
                    <button type="button" @click="openRegModal = false" aria-label="Close" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center transition-colors cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Success Screen -->
                <template x-if="regSuccess">
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-3.5 text-xs">
                        <div class="flex items-center gap-2 text-emerald-800 font-bold text-sm">
                            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                            <span x-text="regSuccess"></span>
                        </div>
                        <div class="bg-white rounded-xl p-3 space-y-2 border border-emerald-100 font-mono shadow-sm">
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-500">Adventurer:</span>
                                <strong class="text-slate-900" x-text="regUser"></strong>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-500">Registration Code:</span>
                                <strong class="text-blue-600 font-bold" x-text="regCode"></strong>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-500">Global Queue:</span>
                                <strong class="text-emerald-700 font-bold" x-text="'#' + regSeq"></strong>
                            </div>
                        </div>

                        <template x-if="refUrl">
                            <div class="space-y-1.5 pt-1">
                                <label class="text-[11px] font-bold text-slate-700 block">Your Personal Referral Link:</label>
                                <div class="flex gap-2">
                                    <input type="text" readonly :value="refUrl" class="flex-1 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px] font-mono text-blue-700 select-all focus:outline-none">
                                    <button type="button" @click="navigator.clipboard.writeText(refUrl)" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow transition-colors cursor-pointer">
                                        Copy
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Error Notice -->
                <template x-if="regError">
                    <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 font-medium mb-3 flex items-center gap-2">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-red-500 shrink-0"></i>
                        <span x-text="regError"></span>
                    </div>
                </template>

                <!-- Input Form -->
                <form @submit.prevent="submitPreReg()" class="space-y-3.5 text-xs" x-show="!regSuccess">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Username *</label>
                        <input type="text" x-model="form.username" required placeholder="4-23 alphanumeric characters"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Email Address *</label>
                        <input type="email" x-model="form.email" required placeholder="adventurer@example.com"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Password {{ $campaign->registration_mode === 'create_account' ? '*' : '(Optional)' }}</label>
                            <input type="password" x-model="form.password" {{ $campaign->registration_mode === 'create_account' ? 'required' : '' }} placeholder="••••••••"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Confirm Password</label>
                            <input type="password" x-model="form.password_confirmation" {{ $campaign->registration_mode === 'create_account' ? 'required' : '' }} placeholder="••••••••"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @if(($fieldCfg['country'] ?? 'optional') !== 'disabled')
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Country</label>
                                <input type="text" x-model="form.country" placeholder="e.g. Philippines, USA"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                            </div>
                        @endif
                        @if($campaign->referral_enabled && ($fieldCfg['referral_code'] ?? 'optional') !== 'disabled')
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Referral Code</label>
                                <input type="text" x-model="form.referral_code" placeholder="Optional"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 font-mono placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                            </div>
                        @endif
                    </div>

                    <div class="pt-2">
                        <button type="submit" :disabled="submitting"
                                class="w-full py-3.5 rounded-xl landverse-btn-pink font-cinzel font-black uppercase tracking-wider text-xs shadow-md cursor-pointer disabled:opacity-50 transition-all flex items-center justify-center gap-2">
                            <span x-text="submitting ? 'Registering...' : 'Confirm Pre-Registration'"></span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Guild Master Registration Modal (Landverse Light Style) -->
@if($campaign->guild_enabled)
<div x-show="openGuildModal" x-cloak x-transition.opacity.duration.200ms role="dialog" aria-modal="true" aria-label="Register a guild" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-md" @keydown.escape.window="openGuildModal = false">
    <div x-show="openGuildModal" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-2 sm:scale-[0.98]" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         class="w-full max-w-2xl rounded-t-3xl sm:rounded-3xl bg-white border border-sky-100 text-slate-800 shadow-[0_25px_60px_rgba(15,35,75,0.18)] overflow-hidden max-h-[92dvh] sm:max-h-[calc(100dvh-2rem)] overflow-y-auto" @click.outside="openGuildModal = false">
        <div class="sticky top-0 z-10 px-6 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <i data-lucide="shield" class="w-5 h-5 text-amber-300"></i>
                <h3 class="font-cinzel font-bold text-base uppercase tracking-wider">Become a Guild Master</h3>
            </div>
            <button type="button" @click="openGuildModal = false" aria-label="Close" class="text-white/80 hover:text-white transition-colors cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="{{ route('pre-register.guild.store', ['slug' => $campaign->slug]) }}" enctype="multipart/form-data" class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
            @csrf
            <div><label class="block font-bold text-slate-700 mb-1">Guild Name *</label><input type="text" name="name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"></div>
            <div><label class="block font-bold text-slate-700 mb-1">Guild Leader Name *</label><input type="text" name="leader_name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"></div>
            <div><label class="block font-bold text-slate-700 mb-1">Contact Email *</label><input type="email" name="contact_email" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"></div>
            <div><label class="block font-bold text-slate-700 mb-1">Guild Type</label><select name="guild_type" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"><option value="Competitive WoE">Competitive WoE</option><option value="PvM / MVP">PvM / MVP</option><option value="Casual / Social">Casual / Social</option><option value="Hybrid">Hybrid</option></select></div>
            <div><label class="block font-bold text-slate-700 mb-1">Expected Members</label><input type="number" name="expected_members" value="30" min="1" max="500" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"></div>
            <div><label class="block font-bold text-slate-700 mb-1">Primary Language</label><input type="text" name="primary_language" value="English" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"></div>
            <div><label class="block font-bold text-slate-700 mb-1">Leader Reg Code (Optional)</label><input type="text" name="leader_registration_code" :value="regCode" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 font-mono focus:bg-white focus:border-blue-500 focus:outline-none"></div>
            <div><label class="block font-bold text-slate-700 mb-1">Guild Emblem</label><input type="file" name="emblem" accept="image/*" class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-500"></div>
            <div class="sm:col-span-2 pt-2">
                <button type="submit" class="w-full py-3.5 rounded-xl landverse-btn-blue font-cinzel font-black uppercase tracking-wider text-xs shadow-md cursor-pointer">
                    Register Guild
                </button>
            </div>
        </form>
    </div>
</div>
@endif
