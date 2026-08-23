<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Random;

/**
 * Where the generator's digits come from.
 *
 * Two implementations ship: {@see CryptoRandom} for ordinary use and
 * {@see SeededRandom} for fixtures that have to come out the same on every run.
 * Implement it yourself if you need to plug in a different engine.
 */
interface RandomSource
{
    /**
     * A uniform integer in [$min, $max], inclusive.
     */
    public function int(int $min, int $max): int;

    /**
     * A string of `$length` random digits.
     */
    public function digits(int $length): string;

    /**
     * A uniformly chosen element of a non-empty list.
     *
     * @template T
     *
     * @param list<T> $items
     *
     * @return T
     */
    public function pick(array $items): mixed;
}
