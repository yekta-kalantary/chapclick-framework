<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

use RuntimeException;

/**
 * An invalid or disallowed registration. Messages are not user-facing.
 */
final class RegistrationException extends RuntimeException
{
}
