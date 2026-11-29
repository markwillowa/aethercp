<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PreRegistration;
use App\Models\PreRegistrationActivityLog;
use App\Models\PreRegistrationCampaign;
use App\Models\PreRegistrationEarlyBirdTier;
use App\Models\PreRegistrationFaq;
use App\Models\PreRegistrationGuild;
use App\Models\PreRegistrationGuildMembership;
use App\Models\PreRegistrationGuildReward;
use App\Models\PreRegistrationMilestone;
use App\Models\PreRegistrationReferral;
use App\Models\PreRegistrationRewardDistribution;
use App\Models\SiteSetting;
use App\Services\PreRegistration\PreRegistrationGuildService;
use App\Services\PreRegistration\PreRegistrationRewardService;
use App\Services\PreRegistration\PreRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPreRegistrationController extends Controller
{
    public const STAFF_PERMISSIONS = [
        'view_dashboard' => 'View Pre-Registration Dashboard',
        'manage_campaigns' => 'Manage Campaigns',
        'manage_registrations' => 'Manage Individual Registrations',
        'approve_registrations' => 'Approve / Reject / Convert Registrations',
        'manage_milestones' => 'Manage Milestones',
        'manage_early_bird' => 'Manage Early Bird Rewards',
        'manage_guilds' => 'Manage Guild Registrations',
        'manage_guild_memberships' => 'Manage Guild Memberships',
        'manage_referrals' => 'Manage Referrals',
        'manage_rewards' => 'Manage Reward Distribution',
        'view_analytics' => 'View Campaign Analytics',
        'export_data' => 'Export Campaign Data',
    ];

    public function __construct(
        protected PreRegistrationService $preRegService,
        protected PreRegistrationGuildService $guildService,
        protected PreRegistrationRewardService $rewardService
    ) {}

    protected function authorizePerm(string $permission): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasPreRegistrationPermission($permission)) {
            abort(403, "Missing permission: {$permission}");
        }
    }

    public function index(Request $request)
    {
        $this->authorizePerm('view_dashboard');

        $campaigns = PreRegistrationCampaign::orderByDesc('id')->get();
        $selectedCampaignId = (int) $request->query('campaign_id', $campaigns->first()?->id ?? 0);
        $campaign = $selectedCampaignId ? $campaigns->firstWhere('id', $selectedCampaignId) : $campaigns->first();
        $tab = $request->query('tab', 'overview');

        $stats = $this->buildAnalytics($campaign);

        $registrations = collect();
        $guilds = collect();
        $referrals = collect();
        $distributions = collect();
        $logs = collect();

        if ($campaign) {
            $regQuery = $campaign->registrations()->latest();
            if ($q = trim((string) $request->query('q', ''))) {
                $regQuery->where(function ($sub) use ($q) {
                    $sub->where('username', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('registration_code', 'like', "%{$q}%");
                });
            }
            if ($regStatus = $request->query('reg_status')) {
                $regQuery->where('status', $regStatus);
            }
            $registrations = $regQuery->paginate(20, ['*'], 'reg_page')->withQueryString();

            $guildQuery = $campaign->guilds()->withCount('approvedMemberships')->latest();
            if ($gq = trim((string) $request->query('guild_q', ''))) {
                $guildQuery->where('name', 'like', "%{$gq}%");
            }
            if ($gStatus = $request->query('guild_status')) {
                $guildQuery->where('status', $gStatus);
            }
            $guilds = $guildQuery->paginate(15, ['*'], 'guild_page')->withQueryString();

            $referrals = PreRegistrationReferral::where('campaign_id', $campaign->id)
                ->with(['referrer', 'referred'])
                ->latest()
                ->paginate(20, ['*'], 'ref_page')
                ->withQueryString();

            $distQuery = $campaign->rewardDistributions()->with(['registration', 'guild'])->latest();
            if ($distStatus = $request->query('dist_status')) {
                $distQuery->where('status', $distStatus);
            }
            if ($distSource = $request->query('dist_source')) {
                $distQuery->where('source_type', $distSource);
            }
            $distributions = $distQuery->paginate(25, ['*'], 'dist_page')->withQueryString();

            $logs = $campaign->activityLogs()->limit(60)->get();
        }

        $staffPermissions = self::STAFF_PERMISSIONS;
        $savedStaffPerms = json_decode((string) SiteSetting::get('prereg_staff_permissions', '[]'), true) ?: [];

        return view('admin.pre-registration.index', compact(
            'campaigns',
            'campaign',
            'tab',
            'stats',
            'registrations',
            'guilds',
            'referrals',
            'distributions',
            'logs',
            'staffPermissions',
            'savedStaffPerms'
        ));
    }

    protected function buildAnalytics(?PreRegistrationCampaign $campaign): array
    {
        if (!$campaign) {
            return [
                'total_regs' => 0, 'today_regs' => 0, 'pending_regs' => 0,
                'approved_regs' => 0, 'rejected_regs' => 0, 'converted_regs' => 0,
                'eligible_regs' => 0, 'growth' => [],
                'total_milestones' => 0, 'unlocked_milestones' => 0, 'next_milestone' => null, 'remaining_to_next' => 0,
                'eb_total_slots' => 0, 'eb_claimed_slots' => 0, 'eb_remaining_slots' => 0,
                'total_guilds' => 0, 'approved_guilds' => 0, 'pending_guilds' => 0, 'rejected_guilds' => 0,
                'linked_members' => 0, 'estimated_members' => 0,
                'rewards_total' => 0, 'rewards_delivered' => 0, 'rewards_pending' => 0, 'rewards_failed' => 0,
                'cp_distributed' => 0, 'items_distributed' => 0,
            ];
        }

        $eligibleCount = $campaign->eligibleRegistrations()->count();
        $milestones = $campaign->milestones()->with('unlock')->get();
        $unlockedMilestones = $milestones->filter(fn($m) => $m->unlock !== null)->count();
        $nextMilestone = $milestones->first(fn($m) => $m->is_enabled && $m->unlock === null && $m->target_count > $eligibleCount);

        $tiers = $campaign->earlyBirdTiers()->withCount('qualifiedClaims')->get();
        $ebTotal = $tiers->sum('max_slots');
        $ebClaimed = $tiers->sum('qualified_claims_count');

        $regCounts = $campaign->registrations()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $guildCounts = $campaign->guilds()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $distCounts = $campaign->rewardDistributions()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $growthMap = $campaign->registrations()
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as reg_date, COUNT(*) as cnt')
            ->groupBy('reg_date')
            ->pluck('cnt', 'reg_date');

        $growth = [];
        for ($d = 13; $d >= 0; $d--) {
            $day = now()->subDays($d)->format('Y-m-d');
            $growth[] = [
                'date' => now()->subDays($d)->format('M d'),
                'count' => (int) ($growthMap[$day] ?? 0),
            ];
        }

        return [
            'total_regs' => (int) $regCounts->sum(),
            'today_regs' => (int) ($growthMap[now()->format('Y-m-d')] ?? 0),
            'pending_regs' => (int) ($regCounts['pending'] ?? 0),
            'approved_regs' => (int) ($regCounts['approved'] ?? 0),
            'rejected_regs' => (int) ($regCounts['rejected'] ?? 0),
            'converted_regs' => (int) ($regCounts['converted'] ?? 0),
            'eligible_regs' => $eligibleCount,
            'growth' => $growth,
            'total_milestones' => $milestones->count(),
            'unlocked_milestones' => $unlockedMilestones,
            'next_milestone' => $nextMilestone,
            'remaining_to_next' => $nextMilestone ? max(0, $nextMilestone->target_count - $eligibleCount) : 0,
            'eb_total_slots' => $ebTotal,
            'eb_claimed_slots' => $ebClaimed,
            'eb_remaining_slots' => max(0, $ebTotal - $ebClaimed),
            'total_guilds' => (int) $guildCounts->sum(),
            'approved_guilds' => (int) ($guildCounts['approved'] ?? 0),
            'pending_guilds' => (int) ($guildCounts['pending'] ?? 0),
            'rejected_guilds' => (int) ($guildCounts['rejected'] ?? 0),
            'linked_members' => PreRegistrationGuildMembership::where('campaign_id', $campaign->id)->where('status', 'approved')->count(),
            'estimated_members' => (int) $campaign->guilds()->where('status', 'approved')->sum('expected_members'),
            'rewards_total' => (int) $distCounts->sum(),
            'rewards_delivered' => (int) ($distCounts['delivered'] ?? 0),
            'rewards_pending' => (int) (($distCounts['pending_eligibility'] ?? 0) + ($distCounts['eligible'] ?? 0)),
            'rewards_failed' => (int) ($distCounts['failed'] ?? 0),
            'cp_distributed' => (int) $campaign->rewardDistributions()->where('status', 'delivered')->where('reward_type', 'cash_points')->sum('reward_quantity'),
            'items_distributed' => (int) $campaign->rewardDistributions()->where('status', 'delivered')->where('reward_type', 'item')->sum('reward_quantity'),
        ];
    }

    public function storeCampaign(Request $request)
    {
        $this->authorizePerm('manage_campaigns');

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => 'nullable|string|max:160',
            'description' => 'nullable|string',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'launch_at' => 'nullable|date',
            'capacity' => 'nullable|integer|min:1',
            'status' => 'required|in:draft,scheduled,active,ended,archived',
            'registration_mode' => 'required|in:pre_reg_only,create_account',
            'theme' => 'nullable|string|max:60',
            'recalculation_policy' => 'required|in:keep_unlocked,recalculate_eligible',
            'banner_file' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'logo_file' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:1024',
        ]);

        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);
        $data['theme'] = $request->input('theme') ?: 'default';
        $data['is_public'] = $request->boolean('is_public');
        $data['individual_enabled'] = $request->boolean('individual_enabled', true);
        $data['guild_enabled'] = $request->boolean('guild_enabled', true);
        $data['referral_enabled'] = $request->boolean('referral_enabled', true);
        $data['milestone_enabled'] = $request->boolean('milestone_enabled', true);
        $data['early_bird_enabled'] = $request->boolean('early_bird_enabled', true);
        $data['guild_rewards_enabled'] = $request->boolean('guild_rewards_enabled', true);
        $data['restrict_guild_leave'] = $request->boolean('restrict_guild_leave');
        $data['field_config'] = $request->input('field_config', PreRegistrationCampaign::defaultFieldConfig());
        $data['section_config'] = PreRegistrationCampaign::defaultSectionConfig();
        $data['notification_config'] = PreRegistrationCampaign::defaultNotificationConfig();
        $data['created_by'] = Auth::id();

        try {
            $this->preRegService->validateCampaignConflict($data);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($request->hasFile('banner_file')) {
            $data['banner_url'] = Storage::url($request->file('banner_file')->store('pre-registration/banners', 'public'));
        }
        if ($request->hasFile('logo_file')) {
            $data['logo_url'] = Storage::url($request->file('logo_file')->store('pre-registration/logos', 'public'));
        }

        $campaign = PreRegistrationCampaign::create($data);

        return redirect()->route('admin.pre-registration.index', ['campaign_id' => $campaign->id, 'tab' => 'campaigns'])
            ->with('success', "Campaign '{$campaign->name}' created.");
    }

    public function updateCampaign(Request $request, PreRegistrationCampaign $campaign)
    {
        $this->authorizePerm('manage_campaigns');

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => 'required|string|max:160',
            'description' => 'nullable|string',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
            'launch_at' => 'nullable|date',
            'capacity' => 'nullable|integer|min:1',
            'status' => 'required|in:draft,scheduled,active,ended,archived',
            'registration_mode' => 'required|in:pre_reg_only,create_account',
            'theme' => 'nullable|string|max:60',
            'recalculation_policy' => 'required|in:keep_unlocked,recalculate_eligible',
        ]);

        $data['slug'] = Str::slug($data['slug']);
        if ($request->has('theme')) {
            $data['theme'] = $request->input('theme') ?: 'default';
        }
        $data['is_public'] = $request->boolean('is_public');
        $data['individual_enabled'] = $request->boolean('individual_enabled');
        $data['guild_enabled'] = $request->boolean('guild_enabled');
        $data['referral_enabled'] = $request->boolean('referral_enabled');
        $data['milestone_enabled'] = $request->boolean('milestone_enabled');
        $data['early_bird_enabled'] = $request->boolean('early_bird_enabled');
        $data['guild_rewards_enabled'] = $request->boolean('guild_rewards_enabled');
        $data['restrict_guild_leave'] = $request->boolean('restrict_guild_leave');

        if ($request->has('field_config')) {
            $data['field_config'] = $request->input('field_config');
        }
        // Disabled URL inputs (while an upload or reset is pending) are not submitted, so check all three keys.
        $hasSectionImages = $request->has('section_images')
            || $request->has('section_images_reset')
            || $request->hasFile('section_image_files');
        if ($hasSectionImages) {
            $this->validateSectionImages($request);
        }
        if ($request->has('referral_reward_type')) {
            $data['referral_reward_config'] = [
                'rewards' => [[
                    'type' => $request->input('referral_reward_type', 'cash_points'),
                    'name' => $request->input('referral_reward_name', 'Referral Bonus'),
                    'item_id' => $request->input('referral_reward_item_id'),
                    'quantity' => max(1, (int) $request->input('referral_reward_quantity', 25)),
                ]],
            ];
        }

        try {
            $this->preRegService->validateCampaignConflict($data, $campaign);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        // Store uploads only after every check has passed, so a rejected save leaves no orphaned files.
        if ($hasSectionImages) {
            $data['section_config'] = $this->mergeSectionImages($request, $campaign);
        }

        $campaign->update($data);

        return back()->with('success', "Campaign '{$campaign->name}' updated.");
    }

    private function validateSectionImages(Request $request): void
    {
        $rules = [];
        $names = [];
        foreach (PreRegistrationCampaign::sectionImageSlots() as $slot) {
            $s = $slot['section'];
            $f = $slot['field'];
            $rules["section_images.{$s}.{$f}"] = [
                'nullable', 'string', 'max:2048',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $value = trim((string) $value);
                    if ($value !== '' && !str_starts_with($value, '/') && !preg_match('#^https?://#i', $value)) {
                        $fail('Image URLs must start with http://, https:// or /.');
                    }
                },
            ];
            $rules["section_image_files.{$s}.{$f}"] = 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120';
            $names["section_images.{$s}.{$f}"] = $slot['label'] . ' URL';
            $names["section_image_files.{$s}.{$f}"] = $slot['label'] . ' image';
        }

        $request->validate($rules, [], $names);
    }

    /**
     * Apply the "Section Images" inputs to section_config. Per slot: reset clears it (theme fallback is used),
     * an uploaded file wins over a typed URL, otherwise the typed URL is kept (empty = cleared).
     */
    private function mergeSectionImages(Request $request, PreRegistrationCampaign $campaign): array
    {
        $sections = $campaign->section_config ?? PreRegistrationCampaign::defaultSectionConfig();

        foreach (PreRegistrationCampaign::sectionImageSlots() as $slot) {
            $s = $slot['section'];
            $f = $slot['field'];
            $idx = collect($sections)->search(fn ($sec) => ($sec['key'] ?? null) === $s);
            if ($idx === false) {
                continue;
            }

            if ($request->boolean("section_images_reset.{$s}.{$f}")) {
                $sections[$idx][$f] = null;
            } elseif ($request->hasFile("section_image_files.{$s}.{$f}")) {
                $path = $request->file("section_image_files.{$s}.{$f}")->store('pre-registration/sections', 'public');
                $sections[$idx][$f] = Storage::url($path);
            } elseif ($request->has("section_images.{$s}.{$f}")) {
                $sections[$idx][$f] = trim((string) $request->input("section_images.{$s}.{$f}")) ?: null;
            }
        }

        return $sections;
    }

    public function duplicateCampaign(PreRegistrationCampaign $campaign)
    {
        $this->authorizePerm('manage_campaigns');
        $copy = $this->preRegService->duplicateCampaign($campaign, Auth::id());
        return redirect()->route('admin.pre-registration.index', ['campaign_id' => $copy->id, 'tab' => 'campaigns'])
            ->with('success', "Campaign duplicated as '{$copy->name}'.");
    }

    public function approveRegistration(PreRegistration $registration)
    {
        $this->authorizePerm('approve_registrations');
        $this->preRegService->approveRegistration($registration, Auth::id());
        return back()->with('success', "Registration {$registration->registration_code} approved.");
    }

    public function rejectRegistration(Request $request, PreRegistration $registration)
    {
        $this->authorizePerm('approve_registrations');
        $this->preRegService->rejectRegistration($registration, $request->input('reason'), Auth::id());
        return back()->with('success', "Registration {$registration->registration_code} rejected.");
    }

    public function convertRegistration(PreRegistration $registration)
    {
        $this->authorizePerm('approve_registrations');
        try {
            $converted = $this->preRegService->convertToGameAccount($registration, null, Auth::id());
            return back()->with('success', "Converted {$converted->registration_code} to Account #{$converted->account_id}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function bulkRegistrations(Request $request)
    {
        $this->authorizePerm('approve_registrations');
        $request->validate([
            'action' => 'required|in:approve,reject,convert',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $regs = PreRegistration::whereIn('id', $request->input('ids'))->get();
        $count = 0;
        foreach ($regs as $reg) {
            try {
                if ($request->input('action') === 'approve') {
                    $this->preRegService->approveRegistration($reg, Auth::id());
                } elseif ($request->input('action') === 'reject') {
                    $this->preRegService->rejectRegistration($reg, 'Bulk rejected', Auth::id());
                } elseif ($request->input('action') === 'convert') {
                    $this->preRegService->convertToGameAccount($reg, null, Auth::id());
                }
                $count++;
            } catch (\Throwable) {
            }
        }

        return back()->with('success', "Bulk action '{$request->input('action')}' completed for {$count} registrations.");
    }

    public function storeMilestone(Request $request, PreRegistrationCampaign $campaign)
    {
        $this->authorizePerm('manage_milestones');
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'target_count' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'reward_type' => 'required|in:cash_points,zeny,item,custom',
            'reward_name' => 'required|string|max:150',
            'item_id' => 'nullable|integer|min:1',
            'reward_quantity' => 'required|integer|min:1',
            'sort_order' => 'nullable|integer',
            'reward_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:1024',
        ]);

        $imgUrl = $request->hasFile('reward_image')
            ? Storage::url($request->file('reward_image')->store('pre-registration/rewards', 'public'))
            : null;

        PreRegistrationMilestone::create([
            'campaign_id' => $campaign->id,
            'title' => $data['title'],
            'target_count' => $data['target_count'],
            'description' => $data['description'] ?? null,
            'reward_image_url' => $imgUrl,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_enabled' => true,
            'rewards' => [[
                'type' => $data['reward_type'],
                'name' => $data['reward_name'],
                'item_id' => $data['item_id'] ?? null,
                'quantity' => $data['reward_quantity'],
                'image_url' => $imgUrl,
            ]],
        ]);

        $this->rewardService->evaluateMilestones($campaign);
        return back()->with('success', 'Milestone created.');
    }

    public function deleteMilestone(PreRegistrationMilestone $milestone)
    {
        $this->authorizePerm('manage_milestones');
        $milestone->delete();
        return back()->with('success', 'Milestone removed.');
    }

    public function storeEarlyBirdTier(Request $request, PreRegistrationCampaign $campaign)
    {
        $this->authorizePerm('manage_early_bird');
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'max_slots' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'reward_type' => 'required|in:cash_points,zeny,item,custom',
            'reward_name' => 'required|string|max:150',
            'item_id' => 'nullable|integer|min:1',
            'reward_quantity' => 'required|integer|min:1',
            'sort_order' => 'nullable|integer',
        ]);

        PreRegistrationEarlyBirdTier::create([
            'campaign_id' => $campaign->id,
            'name' => $data['name'],
            'max_slots' => $data['max_slots'],
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_enabled' => true,
            'rewards' => [[
                'type' => $data['reward_type'],
                'name' => $data['reward_name'],
                'item_id' => $data['item_id'] ?? null,
                'quantity' => $data['reward_quantity'],
            ]],
        ]);

        $this->rewardService->evaluateEarlyBirdTiers($campaign);
        return back()->with('success', 'Early Bird tier created.');
    }

    public function deleteEarlyBirdTier(PreRegistrationEarlyBirdTier $tier)
    {
        $this->authorizePerm('manage_early_bird');
        $tier->delete();
        return back()->with('success', 'Early Bird tier removed.');
    }

    public function approveGuild(PreRegistrationGuild $guild)
    {
        $this->authorizePerm('manage_guilds');
        $this->guildService->approveGuild($guild, Auth::id());
        return back()->with('success', "Guild '{$guild->name}' approved.");
    }

    public function rejectGuild(Request $request, PreRegistrationGuild $guild)
    {
        $this->authorizePerm('manage_guilds');
        $this->guildService->rejectGuild($guild, $request->input('internal_notes'), Auth::id());
        return back()->with('success', "Guild '{$guild->name}' rejected.");
    }

    public function toggleGuildFeatured(PreRegistrationGuild $guild)
    {
        $this->authorizePerm('manage_guilds');
        $guild->update(['is_featured' => !$guild->is_featured]);
        return back()->with('success', 'Guild featured status updated.');
    }

    public function storeGuildReward(Request $request, PreRegistrationCampaign $campaign)
    {
        $this->authorizePerm('manage_guilds');
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'min_linked_members' => 'required|integer|min:1',
            'min_verified_members' => 'required|integer|min:0',
            'delivery_mode' => 'required|in:leader,members',
            'reward_type' => 'required|in:cash_points,zeny,item,custom',
            'reward_name' => 'required|string|max:150',
            'item_id' => 'nullable|integer|min:1',
            'reward_quantity' => 'required|integer|min:1',
        ]);

        PreRegistrationGuildReward::create([
            'campaign_id' => $campaign->id,
            'title' => $data['title'],
            'min_linked_members' => $data['min_linked_members'],
            'min_verified_members' => $data['min_verified_members'],
            'delivery_mode' => $data['delivery_mode'],
            'is_enabled' => true,
            'rewards' => [[
                'type' => $data['reward_type'],
                'name' => $data['reward_name'],
                'item_id' => $data['item_id'] ?? null,
                'quantity' => $data['reward_quantity'],
            ]],
        ]);

        $this->rewardService->evaluateGuildRewards($campaign);
        return back()->with('success', 'Guild reward rule created.');
    }

    public function processDistributions(Request $request, PreRegistrationCampaign $campaign)
    {
        $this->authorizePerm('manage_rewards');
        $res = $this->rewardService->processCampaignDistributions($campaign, $request->boolean('retry_failed'));
        return back()->with('success', "Processed {$res['processed']} reward distributions: {$res['delivered']} delivered, {$res['failed']} failed.");
    }

    public function retryDistribution(PreRegistrationRewardDistribution $distribution)
    {
        $this->authorizePerm('manage_rewards');
        $updated = $this->rewardService->deliverDistribution($distribution);
        return back()->with(
            $updated->status === 'delivered' ? 'success' : 'error',
            $updated->status === 'delivered' ? "Distribution #{$updated->id} delivered." : "Retry failed: {$updated->failure_reason}"
        );
    }

    public function storeFaq(Request $request, PreRegistrationCampaign $campaign)
    {
        $this->authorizePerm('manage_campaigns');
        $data = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:3000',
            'sort_order' => 'nullable|integer',
        ]);
        PreRegistrationFaq::create([
            'campaign_id' => $campaign->id,
            'question' => $data['question'],
            'answer' => $data['answer'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => true,
        ]);
        return back()->with('success', 'FAQ added.');
    }

    public function deleteFaq(PreRegistrationFaq $faq)
    {
        $this->authorizePerm('manage_campaigns');
        $faq->delete();
        return back()->with('success', 'FAQ deleted.');
    }

    public function updatePermissions(Request $request)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only full administrators can update staff permissions.');
        }
        $perms = array_values(array_intersect(
            (array) $request->input('permissions', []),
            array_keys(self::STAFF_PERMISSIONS)
        ));
        SiteSetting::set('prereg_staff_permissions', json_encode($perms));
        return back()->with('success', 'Pre-Registration staff permissions updated.');
    }

    public function exportCsv(Request $request, PreRegistrationCampaign $campaign): StreamedResponse
    {
        $this->authorizePerm('export_data');
        $dataset = $request->query('dataset', 'registrations');
        $filename = "prereg-{$campaign->slug}-{$dataset}-" . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($campaign, $dataset) {
            $out = fopen('php://output', 'w');
            if ($dataset === 'guilds') {
                fputcsv($out, ['ID', 'Name', 'Leader', 'Email', 'Expected Members', 'Linked Members', 'Status', 'Created At']);
                foreach ($campaign->guilds()->withCount('approvedMemberships')->get() as $g) {
                    fputcsv($out, [$g->id, $g->name, $g->leader_name, $g->contact_email, $g->expected_members, $g->approved_memberships_count, $g->status, $g->created_at]);
                }
            } elseif ($dataset === 'rewards') {
                fputcsv($out, ['ID', 'Source', 'Registration ID', 'Account ID', 'Type', 'Reward', 'Qty', 'Status', 'Reference', 'Delivered At']);
                foreach ($campaign->rewardDistributions()->get() as $d) {
                    fputcsv($out, [$d->id, $d->source_type, $d->registration_id, $d->account_id, $d->reward_type, $d->reward_name, $d->reward_quantity, $d->status, $d->delivery_reference, $d->delivered_at]);
                }
            } else {
                fputcsv($out, ['Seq', 'Reg Code', 'Username', 'Email', 'Status', 'Account ID', 'Referral Code', 'Created At']);
                foreach ($campaign->registrations()->orderBy('sequence_number')->get() as $r) {
                    fputcsv($out, [$r->sequence_number, $r->registration_code, $r->username, $r->email, $r->status, $r->account_id, $r->referral_code, $r->created_at]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
