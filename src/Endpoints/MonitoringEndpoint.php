<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

class MonitoringEndpoint extends AbstractEndpoint
{
    private const ENDPOINT = 'monitoring';

    public function healthCheck(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/health');
    }

    public function getMetrics(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/metrics');
    }

    public function getStatus(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/status');
    }

    public function getSystemInfo(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/system');
    }

    protected function getAllowedDatasets(): array
    {
        return [];
    }
}
