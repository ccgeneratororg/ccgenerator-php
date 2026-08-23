<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Random;

/**
 * A deterministic source: the same seed produces the same cards, forever.
 *
 * For fixtures, snapshot tests and reproducible CI runs — when a failure says
 * "card 41 of seed 1337 broke the input mask", you want card 41 of seed 1337 to
 * be the same number tomorrow.
 *
 * The engine is a self-contained xorshift32. It deliberately does not touch
 * mt_srand(): seeding PHP's global generator from a library would reach outside
 * the package and change the behaviour of unrelated code in the same process.
 *
 * Not cryptographically random, and not trying to be. Never use this to
 * generate anything that guards anything.
 */
final class SeededRandom implements RandomSource
{
    use DerivesValues;

    private const MASK = 0xFFFFFFFF;

    private int $state;

    public function __construct(public readonly int $seed)
    {
        // xorshift is degenerate at zero, so a zero seed takes the golden-ratio
        // constant instead of silently emitting the same digit forever.
        $this->state = ($seed & self::MASK) ?: 0x9E3779B9;
    }

    public function int(int $min, int $max): int
    {
        $range = $max - $min + 1;

        if ($range <= 1) {
            return $min;
        }

        // Rejection sampling rather than a plain modulus: taking `% $range` of a
        // 32-bit value biases the low end whenever the range does not divide
        // 2^32 evenly. Draws at or above the largest exact multiple are
        // discarded and redrawn.
        $limit = intdiv(0x100000000, $range) * $range;

        do {
            $value = $this->next();
        } while ($value >= $limit);

        return $min + $value % $range;
    }

    private function next(): int
    {
        $x = $this->state;
        $x ^= ($x << 13) & self::MASK;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & self::MASK;

        return $this->state = $x & self::MASK;
    }
}
