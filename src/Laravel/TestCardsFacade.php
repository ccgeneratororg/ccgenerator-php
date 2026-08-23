<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Laravel;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\Card;
use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\ValidationResult;
use Illuminate\Support\Facades\Facade;

/**
 * The `TestCards` facade, aliased automatically by package discovery.
 *
 * ```php
 * use TestCards;
 *
 * $card = TestCards::generate('visa');
 * TestCards::validate($request->card_number)->valid;
 * ```
 *
 * Because it resolves out of the container it is mockable in the usual way:
 * `TestCards::shouldReceive('generate')->andReturn($fixture)`.
 *
 * @method static Card             generate(Brand|string|null $brand = null, ?int $length = null, ?int $expiryYearsAhead = null)
 * @method static list<Card>       many(int $count, Brand|string|null $brand = null, ?int $length = null, ?int $expiryYearsAhead = null)
 * @method static array<string, Card> oneOfEach(?int $expiryYearsAhead = null)
 * @method static string           invalid(Brand|string|null $brand = null, ?int $length = null)
 * @method static ValidationResult validate(string $pan, array $allowed = [])
 * @method static bool             isValid(string $pan, array $allowed = [])
 * @method static Brand|null       detectBrand(string $pan)
 * @method static bool             isLuhnValid(string $pan)
 * @method static string           checkDigit(string $payload)
 * @method static array            networks()
 *
 * @see CardService
 */
final class TestCardsFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'test-cards';
    }
}
