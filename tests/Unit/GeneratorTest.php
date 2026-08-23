<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Unit;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\CardValidator;
use CCGenerator\TestCards\Exception\InvalidArgumentException;
use CCGenerator\TestCards\Exception\UnknownNetworkException;
use CCGenerator\TestCards\Generator;
use CCGenerator\TestCards\Luhn;
use CCGenerator\TestCards\Networks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GeneratorTest extends TestCase
{
    /**
     * @return list<array{Brand}>
     */
    public static function brands(): array
    {
        return array_map(static fn (Brand $brand): array => [$brand], Brand::cases());
    }

    #[DataProvider('brands')]
    public function testEveryNetworkGeneratesCardsThatValidate(Brand $brand): void
    {
        $generator = new Generator();
        $validator = new CardValidator();

        for ($i = 0; $i < 200; ++$i) {
            $card = $generator->generate($brand);
            $result = $validator->validate($card->pan);

            $this->assertTrue(
                $result->valid,
                sprintf('%s: %s -> %s', $brand->value, $card->pan, implode(', ', $result->errors)),
            );
            $this->assertSame($brand, $result->brand);
            $this->assertSame($brand, $card->brand);
        }
    }

    #[DataProvider('brands')]
    public function testCvvAndLengthMatchTheNetworkRules(Brand $brand): void
    {
        $network = Networks::get($brand);
        $card = (new Generator())->generate($brand);

        $this->assertContains(\strlen($card->pan), $network->lengths);
        $this->assertSame($network->cvvLength, \strlen($card->cvv));
        $this->assertMatchesRegularExpression('/^(0[1-9]|1[0-2])$/', $card->expiryMonth);
        $this->assertGreaterThan((int) date('Y'), (int) $card->expiryYear);
    }

    public function testHonoursAnExplicitLength(): void
    {
        $this->assertSame(19, \strlen((new Generator())->generate('maestro', length: 19)->pan));
        $this->assertSame(16, \strlen((new Generator())->generate('unionpay', length: 16)->pan));
    }

    public function testRejectsALengthTheNetworkDoesNotIssue(): void
    {
        // Loud on purpose: generate('amex', length: 16) is a mistake, and a
        // silently-corrected one produces a fixture that proves nothing.
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('American Express does not issue 16-digit numbers');

        (new Generator())->generate('amex', length: 16);
    }

    public function testRejectsAnUnknownNetwork(): void
    {
        $this->expectException(UnknownNetworkException::class);

        (new Generator())->generate('mastercarrd');
    }

    public function testAcceptsTheSpellingsPeopleActuallyType(): void
    {
        $generator = new Generator();

        $this->assertSame(Brand::Amex, $generator->generate('american-express')->brand);
        $this->assertSame(Brand::Amex, $generator->generate('AMEX')->brand);
        $this->assertSame(Brand::Diners, $generator->generate('diners_club')->brand);
    }

    public function testManyReturnsTheRequestedCount(): void
    {
        $cards = (new Generator())->many(25, 'visa');

        $this->assertCount(25, $cards);

        foreach ($cards as $card) {
            $this->assertSame(Brand::Visa, $card->brand);
        }
    }

    public function testManyRejectsANonPositiveCount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Generator())->many(0);
    }

    public function testOneOfEachCoversEveryNetwork(): void
    {
        $cards = (new Generator())->oneOfEach();

        $this->assertSame(Brand::keys(), array_keys($cards));
        $this->assertContains(14, array_map(static fn ($c): int => \strlen($c->pan), $cards));
        $this->assertContains(15, array_map(static fn ($c): int => \strlen($c->pan), $cards));
    }

    public function testInvalidProducesANumberThatFailsOnlyTheChecksum(): void
    {
        $validator = new CardValidator();

        for ($i = 0; $i < 50; ++$i) {
            $pan = (new Generator())->invalid('visa');
            $result = $validator->validate($pan);

            $this->assertFalse(Luhn::isValid($pan));
            $this->assertSame(Brand::Visa, $result->brand);
            $this->assertSame(16, $result->length);
            $this->assertSame(['luhn_failed'], $result->errors);
        }
    }

    public function testSeededGenerationIsReproducible(): void
    {
        $first = Generator::seeded(1337)->many(20);
        $second = Generator::seeded(1337)->many(20);

        $this->assertSame(
            array_map(static fn ($c): string => $c->pan, $first),
            array_map(static fn ($c): string => $c->pan, $second),
        );
    }

    public function testDifferentSeedsDiverge(): void
    {
        $this->assertNotSame(
            Generator::seeded(1)->generate('visa')->pan,
            Generator::seeded(2)->generate('visa')->pan,
        );
    }
}
