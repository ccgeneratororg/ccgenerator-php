<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Unit;

use CCGenerator\TestCards\Random\CryptoRandom;
use CCGenerator\TestCards\Random\RandomSource;
use CCGenerator\TestCards\Random\SeededRandom;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SeededRandomTest extends TestCase
{
    /**
     * @return list<array{RandomSource}>
     */
    public static function sources(): array
    {
        return [[new CryptoRandom()], [new SeededRandom(4242)]];
    }

    #[DataProvider('sources')]
    public function testStaysInsideTheRequestedRange(RandomSource $random): void
    {
        for ($i = 0; $i < 2000; ++$i) {
            $value = $random->int(3, 7);

            $this->assertGreaterThanOrEqual(3, $value);
            $this->assertLessThanOrEqual(7, $value);
        }
    }

    #[DataProvider('sources')]
    public function testDigitsAreDigits(RandomSource $random): void
    {
        $this->assertMatchesRegularExpression('/^\d{12}$/', $random->digits(12));
        $this->assertSame('', $random->digits(0));
    }

    #[DataProvider('sources')]
    public function testCoversEveryValueInASmallRange(RandomSource $random): void
    {
        // A generator that never emits one of five values is broken in a way
        // that only shows up as a test corpus with a hole in it.
        $seen = [];

        for ($i = 0; $i < 1000; ++$i) {
            $seen[$random->int(0, 4)] = true;
        }

        ksort($seen);
        $this->assertSame([0, 1, 2, 3, 4], array_keys($seen));
    }

    public function testTheSameSeedProducesTheSameSequence(): void
    {
        $a = new SeededRandom(2026);
        $b = new SeededRandom(2026);

        for ($i = 0; $i < 100; ++$i) {
            $this->assertSame($a->int(0, 1_000_000), $b->int(0, 1_000_000));
        }
    }

    public function testAZeroSeedDoesNotCollapse(): void
    {
        // xorshift is degenerate at zero; a naive implementation returns the
        // same digit forever.
        $random = new SeededRandom(0);
        $digits = $random->digits(40);

        $this->assertGreaterThan(1, \count(array_unique(str_split($digits))));
    }

    #[DataProvider('sources')]
    public function testDistributionIsNotObviouslyBiased(RandomSource $random): void
    {
        // Rejection sampling rather than a modulus. With 12,000 draws over 10
        // buckets the expected count is 1,200; a modulus bias in this engine
        // shows up far outside a ±30% band.
        $counts = array_fill(0, 10, 0);

        for ($i = 0; $i < 12_000; ++$i) {
            ++$counts[$random->int(0, 9)];
        }

        foreach ($counts as $digit => $count) {
            $this->assertGreaterThan(840, $count, "digit {$digit} under-sampled");
            $this->assertLessThan(1560, $count, "digit {$digit} over-sampled");
        }
    }
}
