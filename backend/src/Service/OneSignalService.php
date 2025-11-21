<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class OneSignalService
{
    private const API_URL = 'https://onesignal.com/api/v1/';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $appId,
        private readonly string $restApiKey
    ) {
    }

    /**
     * Send notification to specific users by their external user IDs
     *
     * @param array<string> $userIds Array of user UUIDs
     * @param string $title Notification title
     * @param string $message Notification message
     * @param array<string, mixed> $data Additional data to send with notification
     * @param string $locale Language code (en, ro, etc.)
     * @param string|null $url URL to navigate to when notification is clicked
     * @return array<string, mixed> OneSignal API response
     */
    public function sendToUsers(
        array $userIds,
        string $title,
        string $message,
        string $titleEn,
        string $messageEn,
        array $data = [],
        string $locale = 'en',
        ?string $url = null
    ): array {
        if (empty($userIds)) {
            return ['success' => false, 'message' => 'No recipients'];
        }

        // Always include English ('en') as OneSignal requires it
        $headings = ['en' => $titleEn];
        $contents = ['en' => $messageEn];

        // Add user's locale if it's not English
        if ($locale !== 'en') {
            $headings[$locale] = $title;
            $contents[$locale] = $message;
        }

        $payload = [
            'app_id' => $this->appId,
            'include_external_user_ids' => $userIds,
            'headings' => $headings,
            'contents' => $contents,
            'data' => $data,
        ];

        // Add URL if provided - this makes the notification clickable
        if ($url) {
            $payload['url'] = $url;
        }

        try {
            $response = $this->httpClient->request('POST', self::API_URL . 'notifications', [
                'headers' => [
                    'Authorization' => 'Basic ' . $this->restApiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            return $response->toArray();
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to send push notification: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Register or update a device with external user ID
     *
     * @param string $playerId OneSignal player ID (device ID)
     * @param string $userId User's UUID
     * @param array<string, mixed> $tags Additional tags (role, locale, etc.)
     */
    public function registerDevice(string $playerId, string $userId, array $tags = []): void
    {
        try {
            $this->httpClient->request('PUT', self::API_URL . 'players/' . $playerId, [
                'headers' => [
                    'Authorization' => 'Basic ' . $this->restApiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'app_id' => $this->appId,
                    'external_user_id' => $userId,
                    'tags' => $tags,
                ],
            ]);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to register device: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Unregister a device
     *
     * @param string $playerId OneSignal player ID to remove
     */
    public function unregisterDevice(string $playerId): void
    {
        try {
            $this->httpClient->request('DELETE', self::API_URL . 'players/' . $playerId, [
                'query' => [
                    'app_id' => $this->appId,
                ],
                'headers' => [
                    'Authorization' => 'Basic ' . $this->restApiKey,
                ],
            ]);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to unregister device: ' . $e->getMessage(), 0, $e);
        }
    }
}
