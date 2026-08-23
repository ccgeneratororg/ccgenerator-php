<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Random;

/**
 * The default source: PHP's CSPRNG via random_int().
 *
 * This is not a security property — nothing here protects anything, and the
 * output is synthetic test data by definition. It is a correctness one:
 * random_int() is uniform, and a biased generator under-samples part of the
 * range, which is precisely the gap a test corpus exists to close.
 */
final class CryptoRandom implements RandomSource
{
    use DerivesValues;

    public function int(int $min, int $max): int
    {
        return random_int($min, $max);
    }
}
