<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Runezj\TrafikClient\Exception\ApiException;
use Runezj\TrafikClient\TrafikClient;

final class TrafikClientTest extends TestCase
{
    public function testHealth(): void
    {
        $client = $this->clientReturning(['status' => 'ok']);

        self::assertSame(['status' => 'ok'], $client->health());
        self::assertTrue($client->isHealthy());
    }

    public function testListEventsParsesPostsAndCursor(): void
    {
        $captured = null;
        $mock = new MockHttpClient(function (string $method, string $url) use (&$captured): MockResponse {
            $captured = ['method' => $method, 'url' => $url];

            return new MockResponse(json_encode([
                'items' => [[
                    'id' => 'p1',
                    'region' => 'Nordjylland',
                    'concluded' => true,
                    'latitude' => 57.05,
                    'longitude' => 9.92,
                    'updates' => [
                        ['id' => 'u1', 'created_time' => '2024-01-01T10:00:00', 'text' => 'first'],
                        ['id' => 'u2', 'created_time' => '2024-01-01T11:00:00', 'text' => 'second'],
                    ],
                ]],
                'next_cursor' => 'CURSOR2',
            ], JSON_THROW_ON_ERROR), ['response_headers' => ['content-type' => 'application/json']]);
        });

        $client = new TrafikClient('http://localhost:5000', $mock);
        $page = $client->listEvents(region: 'Nordjylland', concluded: true, limit: 50);

        self::assertCount(1, $page);
        self::assertTrue($page->hasNextPage());
        self::assertSame('CURSOR2', $page->nextCursor);

        $post = $page->items[0];
        self::assertSame('p1', $post->id);
        self::assertSame('Nordjylland', $post->region);
        self::assertTrue($post->concluded);
        self::assertSame(57.05, $post->latitude);
        self::assertCount(2, $post->updates);
        self::assertSame('first', $post->updates[0]->text);

        // Filters were passed through as query parameters.
        self::assertNotNull($captured);
        self::assertStringContainsString('region=Nordjylland', $captured['url']);
        self::assertStringContainsString('concluded=true', $captured['url']);
        self::assertStringContainsString('limit=50', $captured['url']);
    }

    public function testIterateEventsFollowsCursor(): void
    {
        $pages = [
            new MockResponse(json_encode([
                'items' => [['id' => 'a', 'updates' => []]],
                'next_cursor' => 'C2',
            ], JSON_THROW_ON_ERROR), ['response_headers' => ['content-type' => 'application/json']]),
            new MockResponse(json_encode([
                'items' => [['id' => 'b', 'updates' => []]],
                'next_cursor' => null,
            ], JSON_THROW_ON_ERROR), ['response_headers' => ['content-type' => 'application/json']]),
        ];

        $client = new TrafikClient('http://localhost:5000', new MockHttpClient($pages));

        $ids = [];
        foreach ($client->iterateEvents() as $post) {
            $ids[] = $post->id;
        }

        self::assertSame(['a', 'b'], $ids);
    }

    public function testListOdinOffsetPagination(): void
    {
        $client = $this->clientReturning([
            'items' => [[
                'id' => 7,
                'title' => 'T',
                'first_message' => 'fm',
                'station' => 'st',
                'pubdate' => 'now',
            ]],
            'limit' => 25,
            'offset' => 0,
            'next_offset' => 25,
        ]);

        $page = $client->listOdin(q: 'fire', limit: 25);

        self::assertSame(25, $page->nextOffset);
        self::assertTrue($page->hasNextPage());
        self::assertSame(7, $page->items[0]->id);
        self::assertSame('st', $page->items[0]->station);
    }

    public function testBusDepartures(): void
    {
        $client = $this->clientReturning([
            'items' => [[
                'id' => 1,
                'bus_schedule_id' => 2,
                'line_number' => '5A',
                'stop_ext_id' => 'S1',
                'planned_time' => '08:15:00',
                'planned_minutes_since_midnight' => 495.0,
                'delay_seconds' => 42.5,
                'min_delay_seconds' => 0,
                'max_delay_seconds' => 120,
                'count' => 9,
            ]],
            'limit' => 500,
        ]);

        $result = $client->listBusDepartures();

        self::assertSame(500, $result->limit);
        self::assertSame('5A', $result->items[0]->lineNumber);
        self::assertSame(42.5, $result->items[0]->delaySeconds);
    }

    public function testApiErrorRaisesApiException(): void
    {
        $mock = new MockHttpClient(new MockResponse(
            json_encode(['error' => 'limit must not exceed 100'], JSON_THROW_ON_ERROR),
            ['http_code' => 400, 'response_headers' => ['content-type' => 'application/json']],
        ));
        $client = new TrafikClient('http://localhost:5000', $mock);

        try {
            $client->listEvents(limit: 999);
            self::fail('Expected ApiException');
        } catch (ApiException $e) {
            self::assertSame(400, $e->getStatusCode());
            self::assertSame('limit must not exceed 100', $e->getApiError());
        }
    }

    /** @param array<string, mixed> $body */
    private function clientReturning(array $body): TrafikClient
    {
        $mock = new MockHttpClient(new MockResponse(
            json_encode($body, JSON_THROW_ON_ERROR),
            ['response_headers' => ['content-type' => 'application/json']],
        ));

        return new TrafikClient('http://localhost:5000', $mock);
    }
}
