<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

/**
 * One synthetic card.
 *
 * Structurally valid and financially inert: the number satisfies the Luhn
 * checksum and sits inside a published IIN range, and it corresponds to no
 * account at any issuer. That is the whole point — it exercises a card field,
 * it does not buy anything.
 *
 * @see https://ccgenerator.org/guides/why-generated-cards-have-no-balance/
 */
final class Card implements \JsonSerializable, \Stringable
{
    public function __construct(
        public readonly Brand $brand,
        public readonly string $pan,
        public readonly string $cvv,
        public readonly string $expiryMonth,
        public readonly string $expiryYear,
    ) {
    }

    /**
     * The network key: "mastercard".
     */
    public function network(): string
    {
        return $this->brand->value;
    }

    /**
     * The display name: "Mastercard".
     */
    public function networkName(): string
    {
        return $this->brand->displayName();
    }

    /**
     * The PAN grouped the way the network prints it: "3782 822463 10005".
     */
    public function formatted(): string
    {
        return $this->brand->network()->format($this->pan);
    }

    /**
     * The expiry as a card field expects it: "09/29", or "09/2029" with
     * `$shortYear: false`.
     */
    public function expiry(string $separator = '/', bool $shortYear = true): string
    {
        $year = $shortYear ? substr($this->expiryYear, -2) : $this->expiryYear;

        return $this->expiryMonth . $separator . $year;
    }

    /**
     * @return array{network: string, networkName: string, pan: string, formatted: string, cvv: string, expiryMonth: string, expiryYear: string}
     */
    public function toArray(): array
    {
        return [
            'network' => $this->brand->value,
            'networkName' => $this->brand->displayName(),
            'pan' => $this->pan,
            'formatted' => $this->formatted(),
            'cvv' => $this->cvv,
            'expiryMonth' => $this->expiryMonth,
            'expiryYear' => $this->expiryYear,
        ];
    }

    /**
     * @return array{network: string, networkName: string, pan: string, formatted: string, cvv: string, expiryMonth: string, expiryYear: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString(): string
    {
        return $this->pan;
    }
}
