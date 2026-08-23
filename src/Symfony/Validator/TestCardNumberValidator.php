<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Symfony\Validator;

use CCGenerator\TestCards\CardValidator;
use CCGenerator\TestCards\ValidationResult;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Turns a {@see ValidationResult} into at most one violation, chosen so the
 * message names the actual problem.
 */
final class TestCardNumberValidator extends ConstraintValidator
{
    public function __construct(
        private readonly CardValidator $cards = new CardValidator(),
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof TestCardNumber) {
            throw new UnexpectedTypeException($constraint, TestCardNumber::class);
        }

        // Emptiness is NotBlank's job, not this constraint's. Composing the two
        // is what lets an optional card field stay optional.
        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_scalar($value) && !$value instanceof \Stringable) {
            throw new UnexpectedValueException($value, 'string');
        }

        $result = $this->cards->validate((string) $value, $constraint->networks);

        if ($result->valid) {
            return;
        }

        [$message, $code, $parameters] = $this->explain($result, $constraint);

        if (null === $message) {
            return;
        }

        $this->context->buildViolation($message)
            ->setParameters($parameters + ['{{ value }}' => $this->formatValue((string) $value)])
            ->setCode($code)
            ->addViolation();
    }

    /**
     * @return array{0: string|null, 1: string|null, 2: array<string, string>}
     */
    private function explain(ValidationResult $result, TestCardNumber $constraint): array
    {
        if ($result->hasError(ValidationResult::ERROR_NON_DIGIT)) {
            return [$constraint->nonDigitMessage, TestCardNumber::NON_DIGIT_ERROR, []];
        }

        if ($result->hasError(ValidationResult::ERROR_BRAND_NOT_ALLOWED)) {
            return [
                $constraint->networksMessage,
                TestCardNumber::NETWORK_NOT_ALLOWED_ERROR,
                ['{{ networks }}' => implode(', ', $constraint->networks)],
            ];
        }

        if ($result->hasError(ValidationResult::ERROR_UNKNOWN_NETWORK)) {
            return [$constraint->unknownNetworkMessage, TestCardNumber::UNKNOWN_NETWORK_ERROR, []];
        }

        if ($result->hasError(ValidationResult::ERROR_BAD_LENGTH)) {
            return [
                $constraint->lengthMessage,
                TestCardNumber::BAD_LENGTH_ERROR,
                [
                    '{{ network }}' => $result->brand?->displayName() ?? '',
                    '{{ lengths }}' => implode(' or ', $result->brand?->network()->lengths ?? []),
                    '{{ length }}' => (string) $result->length,
                ],
            ];
        }

        if ($result->hasError(ValidationResult::ERROR_LUHN_FAILED) && $constraint->requireLuhn) {
            return [$constraint->message, TestCardNumber::LUHN_FAILED_ERROR, []];
        }

        return [null, null, []];
    }
}
