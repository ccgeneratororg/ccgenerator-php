<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Unit;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\BrandDetector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BrandDetectorTest extends TestCase
{
    private BrandDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new BrandDetector();
    }

    /**
     * @return list<array{string, Brand}>
     */
    public static function knownNumbers(): array
    {
        return [
            ['4111111111111111', Brand::Visa],
            ['5555555555554444', Brand::Mastercard],
            ['2223003122003222', Brand::Mastercard],
            ['378282246310005', Brand::Amex],
            ['6011111111111117', Brand::Discover],
            ['3530111333300000', Brand::Jcb],
            ['30569309025904', Brand::Diners],
            ['6759649826438453', Brand::Maestro],
            ['6200000000000005', Brand::UnionPay],
            ['9792000000000001', Brand::Troy],
        ];
    }

    #[DataProvider('knownNumbers')]
    public function testIdentifiesEachNetwork(string $pan, Brand $expected): void
    {
        $this->assertSame($expected, $this->detector->detect($pan));
    }

    public function testCoversTheWholeMastercardTwoSeries(): void
    {
        // 222100–272099 has been live since 2017 and is the single most common
        // gap in home-made brand detection.
        $this->assertSame(Brand::Mastercard, $this->detector->detect('2221000000000009'));
        $this->assertSame(Brand::Mastercard, $this->detector->detect('2720999999999999'));

        $this->assertNotSame(Brand::Mastercard, $this->detector->detect('2220999999999999'));
        $this->assertNotSame(Brand::Mastercard, $this->detector->detect('2721000000000000'));
    }

    public function testPrefersTheMostSpecificPrefix(): void
    {
        // 6011 is Discover, not Maestro, even though shorter rules also match.
        $this->assertSame(Brand::Discover, $this->detector->detect('6011111111111117'));
        $this->assertSame(Brand::Troy, $this->detector->detect('9792'));
        $this->assertSame(Brand::UnionPay, $this->detector->detect('6200'));
    }

    public function testMaestroDoesNotSwallowDiscoverOrUnionPay(): void
    {
        // The "50, 56–69" shorthand would call all three of these Maestro.
        $this->assertSame(Brand::Discover, $this->detector->detect('6511111111111119'));
        $this->assertSame(Brand::Discover, $this->detector->detect('6440000000000008'));
        $this->assertSame(Brand::UnionPay, $this->detector->detect('6250000000000000'));
    }

    public function testWorksOnPartialInputForLiveBrandIndicators(): void
    {
        $this->assertSame(Brand::Visa, $this->detector->detect('4'));
        $this->assertSame(Brand::Amex, $this->detector->detect('34'));
        $this->assertSame(Brand::Mastercard, $this->detector->detect('22'));
        $this->assertSame(Brand::Mastercard, $this->detector->detect('222'));
    }

    public function testIgnoresSeparators(): void
    {
        $this->assertSame(Brand::Visa, $this->detector->detect('4111 1111 1111 1111'));
        $this->assertSame(Brand::Amex, $this->detector->detect('3782-822463-10005'));
    }

    public function testReturnsNullRatherThanGuessing(): void
    {
        $this->assertNull($this->detector->detect(''));
        $this->assertNull($this->detector->detect('1'));
        $this->assertNull($this->detector->detect('abcd'));
        $this->assertNull($this->detector->detectKey('7'));
    }
}
