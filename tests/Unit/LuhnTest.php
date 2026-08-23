<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Unit;

use CCGenerator\TestCards\Exception\InvalidArgumentException;
use CCGenerator\TestCards\Luhn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LuhnTest extends TestCase
{
    /**
     * @return list<array{string}>
     */
    public static function validNumbers(): array
    {
        return [
            ['4539148803436467'],
            ['5425233430109903'],
            ['374245455400126'],
            ['6011111111111117'],
            ['30569309025904'],
            ['3530111333300000'],
            ['4111 1111 1111 1111'],
            ['4111-1111-1111-1111'],
        ];
    }

    #[DataProvider('validNumbers')]
    public function testAcceptsValidNumbers(string $pan): void
    {
        $this->assertTrue(Luhn::isValid($pan));
    }

    public function testRejectsABrokenCheckDigit(): void
    {
        $this->assertFalse(Luhn::isValid('4111111111111112'));
    }

    public function testRejectsNonDigitsRatherThanStrippingThem(): void
    {
        // "4111a111..." is a data-entry bug worth surfacing, not whitespace
        // worth forgiving.
        $this->assertFalse(Luhn::isValid('4111a11111111111'));
        $this->assertFalse(Luhn::isValid('not a card'));
        $this->assertFalse(Luhn::isValid(''));
    }

    public function testRejectsASingleZero(): void
    {
        // The classic false positive: a bare "0" sums to zero, which divides by
        // ten, so a naive implementation calls it valid.
        $this->assertFalse(Luhn::isValid('0'));

        // "00" genuinely satisfies the checksum, and this method is a checksum
        // and nothing else. Rejecting short input is CardValidator's job, which
        // knows about IIN ranges and per-network lengths.
        $this->assertTrue(Luhn::isValid('00'));
        $this->assertFalse((new \CCGenerator\TestCards\CardValidator())->isValid('00'));
    }

    public function testCheckDigitCompletesAPayload(): void
    {
        $this->assertSame('1', Luhn::checkDigit('411111111111111'));
        $this->assertSame('4111111111111111', Luhn::complete('411111111111111'));
    }

    public function testCheckDigitRejectsNonDigits(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Luhn::checkDigit('4111 1111');
    }

    public function testCatchesEverySingleDigitError(): void
    {
        // The property the checksum actually guarantees, checked exhaustively
        // rather than asserted in a comment.
        $pan = '4539148803436467';

        for ($position = 0; $position < \strlen($pan); ++$position) {
            for ($digit = 0; $digit <= 9; ++$digit) {
                if ((int) $pan[$position] === $digit) {
                    continue;
                }

                $mutated = substr_replace($pan, (string) $digit, $position, 1);

                $this->assertFalse(
                    Luhn::isValid($mutated),
                    sprintf('Luhn missed a single-digit error at position %d: %s', $position, $mutated),
                );
            }
        }
    }

    public function testDocumentedBlindSpotTransposedZeroNine(): void
    {
        // Luhn catches every adjacent transposition except 09 <-> 90. Any claim
        // that it catches all transpositions is wrong, and this pins it.
        $withZeroNine = '4091111111111115';
        $withNineZero = substr_replace($withZeroNine, '90', 1, 2);

        $this->assertSame('09', substr($withZeroNine, 1, 2));
        $this->assertSame('4901111111111115', $withNineZero);
        $this->assertTrue(Luhn::isValid($withZeroNine));
        $this->assertTrue(Luhn::isValid($withNineZero), 'the documented blind spot');
    }
}
