<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Symfony\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * Asserts that a value is a structurally valid card number.
 *
 * ```php
 * use CCGenerator\TestCards\Symfony\Validator\TestCardNumber;
 *
 * final class CheckoutInput
 * {
 *     #[TestCardNumber(networks: ['visa', 'mastercard'])]
 *     public string $cardNumber = '';
 * }
 * ```
 *
 * Structure only: IIN, digit count and the Luhn checksum. It cannot tell you
 * whether an account exists, whether it has funds, or whether the payment will
 * authorise — that is the acquirer's answer and it arrives later.
 *
 * @see https://ccgenerator.org/guides/payment-form-testing-checklist/
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class TestCardNumber extends Constraint
{
    public const LUHN_FAILED_ERROR = 'b8f9b0e4-6a1a-4a3f-9e2c-8a1d3f5b7c11';
    public const NON_DIGIT_ERROR = 'b8f9b0e4-6a1a-4a3f-9e2c-8a1d3f5b7c12';
    public const UNKNOWN_NETWORK_ERROR = 'b8f9b0e4-6a1a-4a3f-9e2c-8a1d3f5b7c13';
    public const BAD_LENGTH_ERROR = 'b8f9b0e4-6a1a-4a3f-9e2c-8a1d3f5b7c14';
    public const NETWORK_NOT_ALLOWED_ERROR = 'b8f9b0e4-6a1a-4a3f-9e2c-8a1d3f5b7c15';

    protected const ERROR_NAMES = [
        self::LUHN_FAILED_ERROR => 'LUHN_FAILED_ERROR',
        self::NON_DIGIT_ERROR => 'NON_DIGIT_ERROR',
        self::UNKNOWN_NETWORK_ERROR => 'UNKNOWN_NETWORK_ERROR',
        self::BAD_LENGTH_ERROR => 'BAD_LENGTH_ERROR',
        self::NETWORK_NOT_ALLOWED_ERROR => 'NETWORK_NOT_ALLOWED_ERROR',
    ];

    public string $message = 'This value is not a valid card number.';
    public string $nonDigitMessage = 'A card number contains digits only.';
    public string $unknownNetworkMessage = 'No card network issues numbers starting with these digits.';
    public string $lengthMessage = '{{ network }} card numbers are {{ lengths }} digits, not {{ length }}.';
    public string $networksMessage = 'This card network is not accepted. Accepted: {{ networks }}.';

    /**
     * Network keys the field accepts. Empty accepts any network in the table.
     *
     * @var list<string>
     */
    public array $networks = [];

    /**
     * When false, a broken check digit is tolerated — useful for a field that
     * stores a partially masked number rather than one a customer just typed.
     */
    public bool $requireLuhn = true;

    /**
     * @param array<string, mixed>|null $options
     * @param list<string>|null         $networks
     * @param list<string>|null         $groups
     */
    public function __construct(
        ?array $options = null,
        ?array $networks = null,
        ?bool $requireLuhn = null,
        ?string $message = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct($options ?? [], $groups, $payload);

        $this->networks = $networks ?? $this->networks;
        $this->requireLuhn = $requireLuhn ?? $this->requireLuhn;
        $this->message = $message ?? $this->message;
    }

    public function validatedBy(): string
    {
        return TestCardNumberValidator::class;
    }
}
