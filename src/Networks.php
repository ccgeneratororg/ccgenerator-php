<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

/**
 * The card network rule table.
 *
 * This is the same table the generators on https://ccgenerator.org/ run on, and
 * the same one the JavaScript package (@ccgenerator/test-cards) ships. Ranges
 * come from ISO/IEC 7812-1 and the networks' own published IIN allocations.
 *
 * Three entries are worth calling out, because they are the ones hand-rolled
 * card fixtures most often get wrong:
 *
 *   - Mastercard's 2-series (222100–272099) has been live since 2017. Code that
 *     only checks 51–55 rejects a real, in-issue Mastercard.
 *   - Maestro is not "50, 56–69". That approximation swallows Discover's 6011,
 *     65 and 644–649 and UnionPay's 62, so a generator built on it emits
 *     numbers that are not Maestro at all.
 *   - Not every network is 16 digits. Amex is 15, classic Diners Club is 14,
 *     and Maestro and UnionPay issue at 19 as well as 16.
 *
 * @see https://ccgenerator.org/guides/bin-iin-explained/
 * @see https://ccgenerator.org/guides/card-number-length-by-network/
 */
final class Networks
{
    /** @var array<string, Network>|null */
    private static ?array $table = null;

    /**
     * Every network, keyed by its string key.
     *
     * @return array<string, Network>
     */
    public static function all(): array
    {
        return self::$table ??= self::build();
    }

    /**
     * @throws Exception\UnknownNetworkException
     */
    public static function get(Brand|string $brand): Network
    {
        return self::all()[Brand::coerce($brand)->value];
    }

    public static function tryGet(Brand|string|null $brand): ?Network
    {
        $resolved = Brand::tryCoerce($brand);

        return null === $resolved ? null : self::get($resolved);
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return Brand::keys();
    }

    /**
     * @return array<string, Network>
     */
    private static function build(): array
    {
        $table = [];

        foreach (self::rules() as $key => [$prefixes, $lengths, $cvvLength, $groups]) {
            $brand = Brand::from($key);

            $table[$key] = new Network(
                brand: $brand,
                name: $brand->displayName(),
                prefixes: $prefixes,
                lengths: $lengths,
                cvvLength: $cvvLength,
                groups: $groups,
            );
        }

        return $table;
    }

    /**
     * @return array<string, array{list<Prefix>, list<int>, int, list<int>}>
     */
    private static function rules(): array
    {
        $literal = Prefix::literal(...);
        $range = Prefix::range(...);

        return [
            'visa' => [
                [$literal('4')],
                [16], 3, [4, 4, 4, 4],
            ],
            'mastercard' => [
                // 51–55 is the classic allocation; 2221–2720 is the 2-series,
                // in issue since 2017 and missing from most home-made tables.
                [$range(51, 55), $range(2221, 2720)],
                [16], 3, [4, 4, 4, 4],
            ],
            'amex' => [
                [$literal('34'), $literal('37')],
                [15], 4, [4, 6, 5],
            ],
            'discover' => [
                [$literal('6011'), $literal('65'), $range(644, 649)],
                [16], 3, [4, 4, 4, 4],
            ],
            'jcb' => [
                [$range(3528, 3589)],
                [16], 3, [4, 4, 4, 4],
            ],
            'diners' => [
                [$range(300, 305), $literal('36'), $literal('38'), $literal('39')],
                [14], 3, [4, 6, 4],
            ],
            'maestro' => [
                // The allocations Maestro actually issues on — not the
                // "50, 56–69" shorthand that collides with Discover and
                // UnionPay.
                [$literal('50'), $range(56, 58), $literal('6304'), $literal('6759'), $range(6761, 6763)],
                [16, 19], 3, [4, 4, 4, 4, 3],
            ],
            'unionpay' => [
                [$literal('62'), $literal('81')],
                [16, 19], 3, [4, 4, 4, 4, 3],
            ],
            'troy' => [
                [$literal('9792')],
                [16], 3, [4, 4, 4, 4],
            ],
        ];
    }
}
