<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

/**
 * Network detection from an IIN prefix.
 *
 * Works on partial input, so it can drive a brand icon while someone is still
 * typing — which is the only reason client-side brand detection exists.
 *
 * @see https://ccgenerator.org/guides/card-brand-detection-regex/
 */
final class BrandDetector
{
    /**
     * Identify the network from a full or partial PAN, or null for input that
     * matches nothing.
     *
     * Empty input returns null rather than throwing: an empty card field is the
     * normal state before the first keystroke, not an error.
     */
    public function detect(string $pan): ?Brand
    {
        $digits = Luhn::digitsOf($pan);

        if (null === $digits) {
            return null;
        }

        $best = null;
        $bestScore = -1;

        foreach (Networks::all() as $network) {
            foreach ($network->prefixes as $prefix) {
                if (!$prefix->matches($digits)) {
                    continue;
                }

                $score = self::specificity($prefix);

                if ($score > $bestScore) {
                    $best = $network->brand;
                    $bestScore = $score;
                }
            }
        }

        return $best;
    }

    /**
     * The network key ("visa"), or null — for when a string is more convenient
     * than an enum case.
     */
    public function detectKey(string $pan): ?string
    {
        return $this->detect($pan)?->value;
    }

    /**
     * Score a matching prefix so the most specific rule wins.
     *
     * Two components, in order: how many prefix digits are pinned down, then
     * whether the rule is a literal rather than a range. The second matters
     * where two networks are allocated at the same depth — "62" is UnionPay's
     * own two-digit allocation, so it beats a two-digit range that merely spans
     * it. A number starting 6011 is Discover for the same reason: four pinned
     * digits outrank two.
     */
    private static function specificity(Prefix $prefix): int
    {
        return $prefix->width * 2 + ($prefix->isLiteral() ? 1 : 0);
    }
}
