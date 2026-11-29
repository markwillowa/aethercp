@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Pre-Registration &amp; Campaign Manager</h1>
            <p class="text-xs text-slate-400 mt-1">Unified campaign management, registrations, milestones, early-bird tiers, guilds, referrals &amp; reward distribution.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($campaigns->isNotEmpty())
                <form method="GET" action="{{ route('admin.pre-registration.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <select name="campaign_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs text-white">
                        @foreach($campaigns as $c)
                            <option value="{{ $c->id }}" {{ $campaign && $campaign->id === $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ strtoupper($c->status) }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            @if($campaign)
                <a href="{{ route('admin.pre-registration.index', ['campaign_id' => $campaign->id, 'tab' => 'campaigns']) }}#section-images" class="px-3.5 py-2 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 border border-cyan-500/30 text-xs font-semibold text-cyan-300">
                    Section Images
                </a>
                <a href="{{ route('pre-register.campaign', ['slug' => $campaign->slug, 'preview' => 1]) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white">
                    Preview Public Page
                </a>
            @endif
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap gap-2 border-b border-slate-800 pb-3 text-xs">
        @php
            $tabs = [
                'overview' => 'Analytics',
                'campaigns' => 'Campaigns',
                'registrations' => 'Registrations',
                'milestones' => 'Milestones',
                'early_bird' => 'Early Bird',
                'guilds' => 'Guilds & Rewards',
                'referrals' => 'Referrals',
                'rewards' => 'Reward Engine',
                'faqs' => 'FAQs',
                'logs' => 'Audit Logs',
                'permissions' => 'Permissions',
            ];
        @endphp
        @foreach($tabs as $tKey => $tLabel)
            <a href="{{ route('admin.pre-registration.index', ['campaign_id' => $campaign?->id, 'tab' => $tKey]) }}"
               class="px-3.5 py-2 rounded-xl font-semibold transition-colors {{ $tab === $tKey ? 'bg-cyan-500/15 text-cyan-400 border border-cyan-500/30' : 'bg-slate-900 text-slate-400 hover:text-white border border-slate-800' }}">
                {{ $tLabel }}
            </a>
        @endforeach
    </div>

    @if($tab === 'overview')
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 text-xs">
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4"><span class="text-slate-400 block">Total Regs</span><strong class="text-xl text-white font-mono">{{ number_format($stats['total_regs']) }}</strong></div>
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4"><span class="text-slate-400 block">Today</span><strong class="text-xl text-cyan-400 font-mono">{{ number_format($stats['today_regs']) }}</strong></div>
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4"><span class="text-slate-400 block">Approved / Conv</span><strong class="text-xl text-emerald-400 font-mono">{{ number_format($stats['approved_regs'] + $stats['converted_regs']) }}</strong></div>
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4"><span class="text-slate-400 block">Milestones</span><strong class="text-xl text-amber-400 font-mono">{{ $stats['unlocked_milestones'] }} / {{ $stats['total_milestones'] }}</strong></div>
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4"><span class="text-slate-400 block">Guilds (App)</span><strong class="text-xl text-white font-mono">{{ $stats['approved_guilds'] }} / {{ $stats['total_guilds'] }}</strong></div>
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4"><span class="text-slate-400 block">Rewards Deliv.</span><strong class="text-xl text-emerald-400 font-mono">{{ $stats['rewards_delivered'] }} / {{ $stats['rewards_total'] }}</strong></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4">
                <h3 class="font-bold text-white text-sm">14-Day Registration Growth</h3>
                <div class="flex items-end gap-1.5 h-36 pt-4">
                    @php $maxDay = max(1, collect($stats['growth'])->max('count')); @endphp
                    @foreach($stats['growth'] as $g)
                        <div class="flex-1 flex flex-col items-center gap-1">
                            <div class="w-full bg-cyan-500/60 rounded-t" style="height: {{ max(4, round(($g['count'] / $maxDay) * 100)) }}%" title="{{ $g['date'] }}: {{ $g['count'] }}"></div>
                            <span class="text-[9px] text-slate-500 rotate-45 origin-left hidden sm:block">{{ $g['date'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Campaign Breakdown</h3>
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">Pending Regs: <strong class="text-white">{{ $stats['pending_regs'] }}</strong></div>
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">Rejected Regs: <strong class="text-red-400">{{ $stats['rejected_regs'] }}</strong></div>
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">Early Bird Claimed: <strong class="text-amber-400">{{ $stats['eb_claimed_slots'] }} / {{ $stats['eb_total_slots'] }}</strong></div>
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">Linked Guild Members: <strong class="text-cyan-400">{{ $stats['linked_members'] }}</strong></div>
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">CP Distributed: <strong class="text-emerald-400">{{ number_format($stats['cp_distributed']) }}</strong></div>
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">Failed Rewards: <strong class="text-red-400">{{ $stats['rewards_failed'] }}</strong></div>
                </div>
            </div>
        </div>

    @elseif($tab === 'campaigns')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4">
                <h3 class="font-bold text-white text-base">Create New Campaign</h3>
                <form method="POST" action="{{ route('admin.pre-registration.campaigns.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <input type="text" name="name" required placeholder="Campaign Name" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <input type="text" name="slug" placeholder="slug-optional" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono">
                    </div>
                    <textarea name="description" rows="2" placeholder="Campaign description..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"></textarea>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div><label class="text-[10px] text-slate-400">Status</label><select name="status" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"><option value="draft">Draft</option><option value="scheduled">Scheduled</option><option value="active">Active</option><option value="ended">Ended</option><option value="archived">Archived</option></select></div>
                        <div><label class="text-[10px] text-slate-400">Mode</label><select name="registration_mode" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"><option value="pre_reg_only">Mode A: Pre-Reg Only</option><option value="create_account">Mode B: Create rAthena Account</option></select></div>
                        <div>
                            <label class="text-[10px] text-cyan-400 font-bold">Theme</label>
                            <select name="theme" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-cyan-500/40 text-cyan-200 font-medium">
                                @foreach(\App\Models\PreRegistrationCampaign::availableThemes() as $tKey => $tCfg)
                                    <option value="{{ $tKey }}">{{ $tCfg['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label class="text-[10px] text-slate-400">Recalc Policy</label><select name="recalculation_policy" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"><option value="keep_unlocked">Keep Unlocked</option><option value="recalculate_eligible">Recalculate Eligible</option></select></div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div><label class="text-[10px] text-slate-400">Starts At</label><input type="datetime-local" name="starts_at" class="w-full px-2 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-white"></div>
                        <div><label class="text-[10px] text-slate-400">Ends At</label><input type="datetime-local" name="ends_at" class="w-full px-2 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-white"></div>
                        <div><label class="text-[10px] text-slate-400">Launch At</label><input type="datetime-local" name="launch_at" class="w-full px-2 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-white"></div>
                    </div>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_public" value="1" checked> Public</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="individual_enabled" value="1" checked> Individual</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="guild_enabled" value="1" checked> Guilds</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="referral_enabled" value="1" checked> Referrals</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="milestone_enabled" value="1" checked> Milestones</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="early_bird_enabled" value="1" checked> Early Bird</label>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-bold uppercase">Create Campaign</button>
                </form>
            </div>

            @if($campaign)
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-white text-base">Edit Selected Campaign</h3>
                    <form method="POST" action="{{ route('admin.pre-registration.campaigns.duplicate', $campaign) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-slate-200 font-semibold">Duplicate</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('admin.pre-registration.campaigns.update', $campaign) }}" class="space-y-3">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <input type="text" name="name" value="{{ $campaign->name }}" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <input type="text" name="slug" value="{{ $campaign->slug }}" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono">
                    </div>
                    <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">{{ $campaign->description }}</textarea>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="text-[10px] text-slate-400 block mb-0.5">Status</label>
                            <select name="status" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                                @foreach(['draft','scheduled','active','ended','archived'] as $st)
                                    <option value="{{ $st }}" {{ $campaign->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] text-slate-400 block mb-0.5">Mode</label>
                            <select name="registration_mode" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                                <option value="pre_reg_only" {{ $campaign->registration_mode === 'pre_reg_only' ? 'selected' : '' }}>Pre-Reg Only</option>
                                <option value="create_account" {{ $campaign->registration_mode === 'create_account' ? 'selected' : '' }}>Create rAthena Account</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] text-cyan-400 font-bold block mb-0.5">Landing Theme</label>
                            <select name="theme" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-cyan-500/50 text-cyan-200 font-semibold focus:border-cyan-400">
                                @foreach(\App\Models\PreRegistrationCampaign::availableThemes() as $tKey => $tCfg)
                                    <option value="{{ $tKey }}" {{ $campaign->getTheme() === $tKey ? 'selected' : '' }}>{{ $tCfg['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] text-slate-400 block mb-0.5">Recalc Policy</label>
                            <select name="recalculation_policy" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                                <option value="keep_unlocked" {{ $campaign->recalculation_policy === 'keep_unlocked' ? 'selected' : '' }}>Keep Unlocked</option>
                                <option value="recalculate_eligible" {{ $campaign->recalculation_policy === 'recalculate_eligible' ? 'selected' : '' }}>Recalculate Eligible</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_public" value="1" {{ $campaign->is_public ? 'checked' : '' }}> Public</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="individual_enabled" value="1" {{ $campaign->individual_enabled ? 'checked' : '' }}> Individual</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="guild_enabled" value="1" {{ $campaign->guild_enabled ? 'checked' : '' }}> Guilds</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="referral_enabled" value="1" {{ $campaign->referral_enabled ? 'checked' : '' }}> Referrals</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="milestone_enabled" value="1" {{ $campaign->milestone_enabled ? 'checked' : '' }}> Milestones</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="early_bird_enabled" value="1" {{ $campaign->early_bird_enabled ? 'checked' : '' }}> Early Bird</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="guild_rewards_enabled" value="1" {{ $campaign->guild_rewards_enabled ? 'checked' : '' }}> Guild Rewards</label>
                    </div>
                    <div id="section-images" class="pt-3 border-t border-slate-800 space-y-2.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-400 block">Per-Section Image URLs (Customize Landing Sections)</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div><label class="text-[10px] text-slate-400 block mb-0.5">Hero Background URL</label><input type="text" name="section_images[hero][image_url]" value="{{ $campaign->sectionImage('hero', 'image_url') }}" placeholder="Hero Background Image URL" class="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white text-[11px]"></div>
                            <div><label class="text-[10px] text-slate-400 block mb-0.5">Hero Character Art URL</label><input type="text" name="section_images[hero][char_url]" value="{{ $campaign->sectionImage('hero', 'char_url') }}" placeholder="Hero Character Art URL" class="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white text-[11px]"></div>
                            <div><label class="text-[10px] text-slate-400 block mb-0.5">Milestone Background URL</label><input type="text" name="section_images[milestones][image_url]" value="{{ $campaign->sectionImage('milestones', 'image_url') }}" placeholder="Milestone Background Image URL" class="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white text-[11px]"></div>
                            <div><label class="text-[10px] text-slate-400 block mb-0.5">Milestone Character Art URL</label><input type="text" name="section_images[milestones][char_url]" value="{{ $campaign->sectionImage('milestones', 'char_url') }}" placeholder="Milestone Character Art URL" class="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white text-[11px]"></div>
                            <div><label class="text-[10px] text-slate-400 block mb-0.5">Guild Recruitment Background URL</label><input type="text" name="section_images[guilds][image_url]" value="{{ $campaign->sectionImage('guilds', 'image_url') }}" placeholder="Guild Recruitment Background URL" class="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white text-[11px]"></div>
                            <div><label class="text-[10px] text-slate-400 block mb-0.5">Early Bird Background URL</label><input type="text" name="section_images[early_bird][image_url]" value="{{ $campaign->sectionImage('early_bird', 'image_url') }}" placeholder="Early Bird Background URL" class="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white text-[11px]"></div>
                            <div class="sm:col-span-2"><label class="text-[10px] text-slate-400 block mb-0.5">FAQ Background URL</label><input type="text" name="section_images[faq][image_url]" value="{{ $campaign->sectionImage('faq', 'image_url') }}" placeholder="FAQ Background URL" class="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white text-[11px]"></div>
                        </div>
                    </div>
                    <div class="pt-2">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-bold uppercase cursor-pointer shadow-lg transition-colors">Save Campaign Settings</button>
                    </div>
                </form>
            </div>
            @endif
        </div>

    @elseif($tab === 'registrations' && $campaign)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="GET" action="{{ route('admin.pre-registration.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
                    <input type="hidden" name="tab" value="registrations">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Username, email, code..." class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white">
                    <select name="reg_status" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white">
                        <option value="">All Statuses</option>
                        @foreach(['pending','approved','rejected','converted','cancelled'] as $rs)
                            <option value="{{ $rs }}" {{ request('reg_status') === $rs ? 'selected' : '' }}>{{ ucfirst($rs) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-cyan-500 text-slate-950 font-bold">Filter</button>
                </form>
                <a href="{{ route('admin.pre-registration.campaigns.export', ['campaign' => $campaign->id, 'dataset' => 'registrations']) }}" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Export CSV</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead><tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px]"><th class="py-2 px-3">Seq</th><th class="py-2 px-3">Code</th><th class="py-2 px-3">Username</th><th class="py-2 px-3">Email</th><th class="py-2 px-3">Status</th><th class="py-2 px-3">Account ID</th><th class="py-2 px-3 text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach($registrations as $r)
                            <tr>
                                <td class="py-2.5 px-3 font-mono">#{{ $r->sequence_number }}</td>
                                <td class="py-2.5 px-3 font-mono text-cyan-400">{{ $r->registration_code }}</td>
                                <td class="py-2.5 px-3 font-bold text-white">{{ $r->username }}</td>
                                <td class="py-2.5 px-3 text-slate-300">{{ $r->email }}</td>
                                <td class="py-2.5 px-3 uppercase font-bold">{{ $r->status }}</td>
                                <td class="py-2.5 px-3 font-mono">{{ $r->account_id ?: '—' }}</td>
                                <td class="py-2.5 px-3 text-right space-x-1">
                                    @if($r->status === 'pending')
                                        <form method="POST" action="{{ route('admin.pre-registration.registrations.approve', $r) }}" class="inline">@csrf<button class="px-2 py-1 rounded bg-emerald-600 text-white">Approve</button></form>
                                    @endif
                                    @if(!$r->account_id && !in_array($r->status, ['rejected','cancelled']))
                                        <form method="POST" action="{{ route('admin.pre-registration.registrations.convert', $r) }}" class="inline">@csrf<button class="px-2 py-1 rounded bg-cyan-600 text-white">Convert</button></form>
                                    @endif
                                    @if($r->status !== 'rejected')
                                        <form method="POST" action="{{ route('admin.pre-registration.registrations.reject', $r) }}" class="inline">@csrf<button class="px-2 py-1 rounded bg-red-700 text-white">Reject</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $registrations->links() }}
        </div>

    @elseif($tab === 'milestones' && $campaign)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Add Milestone</h3>
                <form method="POST" action="{{ route('admin.pre-registration.milestones.store', $campaign) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="text" name="title" required placeholder="Milestone Title" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    <input type="number" name="target_count" required min="1" placeholder="Target Registrations (e.g. 100)" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    <select name="reward_type" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"><option value="cash_points">Cash Points</option><option value="zeny">Zeny</option><option value="item">Ragnarok Item</option><option value="custom">Custom</option></select>
                    <input type="text" name="reward_name" required placeholder="Reward Name" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="item_id" placeholder="Item ID (if item)" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <input type="number" name="reward_quantity" value="50" min="1" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold">Add Milestone</button>
                </form>
            </div>
            <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Configured Milestones</h3>
                @foreach($campaign->milestones()->with('unlock')->get() as $m)
                    <div class="flex items-center justify-between bg-slate-950 border border-slate-800 rounded-xl p-3">
                        <div>
                            <strong class="text-white">{{ $m->title }}</strong> &bull; <span class="text-cyan-400 font-mono">Target: {{ $m->target_count }}</span>
                            <span class="block text-slate-400">{{ $m->unlock ? "Unlocked at {$m->unlock->unlocked_at}" : 'Locked' }}</span>
                        </div>
                        <form method="POST" action="{{ route('admin.pre-registration.milestones.delete', $m) }}">@csrf @method('DELETE')<button class="px-2.5 py-1 rounded bg-red-800 text-white">Delete</button></form>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif($tab === 'early_bird' && $campaign)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Add Early Bird Tier</h3>
                <form method="POST" action="{{ route('admin.pre-registration.early-bird.store', $campaign) }}" class="space-y-3">
                    @csrf
                    <input type="text" name="name" required placeholder="Tier Name (e.g. First 50)" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    <input type="number" name="max_slots" required min="1" placeholder="Max Slots (e.g. 50)" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    <select name="reward_type" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"><option value="cash_points">Cash Points</option><option value="zeny">Zeny</option><option value="item">Ragnarok Item</option><option value="custom">Custom</option></select>
                    <input type="text" name="reward_name" required placeholder="Reward Name" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="item_id" placeholder="Item ID (if item)" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <input type="number" name="reward_quantity" value="100" min="1" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold">Add Tier</button>
                </form>
            </div>
            <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Early Bird Allocations</h3>
                @foreach($campaign->earlyBirdTiers()->withCount('qualifiedClaims')->get() as $t)
                    <div class="flex items-center justify-between bg-slate-950 border border-slate-800 rounded-xl p-3">
                        <div>
                            <strong class="text-white">{{ $t->name }}</strong> &bull; <span class="text-amber-400 font-mono">{{ $t->qualified_claims_count }} / {{ $t->max_slots }} Claimed</span>
                        </div>
                        <form method="POST" action="{{ route('admin.pre-registration.early-bird.delete', $t) }}">@csrf @method('DELETE')<button class="px-2.5 py-1 rounded bg-red-800 text-white">Delete</button></form>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif($tab === 'guilds' && $campaign)
        <div class="space-y-6 text-xs">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4">
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-white text-sm">Registered Guilds</h3>
                    <a href="{{ route('admin.pre-registration.campaigns.export', ['campaign' => $campaign->id, 'dataset' => 'guilds']) }}" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Export Guilds CSV</a>
                </div>
                <table class="w-full text-left border-collapse">
                    <thead><tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px]"><th class="py-2 px-3">Guild</th><th class="py-2 px-3">Leader</th><th class="py-2 px-3">Members (Linked / Est)</th><th class="py-2 px-3">Status</th><th class="py-2 px-3 text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach($guilds as $g)
                            <tr>
                                <td class="py-2.5 px-3 font-bold text-white">{{ $g->name }}</td>
                                <td class="py-2.5 px-3 text-slate-300">{{ $g->leader_name }}</td>
                                <td class="py-2.5 px-3 font-mono">{{ $g->approved_memberships_count }} / {{ $g->expected_members }}</td>
                                <td class="py-2.5 px-3 uppercase font-bold">{{ $g->status }}</td>
                                <td class="py-2.5 px-3 text-right space-x-1">
                                    @if($g->status === 'pending')
                                        <form method="POST" action="{{ route('admin.pre-registration.guilds.approve', $g) }}" class="inline">@csrf<button class="px-2 py-1 rounded bg-emerald-600 text-white">Approve</button></form>
                                        <form method="POST" action="{{ route('admin.pre-registration.guilds.reject', $g) }}" class="inline">@csrf<button class="px-2 py-1 rounded bg-red-700 text-white">Reject</button></form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.pre-registration.guilds.featured', $g) }}" class="inline">@csrf<button class="px-2 py-1 rounded bg-slate-800 text-amber-300">{{ $g->is_featured ? 'Unfeature' : 'Feature' }}</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                    <h3 class="font-bold text-white text-sm">Add Guild Reward Rule</h3>
                    <form method="POST" action="{{ route('admin.pre-registration.guild-rewards.store', $campaign) }}" class="space-y-3">
                        @csrf
                        <input type="text" name="title" required placeholder="Rule Title" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_linked_members" value="5" min="1" required placeholder="Min Linked" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                            <input type="number" name="min_verified_members" value="3" min="0" required placeholder="Min Verified" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        </div>
                        <select name="delivery_mode" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"><option value="leader">Guild Leader Only</option><option value="members">Each Linked Member</option></select>
                        <select name="reward_type" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"><option value="cash_points">Cash Points</option><option value="zeny">Zeny</option><option value="item">Ragnarok Item</option><option value="custom">Custom</option></select>
                        <input type="text" name="reward_name" required placeholder="Reward Name" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="item_id" placeholder="Item ID (if item)" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                            <input type="number" name="reward_quantity" value="100" min="1" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        </div>
                        <button type="submit" class="w-full py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold">Add Guild Reward</button>
                    </form>
                </div>
                <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-2">
                    <h3 class="font-bold text-white text-sm">Configured Guild Rewards</h3>
                    @foreach($campaign->guildRewards as $gr)
                        <div class="bg-slate-950 border border-slate-800 rounded-xl p-3 flex justify-between">
                            <div><strong class="text-white">{{ $gr->title }}</strong> <span class="text-slate-400">({{ $gr->delivery_mode }} &bull; Min {{ $gr->min_linked_members }} linked / {{ $gr->min_verified_members }} verified)</span></div>
                            <span class="text-emerald-400 font-bold">{{ $gr->is_enabled ? 'Enabled' : 'Disabled' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    @elseif($tab === 'referrals' && $campaign)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4 text-xs">
            <h3 class="font-bold text-white text-sm">Referral Tracking</h3>
            <table class="w-full text-left border-collapse">
                <thead><tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px]"><th class="py-2 px-3">Referrer</th><th class="py-2 px-3">Referred</th><th class="py-2 px-3">Status</th><th class="py-2 px-3">Eligible</th><th class="py-2 px-3">Date</th></tr></thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach($referrals as $ref)
                        <tr>
                            <td class="py-2 px-3 text-white font-semibold">{{ $ref->referrer?->username }}</td>
                            <td class="py-2 px-3 text-slate-300">{{ $ref->referred?->username }}</td>
                            <td class="py-2 px-3 uppercase font-bold">{{ $ref->status }}</td>
                            <td class="py-2 px-3">{{ $ref->is_eligible ? 'Yes' : 'No' }}</td>
                            <td class="py-2 px-3 font-mono text-slate-400">{{ $ref->created_at }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $referrals->links() }}
        </div>

    @elseif($tab === 'rewards' && $campaign)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-bold text-white text-sm">Unified Reward Distribution Ledger</h3>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('admin.pre-registration.distributions.process', $campaign) }}">
                        @csrf
                        <button class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white font-bold">Process Eligible Rewards</button>
                    </form>
                    <form method="POST" action="{{ route('admin.pre-registration.distributions.process', $campaign) }}">
                        @csrf
                        <input type="hidden" name="retry_failed" value="1">
                        <button class="px-3.5 py-2 rounded-xl bg-amber-600 text-white font-bold">Retry Failed</button>
                    </form>
                    <a href="{{ route('admin.pre-registration.campaigns.export', ['campaign' => $campaign->id, 'dataset' => 'rewards']) }}" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white font-semibold">Export CSV</a>
                </div>
            </div>
            <table class="w-full text-left border-collapse">
                <thead><tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px]"><th class="py-2 px-3">Source</th><th class="py-2 px-3">Account</th><th class="py-2 px-3">Reward</th><th class="py-2 px-3">Status</th><th class="py-2 px-3">Attempts</th><th class="py-2 px-3 text-right">Action</th></tr></thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach($distributions as $d)
                        <tr>
                            <td class="py-2 px-3 uppercase font-mono">{{ $d->source_type }}</td>
                            <td class="py-2 px-3 font-mono">{{ $d->account_id ?: 'Unlinked' }}</td>
                            <td class="py-2 px-3 text-white font-semibold">{{ $d->reward_quantity }}x {{ $d->reward_name }}</td>
                            <td class="py-2 px-3 uppercase font-bold">{{ $d->status }}</td>
                            <td class="py-2 px-3 font-mono">{{ $d->attempt_count }}</td>
                            <td class="py-2 px-3 text-right">
                                @if(in_array($d->status, ['eligible', 'failed']))
                                    <form method="POST" action="{{ route('admin.pre-registration.distributions.retry', $d) }}" class="inline">@csrf<button class="px-2 py-1 rounded bg-cyan-600 text-white">Deliver</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $distributions->links() }}
        </div>

    @elseif($tab === 'faqs' && $campaign)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Add Campaign FAQ</h3>
                <form method="POST" action="{{ route('admin.pre-registration.faqs.store', $campaign) }}" class="space-y-3">
                    @csrf
                    <input type="text" name="question" required placeholder="Question" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                    <textarea name="answer" required rows="3" placeholder="Answer" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white"></textarea>
                    <button type="submit" class="w-full py-2 rounded-xl bg-cyan-500 text-slate-950 font-bold">Add FAQ</button>
                </form>
            </div>
            <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                @foreach($campaign->faqs as $faq)
                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-3 flex justify-between items-start gap-3">
                        <div><strong class="text-white block">{{ $faq->question }}</strong><p class="text-slate-400 mt-1">{{ $faq->answer }}</p></div>
                        <form method="POST" action="{{ route('admin.pre-registration.faqs.delete', $faq) }}">@csrf @method('DELETE')<button class="px-2 py-1 rounded bg-red-800 text-white">Delete</button></form>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif($tab === 'logs' && $campaign)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-2 text-xs">
            <h3 class="font-bold text-white text-sm mb-3">Campaign Audit Logs</h3>
            @foreach($logs as $log)
                <div class="flex items-center justify-between bg-slate-950 border border-slate-800 rounded-lg px-3 py-2">
                    <div><span class="font-mono text-cyan-400 mr-2">[{{ $log->event_type }}]</span><span class="text-slate-200">{{ $log->description }}</span></div>
                    <span class="text-slate-500 font-mono">{{ $log->created_at }}</span>
                </div>
            @endforeach
        </div>

    @elseif($tab === 'permissions')
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 max-w-2xl space-y-4 text-xs">
            <h3 class="font-bold text-white text-sm">Staff Permissions (Pre-Registration Module)</h3>
            <form method="POST" action="{{ route('admin.pre-registration.permissions.update') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($staffPermissions as $pKey => $pLabel)
                        <label class="flex items-center gap-2 bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-slate-200">
                            <input type="checkbox" name="permissions[]" value="{{ $pKey }}" {{ in_array($pKey, $savedStaffPerms, true) ? 'checked' : '' }}>
                            <span>{{ $pLabel }}</span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-bold">Save Permissions</button>
            </form>
        </div>
    @endif
</div>
@endsection
