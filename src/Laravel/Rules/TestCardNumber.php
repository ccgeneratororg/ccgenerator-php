<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Laravel\Rules;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\CardValidator;
use CCGenerator\TestCards\ValidationResult;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A card-number rule that says *why* it failed.
 *
 * ```php
 * $request->validate([
 *     'card_number' => ['required', new TestCardNumber()],
 *     'amex_only'   => ['required', TestCardNumber::only('amex')],
 * ]);
 * ```
 *
 * The distinction that matters: a mistyped digit and an unsupported network are
 * different problems for the person filling in the form, and collapsing both
 * into "invalid card number" is why card fields feel broken.
 */
final class TestCardNumber implements ValidationRule
{
    /**
     * @param list<Brand|string> $allowed        Restrict to these networks; empty means any known network
     * @param bool               $requireLuhn    Reject numbers that fail the checksum
     * @param bool               $requireKnown   Reject numbers whose IIN matches no network in the table
     */
    public function __construct(
        private readonly array $allowed = [],
        private readonly bool $requireLuhn = true,
        private readonly bool $requireKnown = true,
        private readonly ?CardValidator $validator = null,
    ) {
    }

    /**
     * Restrict the rule to specific networks.
     */
    public static function only(Brand|string ...$brands): self
    {
        return new self(array_values($brands));
    }

    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (!\is_string($value) && !$value instanceof \Stringable) {
            $fail('test-cards::validation.not_a_string')->translate([
                'attribute' => $attribute,
            ]);

            return;
        }

        $result = ($this->validator ?? new CardValidator())->validate((string) $value, $this->allowed);

        foreach ($this->reasons($result) as $key => $replacements) {
            $fail($key)->translate($replacements + ['attribute' => $attribute]);

            return;
        }
    }

    /**
     * Map the structural result onto one translatable message key.
     *
     * @return array<string, array<string, string>>
     */
    private function reasons(ValidationResult $result): array
    {
        if ($result->hasError(ValidationResult::ERROR_EMPTY)) {
            return ['test-cards::validation.empty' => []];
        }

        if ($result->hasError(ValidationResult::ERROR_NON_DIGIT)) {
            return ['test-cards::validation.non_digit' => []];
        }

        if ($this->requireKnown && $result->hasError(ValidationResult::ERROR_UNKNOWN_NETWORK)) {
            return ['test-cards::validation.unknown_network' => []];
        }

        if ($result->hasError(ValidationResult::ERROR_BRAND_NOT_ALLOWED)) {
            return ['test-cards::validation.brand_not_allowed' => [
                'networks' => implode(', ', array_map(
                    static fn (Brand|string $brand): string => Brand::tryCoerce($brand)?->displayName() ?? (string) $brand,
                    $this->allowed,
                )),
            ]];
        }

        if ($result->hasError(ValidationResult::ERROR_BAD_LENGTH)) {
            return ['test-cards::validation.bad_length' => [
                'network' => $result->brand?->displayName() ?? '',
                'lengths' => implode(', ', $result->brand?->network()->lengths ?? []),
            ]];
        }

        if ($this->requireLuhn && $result->hasError(ValidationResult::ERROR_LUHN_FAILED)) {
            return ['test-cards::validation.luhn_failed' => []];
        }

        return [];
    }
}
