<?php

namespace App\Services;

use App\Models\User;
use App\Support\Settings;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotificationService
{
    public function isPlatformEnabled(): bool
    {
        return (bool) Settings::get('push', 'enabled', false)
            && filled($this->publicKey())
            && filled(Settings::get('push', 'vapid_private_key'));
    }

    public function publicKey(): ?string
    {
        $key = Settings::get('push', 'vapid_public_key');

        return filled($key) ? (string) $key : null;
    }

    /**
     * Send a push notification to a user across all their active devices.
     *
     * Respects both the platform switch (settings) and the user's own
     * notification preference switch. Returns the number of devices reached.
     */
    public function sendToUser(User $user, string $title, string $body, string $url = '/', bool $force = false): int
    {
        if (! $this->isPlatformEnabled()) {
            return 0;
        }

        $user->loadMissing('notificationPreference');

        if (! $force && ! ($user->notificationPreference?->push_enabled ?? false)) {
            return 0;
        }

        $subscriptions = $user->pushSubscriptions()
            ->where('is_active', true)
            ->get();

        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $webPush = $this->client();

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding ?: 'aesgcm',
                ]),
                json_encode([
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                    'icon' => asset('icons/icon-192.png'),
                    'badge' => asset('icons/badge-72.png'),
                ], JSON_UNESCAPED_UNICODE)
            );
        }

        $sent = 0;

        try {
            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    $sent++;

                    $matched = $subscriptions->firstWhere('endpoint', $report->getEndpoint());
                    $matched?->forceFill(['last_used_at' => now()])->save();

                    continue;
                }

                if ($report->isSubscriptionExpired()) {
                    $matched = $subscriptions->firstWhere('endpoint', $report->getEndpoint());
                    $matched?->forceFill(['is_active' => false])->save();
                } else {
                    \Log::warning('Push delivery failed: '.$report->getReason());
                }
            }
        } catch (\Throwable $e) {
            \Log::error('Push notification exception: '.$e->getMessage());
        }

        return $sent;
    }

    private function client(): WebPush
    {
        return new WebPush([
            'VAPID' => [
                'subject' => (string) Settings::get('push', 'vapid_subject', 'mailto:admin@localhost'),
                'publicKey' => (string) Settings::get('push', 'vapid_public_key'),
                'privateKey' => (string) Settings::get('push', 'vapid_private_key'),
            ],
        ], [
            'TTL' => 3600,
        ]);
    }
}
