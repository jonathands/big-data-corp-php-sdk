<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

use BigDataCorp\SDK\Exceptions\ValidationException;

class EventsEndpoint extends AbstractEndpoint
{
    private const ENDPOINT = 'events';

    public function subscribe(array $subscription): array
    {
        $this->validateSubscription($subscription);

        $this->logger->info('Creating event subscription', [
            'event_type' => $subscription['event_type'],
            'webhook_url' => $subscription['webhook_url'] ?? 'none',
        ]);

        return $this->httpClient->post(self::ENDPOINT . '/subscriptions', $subscription);
    }

    public function unsubscribe(string $subscriptionId): bool
    {
        $this->validateSubscriptionId($subscriptionId);

        $this->logger->info('Removing event subscription', [
            'subscription_id' => $subscriptionId,
        ]);

        $response = $this->httpClient->delete(self::ENDPOINT . "/subscriptions/{$subscriptionId}");

        return $response['success'] ?? false;
    }

    public function getEvents(array $filters = []): array
    {
        return $this->httpClient->get(self::ENDPOINT, $filters);
    }

    public function configureWebhook(array $config): array
    {
        $this->validateWebhookConfig($config);

        $this->logger->info('Configuring webhook', [
            'url' => $config['url'],
            'events' => implode(', ', $config['events'] ?? []),
        ]);

        return $this->httpClient->post(self::ENDPOINT . '/webhooks', $config);
    }

    public function listSubscriptions(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/subscriptions');
    }

    public function getSubscription(string $subscriptionId): array
    {
        $this->validateSubscriptionId($subscriptionId);

        return $this->httpClient->get(self::ENDPOINT . "/subscriptions/{$subscriptionId}");
    }

    protected function getAllowedDatasets(): array
    {
        return [];
    }

    private function validateSubscription(array $subscription): void
    {
        $this->validateRequired($subscription, ['event_type']);

        $allowedEvents = [
            'data.updated',
            'rate_limit.warning',
            'token.expiring',
            'job.completed',
            'job.failed',
        ];

        if (!in_array($subscription['event_type'], $allowedEvents, true)) {
            throw new ValidationException(
                'Invalid event type. Allowed types: ' . implode(', ', $allowedEvents)
            );
        }

        if (isset($subscription['webhook_url']) && !filter_var($subscription['webhook_url'], FILTER_VALIDATE_URL)) {
            throw new ValidationException('Invalid webhook URL');
        }
    }

    private function validateWebhookConfig(array $config): void
    {
        $this->validateRequired($config, ['url', 'events']);

        if (!filter_var($config['url'], FILTER_VALIDATE_URL)) {
            throw new ValidationException('Invalid webhook URL');
        }

        if (!is_array($config['events']) || empty($config['events'])) {
            throw new ValidationException('At least one event type must be specified');
        }
    }

    private function validateSubscriptionId(string $subscriptionId): void
    {
        if (empty($subscriptionId)) {
            throw new ValidationException('Subscription ID cannot be empty');
        }
    }
}
