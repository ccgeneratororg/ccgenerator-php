<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

/**
 * The static front door.
 *
 * ```php
 * use CCGenerator\TestCards\TestCards;
 *
 * $card = TestCards::generate('visa');
 * TestCards::validate($card->pan)->valid; // true
 * ```
 *
 * Every call here delegates to a shared {@see CardService}. In application code
 * that already has a container, inject `CardService` instead — it is the same
 * API and it can be swapped in a test.
 */
final class TestCards
{
    private static ?CardService $service = null;

    private function __construct()
    {
    }

    public static function generate(
        Brand|string|null $brand = null,
        ?int $length = null,
        ?int $expiryYearsAhead = null,
    ): Card {
        return self::service()->generate($brand, $length, $expiryYearsAhead);
    }

    /**
     * @return list<Card>
     */
    public static function many(
        int $count,
        Brand|string|null $brand = null,
        ?int $length = null,
        ?int $expiryYearsAhead = null,
    ): array {
        return self::service()->many($count, $brand, $length, $expiryYearsAhead);
    }

    /**
     * @return array<string, Card>
     */
    public static function oneOfEach(): array
    {
        return self::service()->oneOfEach();
    }

    public static function invalid(Brand|string|null $brand = null, ?int $length = null): string
    {
        return self::service()->invalid($brand, $length);
    }

    /**
     * @param list<Brand|string> $allowed
     */
    public static function validate(string $pan, array $allowed = []): ValidationResult
    {
        return self::service()->validate($pan, $allowed);
    }

    /**
     * @param list<Brand|string> $allowed
     */
    public static function isValid(string $pan, array $allowed = []): bool
    {
        return self::service()->isValid($pan, $allowed);
    }

    public static function detectBrand(string $pan): ?Brand
    {
        return self::service()->detectBrand($pan);
    }

    public static function isLuhnValid(string $pan): bool
    {
        return Luhn::isValid($pan);
    }

    public static function luhnCheckDigit(string $payload): string
    {
        return Luhn::checkDigit($payload);
    }

    /**
     * @return array<string, Network>
     */
    public static function networks(): array
    {
        return Networks::all();
    }

    /**
     * A service with reproducible output — the same seed, the same cards.
     *
     * ```php
     * $cards = TestCards::seeded(1337)->many(50);
     * ```
     */
    public static function seeded(int $seed): CardService
    {
        return CardService::seeded($seed);
    }

    /**
     * The shared service backing the static calls. Replace it to make the whole
     * static API deterministic for a test run, and pass null to restore the
     * default.
     */
    public static function swap(?CardService $service): void
    {
        self::$service = $service;
    }

    public static function service(): CardService
    {
        return self::$service ??= new CardService();
    }
}
