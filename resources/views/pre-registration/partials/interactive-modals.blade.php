@php
    $fieldCfg = $campaign->field_config ?? \App\Models\PreRegistrationCampaign::defaultFieldConfig();
@endphp

<!-- Individual Pre-Registration Popup Modal -->
<div x-show="openRegModal" x-cloak x-transition.opacity.duration.200ms role="dialog" aria-modal="true" aria-label="Pre-registration" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/80 backdrop-blur-md" @keydown.escape.window="openRegModal = false">
    <div class="w-full max-w-lg max-h-[calc(100dvh-1.5rem)] sm:max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl bg-gradient-to-b from-[#08152B] to-[#060D1A] border-2 border-amber-400/50 text-slate-100 shadow-[0_20px_60px_rgba(0,0,0,0.95)] ring-1 ring-white/10" @click.away="openRegModal = false">
        <div class="px-6 py-4 bg-gradient-to-r from-[#0B1C38] via-[#10274E] to-[#0B1C38] border-b border-amber-400/30 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <i data-lucide="sparkles" class="w-5 h-5 text-amber-400"></i>
                <h3 class="font-cinzel font-bold text-base text-amber-200 uppercase tracking-wider">Pre-Register Adventurer</h3>
            </div>
            <button type="button" @click="openRegModal = false" class="text-slate-400 hover:text-white transition-colors cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>

        <div class="p-6 space-y-4">
            <template x-if="regSuccess">
                <div class="p-4 rounded-xl bg-emerald-950/90 border border-emerald-500/40 space-y-3 text-xs shadow-lg">
                    <p class="font-bold text-emerald-300 text-sm" x-text="regSuccess"></p>
                    <div class="bg-[#050A14] rounded-lg p-3 space-y-1.5 font-mono border border-emerald-500/20">
                        <div class="flex justify-between"><span class="text-slate-400">Reg Code:</span><strong class="text-amber-300 text-sm" x-text="regCode"></strong></div>
                        <div class="flex justify-between"><span class="text-slate-400">Sequence:</span><strong class="text-white text-sm" x-text="'#' + regSeq"></strong></div>
                    </div>
                    <template x-if="refUrl">
                        <div class="space-y-1.5">
                            <span class="text-slate-400 block font-medium">Share Referral Link:</span>
                            <div class="flex gap-2">
                                <input type="text" readonly :value="refUrl" class="flex-1 px-3 py-1.5 rounded-lg bg-[#050A14] border border-slate-700 text-[11px] font-mono text-cyan-300 select-all">
                                <button type="button" @click="navigator.clipboard.writeText(refUrl)" class="px-4 py-1.5 rounded-lg bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 font-bold transition-all shadow cursor-pointer">Copy</button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="regError">
                <div class="p-3.5 rounded-xl bg-red-950/90 border border-red-500/40 text-xs text-red-200 font-medium" x-text="regError"></div>
            </template>

            <form @submit.prevent="submitPreReg()" class="space-y-3.5 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Username *</label>
                        <input type="text" x-model="form.username" required placeholder="4-23 alphanumeric" class="w-full px-3.5 py-2.5 rounded-xl bg-[#050A14] border border-slate-700 text-white placeholder:text-slate-500 focus:border-amber-400 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Email *</label>
                        <input type="email" x-model="form.email" required placeholder="adventurer@example.com" class="w-full px-3.5 py-2.5 rounded-xl bg-[#050A14] border border-slate-700 text-white placeholder:text-slate-500 focus:border-amber-400 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Password {{ $campaign->registration_mode === 'create_account' ? '*' : '(Optional)' }}</label>
                        <input type="password" x-model="form.password" {{ $campaign->registration_mode === 'create_account' ? 'required' : '' }} class="w-full px-3.5 py-2.5 rounded-xl bg-[#050A14] border border-slate-700 text-white focus:border-amber-400 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Confirm Password</label>
                        <input type="password" x-model="form.password_confirmation" {{ $campaign->registration_mode === 'create_account' ? 'required' : '' }} class="w-full px-3.5 py-2.5 rounded-xl bg-[#050A14] border border-slate-700 text-white focus:border-amber-400 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @if(($fieldCfg['country'] ?? 'optional') !== 'disabled')
                        <div>
                            <label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Country</label>
                            <input type="text" x-model="form.country" placeholder="e.g. Philippines, USA" class="w-full px-3.5 py-2.5 rounded-xl bg-[#050A14] border border-slate-700 text-white placeholder:text-slate-500 focus:border-amber-400 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                        </div>
                    @endif
                    @if($campaign->referral_enabled && ($fieldCfg['referral_code'] ?? 'optional') !== 'disabled')
                        <div>
                            <label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Referral Code</label>
                            <input type="text" x-model="form.referral_code" placeholder="Optional" class="w-full px-3.5 py-2.5 rounded-xl bg-[#050A14] border border-slate-700 text-white font-mono placeholder:text-slate-500 focus:border-amber-400 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                        </div>
                    @endif
                </div>
                <button type="submit" :disabled="submitting"
                        class="aether-shimmer-btn w-full py-3.5 rounded-xl bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#D97706] hover:from-[#FEF08A] hover:to-[#B45309] text-[#3D1A00] font-cinzel font-black uppercase tracking-wider shadow-[0_4px_16px_rgba(245,158,11,0.45)] cursor-pointer disabled:opacity-50 transition-all border border-[#FEF9C3]/50">
                    <span x-text="submitting ? 'Inscribing...' : 'Confirm Pre-Registration'"></span>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Guild Master Registration Popup Modal -->
@if($campaign->guild_enabled)
<div x-show="openGuildModal" x-cloak x-transition.opacity.duration.200ms role="dialog" aria-modal="true" aria-label="Register a guild" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/80 backdrop-blur-md" @keydown.escape.window="openGuildModal = false">
    <div class="w-full max-w-2xl max-h-[calc(100dvh-1.5rem)] sm:max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl bg-gradient-to-b from-[#08152B] to-[#060D1A] border-2 border-amber-400/50 text-slate-100 shadow-[0_20px_60px_rgba(0,0,0,0.95)] ring-1 ring-white/10" @click.away="openGuildModal = false">
        <div class="px-6 py-4 bg-gradient-to-r from-[#0B1C38] via-[#10274E] to-[#0B1C38] border-b border-amber-400/30 flex items-center justify-between">
            <h3 class="font-cinzel font-bold text-base text-amber-200 uppercase tracking-wider">Become a Guild Master</h3>
            <button type="button" @click="openGuildModal = false" class="text-slate-400 hover:text-white transition-colors cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="{{ route('pre-register.guild.store', ['slug' => $campaign->slug]) }}" enctype="multipart/form-data" class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
            @csrf
            <div><label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Guild Name *</label><input type="text" name="name" required class="w-full px-3 py-2 rounded-xl bg-[#050A14] border border-slate-700 text-white focus:border-amber-400 focus:outline-none"></div>
            <div><label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Guild Leader Name *</label><input type="text" name="leader_name" required class="w-full px-3 py-2 rounded-xl bg-[#050A14] border border-slate-700 text-white focus:border-amber-400 focus:outline-none"></div>
            <div><label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Contact Email *</label><input type="email" name="contact_email" required class="w-full px-3 py-2 rounded-xl bg-[#050A14] border border-slate-700 text-white focus:border-amber-400 focus:outline-none"></div>
            <div><label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Guild Type</label><select name="guild_type" class="w-full px-3 py-2 rounded-xl bg-[#050A14] border border-slate-700 text-white focus:border-amber-400 focus:outline-none"><option value="Competitive WoE">Competitive WoE</option><option value="PvM / MVP">PvM / MVP</option><option value="Casual / Social">Casual / Social</option><option value="Hybrid">Hybrid</option></select></div>
            <div><label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Expected Members</label><input type="number" name="expected_members" value="30" min="1" max="500" required class="w-full px-3 py-2 rounded-xl bg-[#050A14] border border-slate-700 text-white focus:border-amber-400 focus:outline-none"></div>
            <div><label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Primary Language</label><input type="text" name="primary_language" value="English" required class="w-full px-3 py-2 rounded-xl bg-[#050A14] border border-slate-700 text-white focus:border-amber-400 focus:outline-none"></div>
            <div><label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Leader Reg Code (Optional)</label><input type="text" name="leader_registration_code" :value="regCode" class="w-full px-3 py-2 rounded-xl bg-[#050A14] border border-slate-700 text-white font-mono focus:border-amber-400 focus:outline-none"></div>
            <div><label class="block font-bold uppercase tracking-wider text-slate-300 mb-1">Guild Emblem</label><input type="file" name="emblem" accept="image/*" class="w-full px-3 py-1.5 rounded-xl bg-[#050A14] border border-slate-700 text-slate-300"></div>
            <div class="sm:col-span-2 pt-2">
                <button type="submit" class="aether-shimmer-btn w-full py-3.5 rounded-xl bg-gradient-to-r from-[#FDE047] via-[#F59E0B] to-[#D97706] text-[#3D1A00] font-cinzel font-black uppercase tracking-wider shadow-[0_4px_16px_rgba(245,158,11,0.45)] cursor-pointer border border-[#FEF9C3]/50">
                    Register Guild
                </button>
            </div>
        </form>
    </div>
</div>
@endif
