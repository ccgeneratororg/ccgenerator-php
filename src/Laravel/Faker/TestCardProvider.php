<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Laravel\Faker;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\Card;
use CCGenerator\TestCards\CardService;

/**
 * Faker formatters for model factories.
 *
 * ```php
 * // database/factories/PaymentMethodFactory.php
 * return [
 *     'brand'  => $this->faker->testCardBrand(),
 *     'number' => $this->faker->testCardNumber('visa'),
 *     'cvv'    => $this->faker->testCardCvv('visa'),
 *     'expiry' => $this->faker->testCardExpiry(),
 * ];
 * ```
 *
 * Registered automatically by the service provider when Faker is installed, so
 * in a Laravel application there is nothing to wire. Outside Laravel:
 *
 * ```php
 * $faker = Faker\Factory::create();
 * $faker->addProvider(new TestCardProvider());
 * ```
 *
 * Faker ships its own `creditCardNumber()`, and it is fine as far as it goes:
 * Visa, Mastercard, Amex, Discover and JCB, all 16 digits except Amex's 15.
 * This provider exists for what is missing from that list — Diners Club at 14,
 * Maestro and UnionPay at 19, Troy, a CVV sized per network rather than always
 * three digits, and a validator that agrees with the generator. The 19-digit
 * Maestro is the case that actually breaks form code.
 */
final class TestCardProvider
{
    public function __construct(
        private readonly CardService $cards = new CardService(),
    ) {
    }

    /**
     * A Luhn-valid PAN, digits only.
     */
    public function testCardNumber(Brand|string|null $network = null, ?int $length = null): string
    {
        return $this->cards->generate($network, $length)->pan;
    }

    /**
     * A PAN grouped for display: "4539 8776 1234 5678".
     */
    public function testCardNumberFormatted(Brand|string|null $network = null, ?int $length = null): string
    {
        return $this->cards->generate($network, $length)->formatted();
    }

    /**
     * A number that looks right and fails the checksum — for the negative half
     * of a test suite.
     */
    public function invalidCardNumber(Brand|string|null $network = null): string
    {
        return $this->cards->invalid($network);
    }

    /**
     * A network key: "visa", "amex", …
     */
    public function testCardBrand(): string
    {
        return $this->cards->generate()->brand->value;
    }

    /**
     * A display name: "American Express".
     */
    public function testCardBrandName(): string
    {
        return $this->cards->generate()->brand->displayName();
    }

    /**
     * A CVV of the right length for the network — 4 digits for Amex, 3 for
     * everything else.
     */
    public function testCardCvv(Brand|string|null $network = null): string
    {
        return $this->cards->generate($network)->cvv;
    }

    /**
     * "09/29" by default; pass false for a four-digit year.
     */
    public function testCardExpiry(bool $shortYear = true): string
    {
        return $this->cards->generate()->expiry('/', $shortYear);
    }

    /**
     * The whole card, when a factory needs the fields to agree with each other.
     */
    public function testCard(Brand|string|null $network = null, ?int $length = null): Card
    {
        return $this->cards->generate($network, $length);
    }
}
