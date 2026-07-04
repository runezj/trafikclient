<?php

declare(strict_types=1);

namespace Runezj\TrafikClient;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Runezj\TrafikClient\Exception\ApiException;
use Runezj\TrafikClient\Exception\TransportException;
use Runezj\TrafikClient\Response\BusDeparturesResult;
use Runezj\TrafikClient\Response\EventsPage;
use Runezj\TrafikClient\Response\OdinPage;
use Runezj\TrafikClient\Response\VejdirektoratetPage;

/**
 * Client for the Historic traffic API.
 *
 * Built on Symfony's HttpClient. Construct it with a base URL and, optionally,
 * a preconfigured {@see HttpClientInterface} (handy for retries, proxies or
 * testing with a MockHttpClient).
 *
 * ```php
 * $client = TrafikClient::create('http://localhost:5000');
 * $page = $client->listEvents(region: 'Nordjylland', limit: 50);
 * foreach ($page as $post) {
 *     echo $post->id, ': ', $post->text, "\n";
 * }
 * ```
 */
final class TrafikClient
{
    private readonly HttpClientInterface $http;

    public function __construct(
        string $baseUrl = 'http://localhost:5000',
        ?HttpClientInterface $http = null,
    ) {
        $base = rtrim($baseUrl, '/');
        // Scope the client to the base URL so every relative request resolves
        // against it and shares sensible defaults.
        $this->http = ($http ?? HttpClient::create())->withOptions([
            'base_uri' => $base . '/',
            'headers' => ['Accept' => 'application/json'],
        ]);
    }

    /**
     * Convenience factory, mirrors the constructor.
     */
    public static function create(
        string $baseUrl = 'http://localhost:5000',
        ?HttpClientInterface $http = null,
    ): self {
        return new self($baseUrl, $http);
    }

    /**
     * Liveness probe. Returns the decoded body, e.g. `['status' => 'ok']`.
     *
     * @return array<string, mixed>
     */
    public function health(): array
    {
        return $this->get('health');
    }

    /**
     * Returns true when {@see health()} reports `status = ok`.
     */
    public function isHealthy(): bool
    {
        try {
            return ($this->health()['status'] ?? null) === 'ok';
        } catch (Exception\TrafikException) {
            return false;
        }
    }

    /**
     * List incident posts (with nested updates), newest first.
     *
     * Filters are combined with AND; pass null to leave a dimension
     * unrestricted. For the next page, pass the previous page's
     * {@see EventsPage::$nextCursor} as $cursor.
     *
     * @param bool|null $concluded true = completed; false = not completed; null = no filter
     * @param int|null  $limit     page size, 1–100 (API default 20)
     */
    public function listEvents(
        ?string $region = null,
        ?string $type = null,
        ?string $subtype = null,
        ?bool $concluded = null,
        ?int $limit = null,
        ?string $cursor = null,
    ): EventsPage {
        $query = self::filterQuery([
            'region' => $region,
            'type' => $type,
            'subtype' => $subtype,
            'concluded' => $concluded === null ? null : ($concluded ? 'true' : 'false'),
            'limit' => $limit,
            'cursor' => $cursor,
        ]);

        return EventsPage::fromArray($this->get('api/events', $query));
    }

    /**
     * Iterate over every post across all pages, transparently following the
     * cursor. Filters behave exactly as in {@see listEvents()}.
     *
     * @return \Generator<int, \Runezj\TrafikClient\Model\Post>
     */
    public function iterateEvents(
        ?string $region = null,
        ?string $type = null,
        ?string $subtype = null,
        ?bool $concluded = null,
        ?int $limit = null,
    ): \Generator {
        $cursor = null;
        do {
            $page = $this->listEvents($region, $type, $subtype, $concluded, $limit, $cursor);
            foreach ($page as $post) {
                yield $post;
            }
            $cursor = $page->nextCursor;
        } while ($page->hasNextPage());
    }

    /**
     * Latest aggregated bus departures with delay statistics.
     */
    public function listBusDepartures(): BusDeparturesResult
    {
        return BusDeparturesResult::fromArray($this->get('api/bus-departures'));
    }

    /**
     * Search Odin messages by first report / station.
     *
     * @param int|null $limit  page size, 1–100 (API default 25)
     * @param int|null $offset zero-based offset (API default 0)
     */
    public function listOdin(
        ?string $q = null,
        ?int $limit = null,
        ?int $offset = null,
    ): OdinPage {
        $query = self::filterQuery([
            'q' => $q,
            'limit' => $limit,
            'offset' => $offset,
        ]);

        return OdinPage::fromArray($this->get('api/odin', $query));
    }

    /**
     * Search Vejdirektoratet road announcements.
     *
     * @param int|null $limit  page size, 1–100 (API default 25)
     * @param int|null $offset zero-based offset (API default 0)
     */
    public function listVejdirektoratet(
        ?string $q = null,
        ?string $type = null,
        ?string $region = null,
        ?int $limit = null,
        ?int $offset = null,
    ): VejdirektoratetPage {
        $query = self::filterQuery([
            'q' => $q,
            'type' => $type,
            'region' => $region,
            'limit' => $limit,
            'offset' => $offset,
        ]);

        return VejdirektoratetPage::fromArray($this->get('api/vejdirektoratet', $query));
    }

    /**
     * Issue a GET and return the decoded JSON body.
     *
     * @param array<string, scalar> $query
     *
     * @return array<string, mixed>
     *
     * @throws ApiException       on a non-2xx response
     * @throws TransportException on network/decoding failure
     */
    private function get(string $path, array $query = []): array
    {
        try {
            $response = $this->http->request('GET', $path, ['query' => $query]);
            $status = $response->getStatusCode();
        } catch (TransportExceptionInterface $e) {
            throw new TransportException('HTTP request failed: ' . $e->getMessage(), 0, $e);
        }

        if ($status < 200 || $status >= 300) {
            throw $this->makeApiException($response, $status);
        }

        try {
            // Pass false so a mismatched content-type doesn't throw before we
            // can decode; the JSON structure is what we care about.
            /** @var array<string, mixed> $data */
            $data = $response->toArray(false);
        } catch (HttpClientExceptionInterface | \JsonException $e) {
            throw new TransportException('Failed to decode JSON response: ' . $e->getMessage(), 0, $e);
        }

        return $data;
    }

    private function makeApiException(ResponseInterface $response, int $status): ApiException
    {
        $apiError = null;
        try {
            $body = $response->toArray(false);
            if (isset($body['error']) && \is_string($body['error'])) {
                $apiError = $body['error'];
            }
        } catch (HttpClientExceptionInterface | \JsonException) {
            // Non-JSON error body; fall back to a generic message.
        }

        $message = $apiError !== null
            ? \sprintf('API error (HTTP %d): %s', $status, $apiError)
            : \sprintf('API returned HTTP %d', $status);

        return new ApiException($message, $status, $apiError);
    }

    /**
     * Drop null values so optional parameters are simply omitted.
     *
     * @param array<string, scalar|null> $params
     *
     * @return array<string, scalar>
     */
    private static function filterQuery(array $params): array
    {
        return array_filter($params, static fn ($value): bool => $value !== null);
    }
}
