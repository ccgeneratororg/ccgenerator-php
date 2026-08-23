<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Unit;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\Card;
use CCGenerator\TestCards\TestCards;
use PHPUnit\Framework\TestCase;

final class CardTest extends TestCase
{
    public function testFormatsPerNetworkGrouping(): void
    {
        $amex = new Card(Brand::Amex, '378282246310005', '1234', '09', '2029');
        $visa = new Card(Brand::Visa, '4111111111111111', '123', '09', '2029');

        $this->assertSame('3782 822463 10005', $amex->formatted());
        $this->assertSame('4111 1111 1111 1111', $visa->formatted());
    }

    public function testFormatsNineteenDigitNumbersWithoutDroppingDigits(): void
    {
        $maestro = new Card(Brand::Maestro, '6759649826438453123', '123', '01', '2030');

        $this->assertSame('6759 6498 2643 8453 123', $maestro->formatted());
        $this->assertSame(
            '6759649826438453123',
            str_replace(' ', '', $maestro->formatted()),
        );
    }

    public function testExpiryRendering(): void
    {
        $card = new Card(Brand::Visa, '4111111111111111', '123', '09', '2029');

        $this->assertSame('09/29', $card->expiry());
        $this->assertSame('09/2029', $card->expiry(shortYear: false));
        $this->assertSame('09-29', $card->expiry('-'));
    }

    public function testArrayAndJsonShape(): void
    {
        $card = new Card(Brand::Mastercard, '5555555555554444', '123', '09', '2029');

        $this->assertSame([
            'network' => 'mastercard',
            'networkName' => 'Mastercard',
            'pan' => '5555555555554444',
            'formatted' => '5555 5555 5555 4444',
            'cvv' => '123',
            'expiryMonth' => '09',
            'expiryYear' => '2029',
        ], $card->toArray());

        $this->assertSame($card->toArray(), json_decode((string) json_encode($card), true));
    }

    public function testCastsToItsPan(): void
    {
        $card = TestCards::generate('visa');

        $this->assertSame($card->pan, (string) $card);
    }

    public function testStaticFacadeCanBeMadeDeterministic(): void
    {
        TestCards::swap(\CCGenerator\TestCards\CardService::seeded(99));
        $first = TestCards::generate('visa')->pan;

        TestCards::swap(\CCGenerator\TestCards\CardService::seeded(99));
        $second = TestCards::generate('visa')->pan;

        TestCards::swap(null);

        $this->assertSame($first, $second);
    }
}
