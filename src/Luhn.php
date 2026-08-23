<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

use CCGenerator\TestCards\Exception\InvalidArgumentException;

/**
 * The Luhn mod-10 checksum (ISO/IEC 7812-1, Annex B).
 *
 * It catches every single-digit typo and most transpositions. It does not catch
 * a transposed "09" ↔ "90", and it says nothing whatsoever about whether an
 * account exists — a number can pass every check here and still be declined for
 * a dozen reasons no client can see.
 *
 * @see https://ccgenerator.org/guides/luhn-algorithm/
 */
final class Luhn
{
    /**
     * The digit that completes `$payload` into a Luhn-valid number.
     *
     * `$payload` is the number *without* its final check digit — for a 16-digit
     * PAN that is 15 digits.
     *
     * @throws InvalidArgumentException if the payload is not a non-empty digit string
     */
    public static function checkDigit(string $payload): string
    {
        if (1 !== preg_match('/^\d+$/', $payload)) {
            throw new InvalidArgumentException('Luhn::checkDigit() expects a non-empty string of digits.');
        }

        // Appending "0" puts the payload digits in the parity they will have
        // once the real check digit occupies the last position.
        return (string) ((10 - self::sum($payload . '0') % 10) % 10);
    }

    /**
     * `$payload` with its check digit appended.
     */
    public static function complete(string $payload): string
    {
        return $payload . self::checkDigit($payload);
    }

    /**
     * Whether a number satisfies the checksum.
     *
     * Spaces and hyphens are ignored, so "4111 1111 1111 1111" and
     * "4111-1111-1111-1111" both work. Anything else non-numeric is rejected
     * rather than silently stripped: a letter in a PAN is a data-entry bug
     * worth surfacing, not whitespace worth forgiving.
     *
     * Input shorter than two digits is false. A bare "0" sums to zero and so
     * passes a naive mod-10 test — it is the classic false positive in
     * hand-written implementations, and it is not a card number.
     */
    public static function isValid(string $pan): bool
    {
        $digits = self::digitsOf($pan);

        if (null === $digits || \strlen($digits) < 2) {
            return false;
        }

        return 0 === self::sum($digits) % 10;
    }

    /**
     * Strip separators, or null if anything other than digits, spaces and
     * hyphens is present.
     *
     * @internal
     */
    public static function digitsOf(string $pan): ?string
    {
        $digits = str_replace([' ', '-'], '', $pan);

        return 1 === preg_match('/^\d+$/', $digits) ? $digits : null;
    }

    /**
     * Sum a digit string under the Luhn weighting, doubling from the right.
     */
    private static function sum(string $digits): int
    {
        $sum = 0;
        $double = false;

        for ($i = \strlen($digits) - 1; $i >= 0; --$i) {
            $value = \ord($digits[$i]) - 48;

            if ($double) {
                $value *= 2;

                if ($value > 9) {
                    $value -= 9;
                }
            }

            $sum += $value;
            $double = !$double;
        }

        return $sum;
    }
}
