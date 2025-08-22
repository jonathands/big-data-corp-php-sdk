<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

class PricingEndpoint extends AbstractEndpoint
{
    private const ENDPOINT = 'pricing';

    public function calculateCost(array $queryRequest): array
    {
        $this->logger->info('Calculating query cost', [
            'datasets' => $queryRequest['datasets'] ?? [],
        ]);

        return $this->httpClient->post(self::ENDPOINT . '/calculate', $queryRequest);
    }

    public function getUsage(?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): array
    {
        $params = [];

        if ($from !== null) {
            $params['from'] = $from->format('Y-m-d');
        }

        if ($to !== null) {
            $params['to'] = $to->format('Y-m-d');
        }

        return $this->httpClient->get(self::ENDPOINT . '/usage', $params);
    }

    public function getBillingInfo(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/billing');
    }

    public function getPricingTable(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/table');
    }

    public function getQuota(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/quota');
    }

    protected function getAllowedDatasets(): array
    {
        return [];
    }
}
