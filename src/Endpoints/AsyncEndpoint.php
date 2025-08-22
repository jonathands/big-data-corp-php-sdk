<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

use BigDataCorp\SDK\Exceptions\ValidationException;

class AsyncEndpoint extends AbstractEndpoint
{
    private const ENDPOINT = 'async';

    public function submitJob(array $jobRequest): array
    {
        $this->validateJobRequest($jobRequest);

        $this->logger->info('Submitting async job', [
            'type' => $jobRequest['type'] ?? 'unknown',
        ]);

        return $this->httpClient->post(self::ENDPOINT . '/jobs', $jobRequest);
    }

    public function getJobStatus(string $jobId): array
    {
        $this->validateJobId($jobId);

        return $this->httpClient->get(self::ENDPOINT . "/jobs/{$jobId}/status");
    }

    public function getJobResult(string $jobId): array
    {
        $this->validateJobId($jobId);

        return $this->httpClient->get(self::ENDPOINT . "/jobs/{$jobId}/result");
    }

    public function cancelJob(string $jobId): bool
    {
        $this->validateJobId($jobId);

        $this->logger->info('Cancelling job', ['job_id' => $jobId]);

        $response = $this->httpClient->post(self::ENDPOINT . "/jobs/{$jobId}/cancel");

        return $response['success'] ?? false;
    }

    public function listJobs(array $filters = []): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/jobs', $filters);
    }

    protected function getAllowedDatasets(): array
    {
        return [];
    }

    private function validateJobRequest(array $request): void
    {
        $this->validateRequired($request, ['type']);

        $allowedTypes = ['batch_search', 'bulk_enrichment', 'data_export'];

        if (!in_array($request['type'], $allowedTypes, true)) {
            throw new ValidationException(
                'Invalid job type. Allowed types: ' . implode(', ', $allowedTypes)
            );
        }
    }

    private function validateJobId(string $jobId): void
    {
        if (empty($jobId)) {
            throw new ValidationException('Job ID cannot be empty');
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $jobId)) {
            throw new ValidationException('Invalid job ID format');
        }
    }
}
