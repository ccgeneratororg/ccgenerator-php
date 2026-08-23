<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

/**
 * The outcome of validating a PAN's structure.
 *
 * `errors` holds stable machine-readable codes rather than sentences, so you
 * can map them to your own copy and your own translations without parsing
 * English.
 */
final class ValidationResult implements \JsonSerializable
{
    public const ERROR_EMPTY = 'empty';
    public const ERROR_NON_DIGIT = 'non_digit';
    public const ERROR_UNKNOWN_NETWORK = 'unknown_network';
    public const ERROR_BAD_LENGTH = 'bad_length';
    public const ERROR_LUHN_FAILED = 'luhn_failed';
    public const ERROR_BRAND_NOT_ALLOWED = 'brand_not_allowed';

    /**
     * @param list<string> $errors
     */
    public function __construct(
        public readonly bool $valid,
        public readonly ?Brand $brand,
        public readonly string $pan,
        public readonly int $length,
        public readonly bool $luhn,
        public readonly array $errors,
    ) {
    }

    /**
     * The network key ("visa"), or null when nothing matched.
     */
    public function network(): ?string
    {
        return $this->brand?->value;
    }

    public function hasError(string $code): bool
    {
        return \in_array($code, $this->errors, true);
    }

    public function firstError(): ?string
    {
        return $this->errors[0] ?? null;
    }

    /**
     * @return array{valid: bool, network: string|null, pan: string, length: int, luhn: bool, errors: list<string>}
     */
    public function toArray(): array
    {
        return [
            'valid' => $this->valid,
            'network' => $this->brand?->value,
            'pan' => $this->pan,
            'length' => $this->length,
            'luhn' => $this->luhn,
            'errors' => $this->errors,
        ];
    }

    /**
     * @return array{valid: bool, network: string|null, pan: string, length: int, luhn: bool, errors: list<string>}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
