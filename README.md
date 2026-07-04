# trafik-client

A small Symfony-based PHP client for the **Historic traffic API** (`trafikhistorik`).
It wraps every endpoint of the OpenAPI 1.0.0 spec in typed methods and returns
typed model objects instead of loose arrays.

Built on [`symfony/http-client`](https://symfony.com/doc/current/http_client.html),
so you can plug in retries, proxies, logging, or a `MockHttpClient` for tests.

## Requirements

- PHP 8.1+
- `symfony/http-client` ^6.4 || ^7.0

## Installation

```bash
composer require runezj/trafikclient
```

## Usage

```php
use Runezj\TrafikClient\TrafikClient;

$client = TrafikClient::create('http://localhost:5000');

// Liveness
$client->isHealthy();            // bool
$client->health();               // ['status' => 'ok']

// Incident posts (keyset / cursor pagination)
$page = $client->listEvents(
    region: 'Nordjylland',
    type: 'roadworks',
    concluded: false,            // bool|null -> true/false query param
    limit: 50,                   // 1..100
);
foreach ($page as $post) {
    echo $post->id, ' ', $post->text, "\n";
    foreach ($post->updates as $update) {
        echo '  - ', $update->text, "\n";
    }
}
if ($page->hasNextPage()) {
    $next = $client->listEvents(region: 'Nordjylland', cursor: $page->nextCursor);
}

// ...or let the client follow the cursor for you:
foreach ($client->iterateEvents(region: 'Nordjylland') as $post) {
    // every post across every page
}

// Bus departures (not paginated, up to 500 aggregated points)
foreach ($client->listBusDepartures() as $dep) {
    printf("%s @ %s: avg %.0fs delay\n", $dep->lineNumber, $dep->plannedTime, $dep->delaySeconds);
}

// Odin messages (offset pagination)
$odin = $client->listOdin(q: 'Aalborg', limit: 25, offset: 0);
$odin->nextOffset;               // int|null

// Vejdirektoratet announcements (offset pagination)
$vej = $client->listVejdirektoratet(q: 'motorvej', region: 'Syddanmark');
```

## Return types

| Method                     | Returns                                    |
| -------------------------- | ------------------------------------------ |
| `health()`                 | `array<string, mixed>`                     |
| `isHealthy()`              | `bool`                                     |
| `listEvents()`             | `Response\EventsPage` (of `Model\Post`)    |
| `iterateEvents()`          | `Generator<Model\Post>` (all pages)        |
| `listBusDepartures()`      | `Response\BusDeparturesResult`             |
| `listOdin()`               | `Response\OdinPage` (of `Model\OdinItem`)  |
| `listVejdirektoratet()`    | `Response\VejdirektoratetPage`             |

The `*Page` / `*Result` objects are `Countable` and iterable (`foreach`), and
expose their raw `items` array plus pagination fields (`nextCursor`,
`nextOffset`, ...).

## Error handling

- `Runezj\TrafikClient\Exception\ApiException` — the API returned a non-2xx status.
  Use `getStatusCode()` and `getApiError()` (the API's `{"error": "..."}` string).
- `Runezj\TrafikClient\Exception\TransportException` — the request never completed
  (network failure) or the body could not be decoded.

Both implement `Runezj\TrafikClient\Exception\TrafikException`, so you can catch that
one interface for anything this library throws.

```php
use Runezj\TrafikClient\Exception\ApiException;
use Runezj\TrafikClient\Exception\TrafikException;

try {
    $client->listEvents(limit: 999);
} catch (ApiException $e) {
    // $e->getStatusCode() === 400, $e->getApiError() === 'limit must not exceed 100'
} catch (TrafikException $e) {
    // transport/decoding problem
}
```

## Testing

```bash
composer install
vendor/bin/phpunit
```

Tests use Symfony's `MockHttpClient`, so they run without a live API.
