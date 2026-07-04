<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Exception;

/**
 * Thrown when the request never produced a valid HTTP response
 * (network failure, DNS, timeout, unparseable JSON, ...).
 */
final class TransportException extends \RuntimeException implements TrafikException
{
}
