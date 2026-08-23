<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Exception;

/**
 * A caller passed something this package cannot work with.
 *
 * Extends the SPL exception so existing `catch (\InvalidArgumentException)`
 * blocks keep working.
 */
class InvalidArgumentException extends \InvalidArgumentException implements TestCardsException
{
}
