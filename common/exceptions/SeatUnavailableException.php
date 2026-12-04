<?php

declare(strict_types=1);

namespace common\exceptions;

use RuntimeException;
use Throwable;

/**
 * Indicates that a seat operation cannot continue because the requested
 * session or seats are not currently available.
 *
 * This exception is translated into a 409 Conflict response by the API.
 * Keeping the reason in the constructor makes call sites concise while
 * producing a consistent message for logs and API consumers.
 */
final class SeatUnavailableException extends RuntimeException
{
	/**
	 * @param non-empty-string $reason Specific reason the seat operation failed.
	 */
	public function __construct(string $reason, int $code = 0, ?Throwable $previous = null)
	{
		parent::__construct('Seat operation unavailable: '.rtrim($reason, '.').'.', $code, $previous);
	}
}
