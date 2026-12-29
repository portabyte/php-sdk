<?php

declare(strict_types=1);

namespace Portabyte;

use InvalidArgumentException;

final class Images
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /** @return array<string, mixed> */
    public function listOrigins(?string $cursor = null, ?int $limit = null): array
    {
        $path = 'image-origins' . $this->query(
            [
                'cursor' => $cursor,
                'limit' => $limit,
            ],
        );
        return $this->http->api('GET', $path);
    }

    /**
     * Register an S3-compatible or public HTTPS origin.
     * Options: pathPrefix, freshnessSeconds, credentials.
     * Credentials are write-only and are never returned by the API.
     * @param array<string, mixed> $config
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function createOrigin(
        string $kind,
        array $config,
        string $visibility,
        array $options = [],
    ): array {
        $body = [
            'kind' => $kind,
            'config' => $config,
            'visibility' => $visibility,
        ];
        foreach (['pathPrefix', 'freshnessSeconds', 'credentials'] as $option) {
            if (array_key_exists($option, $options)) {
                $body[$option] = $options[$option];
            }
        }
        return $this->http->api('POST', 'image-origins', $body);
    }

    /** @return array<string, mixed> */
    public function getOrigin(string $originId): array
    {
        return $this->http->api('GET', $this->idPath('image-origins', $originId));
    }

    /**
     * Omitted update fields are preserved. Supplied S3 credentials replace existing credentials.
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    public function updateOrigin(string $originId, array $changes): array
    {
        $body = array_intersect_key($changes, array_flip([
            'config',
            'pathPrefix',
            'visibility',
            'freshnessSeconds',
            'credentials',
        ]));
        return $this->http->api(
            'PATCH',
            $this->idPath('image-origins', $originId),
            $body,
        );
    }

    public function deleteOrigin(string $originId): void
    {
        $this->http->api('DELETE', $this->idPath('image-origins', $originId));
    }

    /** @return array<string, mixed> */
    public function validateOrigin(string $originId): array
    {
        return $this->http->api(
            'POST',
            $this->idPath('image-origins', $originId) . '/validate',
        );
    }

    public function invalidateOrigin(string $originId, ?string $path = null): void
    {
        $body = $path === null ? [] : ['path' => $path];
        $this->http->api(
            'POST',
            $this->idPath('image-origins', $originId) . '/invalidate',
            $body,
        );
    }

    /** @return array<string, mixed> */
    public function listJobs(?string $cursor = null, ?int $limit = null): array
    {
        return $this->http->api('GET', 'image-jobs' . $this->query([
            'cursor' => $cursor,
            'limit' => $limit,
        ]));
    }

    /**
     * Submit image processing work. An idempotency key is optional for creation.
     * @param array<string, mixed> $source
     * @param array<string, mixed> $transform
     * @return array<string, mixed>
     */
    public function createJob(
        array $source,
        array $transform,
        ?string $idempotencyKey = null,
    ): array {
        $headers = [];
        if ($idempotencyKey !== null) {
            $headers[] = 'Idempotency-Key: '
                . $this->idempotencyKey($idempotencyKey);
        }
        return $this->http->api(
            'POST',
            'image-jobs',
            ['source' => $source, 'transform' => $transform],
            $headers,
        );
    }

    /** @return array<string, mixed> */
    public function getJob(string $jobId): array
    {
        return $this->http->api('GET', $this->idPath('image-jobs', $jobId));
    }

    /** @return array<string, mixed> */
    public function cancelJob(string $jobId): array
    {
        return $this->http->api(
            'POST',
            $this->idPath('image-jobs', $jobId) . '/cancel',
        );
    }

    /**
     * Retry a retryable failed job once for this idempotency key.
     * @return array<string, mixed>
     */
    public function retryJob(string $jobId, string $idempotencyKey): array
    {
        $headers = [
            'Idempotency-Key: ' . $this->idempotencyKey($idempotencyKey),
        ];
        return $this->http->api(
            'POST',
            $this->idPath('image-jobs', $jobId) . '/retry',
            null,
            $headers,
        );
    }

    /** @return array<string, mixed> */
    public function listPresets(?string $cursor = null, ?int $limit = null): array
    {
        return $this->http->api('GET', 'image-presets' . $this->query([
            'cursor' => $cursor,
            'limit' => $limit,
        ]));
    }

    /** @param array<string, mixed> $spec
     *  @return array<string, mixed>
     */
    public function createPreset(string $name, array $spec): array
    {
        return $this->http->api(
            'POST',
            'image-presets',
            ['name' => $name, 'spec' => $spec],
        );
    }

    /** @return array<string, mixed> */
    public function getPreset(string $name, int $version): array
    {
        if ($version < 1) {
            throw new InvalidArgumentException('Preset version must be a positive integer.');
        }
        return $this->http->api(
            'GET',
            'image-presets/' . rawurlencode($name) . '/' . $version,
        );
    }

    /** @return array<string, mixed> */
    public function usage(string $from, string $to): array
    {
        if ($from === '' || $to === '') {
            throw new InvalidArgumentException('Both inclusive UTC usage dates are required.');
        }
        $path = 'image-usage' . $this->query(
            [
                'from' => $from,
                'to' => $to,
            ],
        );
        return $this->http->api('GET', $path);
    }

    /**
     * Create a short-lived transformed delivery URL for an asset or origin.
     *  @param array<string, mixed> $source
     *  @param array<string, mixed> $transform
     *  @return array<string, mixed>
     */
    public function imageUrl(array $source, array $transform): array
    {
        return $this->http->api(
            'POST',
            'image-urls',
            ['source' => $source, 'transform' => $transform],
        );
    }

    /** @param array<string, string|int|null> $params */
    private function query(array $params): string
    {
        $query = array_filter($params, static fn ($value): bool => $value !== null);
        return $query === [] ? '' : '?' . http_build_query($query);
    }

    private function idPath(string $resource, string $id): string
    {
        if ($id === '') {
            throw new InvalidArgumentException('An image resource ID is required.');
        }
        return $resource . '/' . rawurlencode($id);
    }

    private function idempotencyKey(string $key): string
    {
        if ($key === '' || strlen($key) > 255 || preg_match('/[\r\n]/', $key)) {
            throw new InvalidArgumentException(
                'Idempotency key must contain 1 to 255 characters.',
            );
        }
        return $key;
    }
}
