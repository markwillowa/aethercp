<?php

namespace App\Services\PreRegistration;

use App\Models\ActivityLog;
use App\Models\PreRegistrationActivityLog;
use App\Models\PreRegistrationCampaign;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PreRegistrationNotificationService
{
    /**
     * Dispatch an idempotent campaign notification if enabled in campaign settings.
     */
    public function notify(
        PreRegistrationCampaign $campaign,
        string $eventKey,
        string $title,
        string $message,
        ?string $idempotencyKey = null,
        ?User $recipientUser = null,
        ?int $accountId = null,
        array $payload = []
    ): bool {
        $cfg = $campaign->notification_config ?? PreRegistrationCampaign::defaultNotificationConfig();
        if (empty($cfg[$eventKey])) {
            return false;
        }

        if ($idempotencyKey) {
            $cacheKey = 'prereg_notif_' . sha1($idempotencyKey);
            if (!Cache::add($cacheKey, true, now()->addDays(30))) {
                return false;
            }

            $alreadyLogged = PreRegistrationActivityLog::where('campaign_id', $campaign->id)
                ->where('event_type', 'notification.' . $eventKey)
                ->where('subject_type', $idempotencyKey)
                ->exists();

            if ($alreadyLogged) {
                return false;
            }
        }

        PreRegistrationActivityLog::create([
            'campaign_id' => $campaign->id,
            'actor_user_id' => $recipientUser?->id,
            'event_type' => 'notification.' . $eventKey,
            'subject_type' => $idempotencyKey ?: 'notification',
            'subject_id' => $accountId,
            'description' => "{$title}: {$message}",
            'payload' => array_merge($payload, ['title' => $title, 'event_key' => $eventKey]),
            'ip_address' => request()?->ip(),
        ]);

        try {
            ActivityLog::log("prereg.notify.{$eventKey}", "{$title} — {$message}", $accountId);
        } catch (\Throwable $e) {
            Log::warning("PreReg notification ActivityLog failed: " . $e->getMessage());
        }

        return true;
    }
}
