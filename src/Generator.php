<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

use CCGenerator\TestCards\Exception\InvalidArgumentException;
use CCGenerator\TestCards\Random\CryptoRandom;
use CCGenerator\TestCards\Random\RandomSource;
use CCGenerator\TestCards\Random\SeededRandom;

/**
 * Synthetic card generation.
 *
 * Stateless apart from its random source, so it is safe to register as a
 * singleton in a container and share across a request.
 *
 * @see https://ccgenerator.org/credit-card-number-generator/
 */
final class Generator
{
    public function __construct(
        private readonly RandomSource $random = new CryptoRandom(),
        private readonly int $defaultExpiryYearsAhead = 5,
    ) {
    }

    /**
     * A generator whose output is reproducible: the same seed yields the same
     * sequence of cards on every run, on every machine, forever.
     */
    public static function seeded(int $seed, int $defaultExpiryYearsAhead = 5): self
    {
        return new self(new SeededRandom($seed), $defaultExpiryYearsAhead);
    }

    /**
     * One synthetic card.
     *
     * @param Brand|string|null $brand             Network key or enum case; null picks one at random
     * @param int|null          $length            Force one of the network's accepted lengths
     * @param int|null          $expiryYearsAhead  Upper bound for the expiry year
     *
     * @throws Exception\UnknownNetworkException if the network is not in the table
     * @throws InvalidArgumentException          if the network never issues that length
     */
    public function generate(
        Brand|string|null $brand = null,
        ?int $length = null,
        ?int $expiryYearsAhead = null,
    ): Card {
        $network = Networks::get(
            null === $brand ? $this->random->pick(Brand::cases()) : Brand::coerce($brand),
        );

        $length ??= $this->random->pick($network->lengths);

        if (!$network->supportsLength($length)) {
            // Loud on purpose. generate('amex', length: 16) is a mistake, and a
            // silently-corrected one produces a fixture that proves nothing.
            throw new InvalidArgumentException(sprintf(
                '%s does not issue %d-digit numbers — accepted lengths: %s.',
                $network->name,
                $length,
                implode(', ', $network->lengths),
            ));
        }

        $prefix = $this->random->pick($network->prefixes)->pick($this->random);
        $payload = $prefix . $this->random->digits($length - \strlen($prefix) - 1);

        return new Card(
            brand: $network->brand,
            pan: Luhn::complete($payload),
            cvv: $this->random->digits($network->cvvLength),
            expiryMonth: str_pad((string) $this->random->int(1, 12), 2, '0', \STR_PAD_LEFT),
            expiryYear: (string) ((int) date('Y') + $this->random->int(1, $expiryYearsAhead ?? $this->defaultExpiryYearsAhead)),
        );
    }

    /**
     * `$count` cards.
     *
     * Numbers are not deduplicated: collisions are vanishingly unlikely at any
     * realistic count, and silently discarding draws would bias the output.
     *
     * @return list<Card>
     *
     * @throws InvalidArgumentException if the count is not positive
     */
    public function many(
        int $count,
        Brand|string|null $brand = null,
        ?int $length = null,
        ?int $expiryYearsAhead = null,
    ): array {
        if ($count < 1) {
            throw new InvalidArgumentException('Count must be a positive integer.');
        }

        $cards = [];

        for ($i = 0; $i < $count; ++$i) {
            $cards[] = $this->generate($brand, $length, $expiryYearsAhead);
        }

        return $cards;
    }

    /**
     * One card per supported network — the batch you actually want in a form
     * test, because it covers 14, 15, 16 and 19 digits and both CVV lengths.
     *
     * @return array<string, Card>
     */
    public function oneOfEach(?int $expiryYearsAhead = null): array
    {
        $cards = [];

        foreach (Brand::cases() as $brand) {
            $cards[$brand->value] = $this->generate($brand, expiryYearsAhead: $expiryYearsAhead);
        }

        return $cards;
    }

    /**
     * A number that is *almost* right: valid prefix, valid length, broken check
     * digit. The most useful negative test input there is, because it is the
     * one a naive "16 digits and starts with 4" validator lets through.
     */
    public function invalid(Brand|string|null $brand = null, ?int $length = null): string
    {
        $pan = $this->generate($brand, $length)->pan;
        $last = (int) $pan[\strlen($pan) - 1];

        return substr($pan, 0, -1) . (($last + 1) % 10);
    }
}
