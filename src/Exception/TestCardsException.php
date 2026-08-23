<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Exception;

/**
 * Marker for every exception this package throws.
 *
 * Catching this interface catches everything from the package and nothing else,
 * which is what you want in a test helper: a bad network key in a fixture should
 * not be indistinguishable from an \InvalidArgumentException thrown by the code
 * under test.
 */
interface TestCardsException extends \Throwable
{
}
