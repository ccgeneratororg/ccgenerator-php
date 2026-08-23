<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

/**
 * PAN validation: structure only.
 *
 * Nothing here says a card exists, has funds, or would authorise. Structural
 * validation is exactly the job of the card field in a checkout form, and
 * nothing more — the authorisation is the payment provider's call and cannot be
 * anticipated client-side.
 *
 * @see https://ccgenerator.org/credit-card-validator/
 */
final class CardValidator
{
    public function __construct(
        private readonly BrandDetector $detector = new BrandDetector(),
    ) {
    }

    /**
     * Validate the structure of a PAN. Separators are ignored.
     *
     * ISO/IEC 7812-1 allows 12 to 19 digits, so a number that passes Luhn but
     * matches no known IIN range is reported as `unknown_network` rather than
     * rejected outright — new ranges get allocated, and any table like this one
     * goes stale before the standard does.
     *
     * @param list<Brand|string> $allowed Restrict to these networks; empty means any
     */
    public function validate(string $pan, array $allowed = []): ValidationResult
    {
        $errors = [];
        $digits = str_replace([' ', '-'], '', $pan);

        if ('' === $digits) {
            return new ValidationResult(false, null, '', 0, false, [ValidationResult::ERROR_EMPTY]);
        }

        if (1 !== preg_match('/^\d+$/', $digits)) {
            return new ValidationResult(false, null, $digits, \strlen($digits), false, [ValidationResult::ERROR_NON_DIGIT]);
        }

        $luhn = Luhn::isValid($digits);
        $brand = $this->detector->detect($digits);

        if (null === $brand) {
            $errors[] = ValidationResult::ERROR_UNKNOWN_NETWORK;
        } elseif (!Networks::get($brand)->supportsLength(\strlen($digits))) {
            $errors[] = ValidationResult::ERROR_BAD_LENGTH;
        }

        if (!$luhn) {
            $errors[] = ValidationResult::ERROR_LUHN_FAILED;
        }

        if ([] !== $allowed && !$this->isAllowed($brand, $allowed)) {
            $errors[] = ValidationResult::ERROR_BRAND_NOT_ALLOWED;
        }

        return new ValidationResult(
            valid: [] === $errors,
            brand: $brand,
            pan: $digits,
            length: \strlen($digits),
            luhn: $luhn,
            errors: $errors,
        );
    }

    /**
     * The yes/no shortcut, for when the reason does not matter.
     *
     * @param list<Brand|string> $allowed
     */
    public function isValid(string $pan, array $allowed = []): bool
    {
        return $this->validate($pan, $allowed)->valid;
    }

    /**
     * @param list<Brand|string> $allowed
     */
    private function isAllowed(?Brand $brand, array $allowed): bool
    {
        if (null === $brand) {
            return false;
        }

        foreach ($allowed as $candidate) {
            if (Brand::tryCoerce($candidate) === $brand) {
                return true;
            }
        }

        return false;
    }
}
