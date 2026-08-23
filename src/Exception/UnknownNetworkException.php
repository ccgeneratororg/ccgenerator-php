<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Exception;

use CCGenerator\TestCards\Brand;

/**
 * The requested network is not in the rule table.
 *
 * Thrown rather than silently falling back to a default: a typo in
 * `generate('mastercarrd')` is a mistake worth failing loudly, because the
 * quiet alternative is a test suite that has silently only ever exercised Visa.
 */
final class UnknownNetworkException extends InvalidArgumentException
{
    public static function for(string $network): self
    {
        return new self(sprintf(
            'Unknown card network "%s" — expected one of: %s.',
            $network,
            implode(', ', array_map(static fn (Brand $brand): string => $brand->value, Brand::cases())),
        ));
    }
}
