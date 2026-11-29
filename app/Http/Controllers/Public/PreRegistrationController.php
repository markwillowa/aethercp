<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PreRegistration;
use App\Models\PreRegistrationCampaign;
use App\Models\PreRegistrationGuild;
use App\Models\PreRegistrationGuildMembership;
use App\Models\PreRegistrationReferral;
use App\Services\PreRegistration\PreRegistrationGuildService;
use App\Services\PreRegistration\PreRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PreRegistrationController extends Controller
{
    public function __construct(
        protected PreRegistrationService $preRegService,
        protected PreRegistrationGuildService $guildService
    ) {}

    public function index(Request $request, ?string $slug = null)
    {
        $isPreview = $request->boolean('preview') && Auth::check() && Auth::user()->isStaff();

        $campaign = $slug
            ? PreRegistrationCampaign::where('slug', $slug)
                ->when(!$isPreview, fn($q) => $q->where('is_public', true))
                ->first()
            : $this->preRegService->resolvePublicCampaign();

        if (!$campaign) {
            return view('pre-registration.empty');
        }

        $campaign->load([
            'milestones.unlock',
            'earlyBirdTiers' => fn($q) => $q->withCount('qualifiedClaims'),
            'faqs' => fn($q) => $q->where('is_published', true),
        ]);

        $eligibleCount = $campaign->eligibleRegistrations()->count();

        $approvedGuilds = $campaign->guilds()
            ->where('status', 'approved')
            ->withCount('approvedMemberships')
            ->orderByDesc('is_featured')
            ->orderByDesc('approved_memberships_count')
            ->get();

        // Resolve current visitor's pre-registration record (via session or authenticated user)
        $myRegistration = $this->resolveCurrentRegistration($campaign);
        $myMembership = $myRegistration?->activeGuildMembership()?->load('guild');
        $managedGuild = null;
        if ($myRegistration) {
            $managedGuild = PreRegistrationGuild::where('campaign_id', $campaign->id)
                ->where('leader_registration_id', $myRegistration->id)
                ->with(['pendingMemberships.registration', 'approvedMemberships.registration'])
                ->first();
        }

        $referralLeaderboard = [];
        if ($campaign->referral_enabled) {
            $referralLeaderboard = PreRegistrationReferral::where('campaign_id', $campaign->id)
                ->where('is_eligible', true)
                ->selectRaw('referrer_registration_id, COUNT(*) as total_refs')
                ->groupBy('referrer_registration_id')
                ->orderByDesc('total_refs')
                ->with('referrer')
                ->limit(10)
                ->get();
        }

        $sections = collect($campaign->section_config ?? PreRegistrationCampaign::defaultSectionConfig())
            ->sortBy('order')
            ->values();

        $refCode = trim((string) $request->query('ref', ''));
        $guildRef = trim((string) $request->query('guild_ref', ''));

        $selectedTheme = $campaign->getTheme();
        $viewName = match ($selectedTheme) {
            'landverse' => 'pre-registration.landverse.index',
            'default' => 'pre-registration.default.index',
            default => (view()->exists("pre-registration.{$selectedTheme}.index")
                ? "pre-registration.{$selectedTheme}.index"
                : (view()->exists("pre-registration.themes.{$selectedTheme}.index")
                    ? "pre-registration.themes.{$selectedTheme}.index"
                    : 'pre-registration.default.index')),
        };

        return view($viewName, compact(
            'campaign',
            'eligibleCount',
            'approvedGuilds',
            'myRegistration',
            'myMembership',
            'managedGuild',
            'referralLeaderboard',
            'sections',
            'refCode',
            'guildRef',
            'isPreview'
        ));
    }

    public function storeIndividual(Request $request, ?string $slug = null)
    {
        $campaign = $slug
            ? PreRegistrationCampaign::where('slug', $slug)->where('is_public', true)->firstOrFail()
            : $this->preRegService->resolvePublicCampaign();

        if (!$campaign) {
            return back()->with('error', 'No active pre-registration campaign found.');
        }

        $fieldCfg = $campaign->field_config ?? PreRegistrationCampaign::defaultFieldConfig();
        $rules = [
            'username' => ['required', 'string', 'min:4', 'max:23', 'regex:/^[a-zA-Z0-9_]+$/'],
            'email' => ['required', 'email', 'max:150'],
            'gender' => ['nullable', 'in:M,F'],
        ];

        if ($campaign->registration_mode === 'create_account') {
            $rules['password'] = ['required', 'string', 'min:6', 'max:32', 'confirmed'];
        } else {
            $rules['password'] = ['nullable', 'string', 'min:6', 'max:32', 'confirmed'];
        }

        foreach (['full_name' => 120, 'country' => 80, 'discord_username' => 80, 'referral_code' => 32] as $field => $max) {
            $setting = $fieldCfg[$field] ?? 'optional';
            if ($setting === 'required') {
                $rules[$field] = ['required', 'string', "max:{$max}"];
            } elseif ($setting === 'optional') {
                $rules[$field] = ['nullable', 'string', "max:{$max}"];
            }
        }

        $validated = $request->validate($rules);

        try {
            $reg = $this->preRegService->registerIndividual($campaign, $validated, $request->ip());
            session(["prereg_id_{$campaign->id}" => $reg->id]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Pre-registration complete! Your registration number is {$reg->registration_code}.",
                    'eligible_count' => $campaign->eligibleRegistrations()->count(),
                    'registration' => [
                        'registration_code' => $reg->registration_code,
                        'sequence_number' => $reg->sequence_number,
                        'username' => $reg->username,
                        'status' => $reg->status,
                        'referral_code' => $reg->referral_code,
                        'referral_url' => route('pre-register.campaign', ['slug' => $campaign->slug, 'ref' => $reg->referral_code]),
                    ],
                ]);
            }

            return redirect()
                ->route('pre-register.campaign', ['slug' => $campaign->slug])
                ->with('success', "Pre-registration complete! Your registration number is {$reg->registration_code}.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function lookup(Request $request, ?string $slug = null)
    {
        $request->validate([
            'registration_code' => 'required|string|max:40',
            'email' => 'required|email|max:150',
        ]);

        $campaign = $slug
            ? PreRegistrationCampaign::where('slug', $slug)->firstOrFail()
            : $this->preRegService->resolvePublicCampaign();

        if (!$campaign) {
            return back()->with('error', 'Campaign not found.');
        }

        $reg = PreRegistration::where('campaign_id', $campaign->id)
            ->where('registration_code', trim($request->input('registration_code')))
            ->where('email', trim($request->input('email')))
            ->first();

        if (!$reg) {
            return back()->with('error', 'No pre-registration found matching that registration code and email.');
        }

        session(["prereg_id_{$campaign->id}" => $reg->id]);
        return back()->with('success', "Loaded pre-registration {$reg->registration_code} ({$reg->username}).");
    }

    public function storeGuild(Request $request, ?string $slug = null)
    {
        $campaign = $slug
            ? PreRegistrationCampaign::where('slug', $slug)->where('is_public', true)->firstOrFail()
            : $this->preRegService->resolvePublicCampaign();

        if (!$campaign) {
            return back()->with('error', 'No active pre-registration campaign found.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'guild_type' => ['required', 'string', 'max:40'],
            'expected_members' => ['required', 'integer', 'min:1', 'max:500'],
            'country' => ['nullable', 'string', 'max:80'],
            'primary_language' => ['required', 'string', 'max:60'],
            'recruitment_status' => ['required', 'in:open,selective,closed'],
            'playstyles' => ['nullable', 'array'],
            'playstyles.*' => ['string', 'max:50'],
            'leader_name' => ['required', 'string', 'max:80'],
            'contact_email' => ['required', 'email', 'max:150'],
            'leader_registration_code' => ['nullable', 'string', 'max:40'],
            'discord_username' => ['nullable', 'string', 'max:80'],
            'discord_invite_url' => ['nullable', 'url', 'max:300'],
            'emblem' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:1024'],
        ]);

        $leaderReg = $this->resolveCurrentRegistration($campaign);
        if (!$leaderReg && !empty($validated['leader_registration_code'])) {
            // Registration codes are sequential, so a code alone proves nothing: it must come with
            // the email that registration was made with (case-insensitive).
            $leaderReg = PreRegistration::where('campaign_id', $campaign->id)
                ->where('registration_code', trim($validated['leader_registration_code']))
                ->whereRaw('LOWER(email) = ?', [strtolower(trim($validated['contact_email']))])
                ->first();
            if (!$leaderReg) {
                return back()->withInput()->with('error', 'That registration code does not match the contact email. Use the email you pre-registered with, or leave the code empty.');
            }
        }

        if ($request->hasFile('emblem')) {
            $path = $request->file('emblem')->store('pre-registration/emblems', 'public');
            $validated['emblem_url'] = Storage::url($path);
        }

        try {
            $guild = $this->guildService->registerGuild($campaign, $validated, $leaderReg);
            return redirect()
                ->route('pre-register.campaign', ['slug' => $campaign->slug])
                ->with('success', "Guild '{$guild->name}' submitted for approval!");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function requestJoinGuild(Request $request, PreRegistrationGuild $guild)
    {
        $request->validate(['application_note' => 'nullable|string|max:500']);
        $campaign = $guild->campaign;
        $reg = $this->resolveCurrentRegistration($campaign);

        if (!$reg) {
            return back()->with('error', 'Please complete or load your individual pre-registration first before joining a guild.');
        }

        try {
            $this->guildService->requestJoin($guild, $reg, $request->input('application_note'));
            return back()->with('success', "Application sent to guild '{$guild->name}'.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancelGuildRequest(PreRegistrationGuildMembership $membership)
    {
        $reg = $this->resolveCurrentRegistration($membership->guild->campaign);
        if (!$reg) {
            return back()->with('error', 'Registration session not found.');
        }

        try {
            $this->guildService->cancelRequest($membership, $reg);
            return back()->with('success', 'Guild application cancelled.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function leaveGuild(PreRegistrationGuildMembership $membership)
    {
        $reg = $this->resolveCurrentRegistration($membership->guild->campaign);
        if (!$reg) {
            return back()->with('error', 'Registration session not found.');
        }

        try {
            $this->guildService->leaveGuild($membership, $reg);
            return back()->with('success', 'You have left the guild.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function decideMembership(Request $request, PreRegistrationGuildMembership $membership)
    {
        $request->validate(['decision' => 'required|in:approved,rejected']);
        $guild = $membership->guild;
        $reg = $this->resolveCurrentRegistration($guild->campaign);

        if (!$reg || (int) $guild->leader_registration_id !== (int) $reg->id) {
            abort(403, 'Only the guild leader can manage membership requests.');
        }

        try {
            $this->guildService->decideMembership($membership, $request->input('decision'), Auth::id());
            return back()->with('success', 'Membership request updated.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function toggleGuildRecruitment(Request $request, PreRegistrationGuild $guild)
    {
        $request->validate(['recruitment_status' => 'required|in:open,selective,closed']);
        $reg = $this->resolveCurrentRegistration($guild->campaign);

        if (!$reg || (int) $guild->leader_registration_id !== (int) $reg->id) {
            abort(403, 'Only the guild leader can update recruitment status.');
        }

        $guild->update(['recruitment_status' => $request->input('recruitment_status')]);
        return back()->with('success', 'Guild recruitment status updated.');
    }

    protected function resolveCurrentRegistration(PreRegistrationCampaign $campaign): ?PreRegistration
    {
        $sessionId = session("prereg_id_{$campaign->id}");
        if ($sessionId) {
            $reg = PreRegistration::where('campaign_id', $campaign->id)->find($sessionId);
            if ($reg) {
                return $reg;
            }
        }

        if (Auth::check()) {
            $user = Auth::user();
            return PreRegistration::where('campaign_id', $campaign->id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->orWhere('username', $user->username);
                    if ($user->account_id) {
                        $q->orWhere('account_id', $user->account_id);
                    }
                })
                ->first();
        }

        return null;
    }
}
