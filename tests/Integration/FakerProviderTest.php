<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Integration;

use CCGenerator\TestCards\Card;
use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\Laravel\Faker\TestCardProvider;
use CCGenerator\TestCards\TestCards;
use Faker\Factory;
use Faker\Generator;
use PHPUnit\Framework\TestCase;

/**
 * The Faker provider as a model factory would use it. Laravel registers it
 * automatically; this proves the formatters resolve and return what the
 * factories expect.
 */
final class FakerProviderTest extends TestCase
{
    private Generator $faker;

    protected function setUp(): void
    {
        $this->faker = Factory::create();
        $this->faker->addProvider(new TestCardProvider());
    }

    public function testGeneratesValidNumbers(): void
    {
        for ($i = 0; $i < 50; ++$i) {
            $this->assertTrue(TestCards::validate($this->faker->testCardNumber())->valid);
        }
    }

    public function testHonoursTheRequestedNetwork(): void
    {
        $this->assertSame('visa', TestCards::detectBrand($this->faker->testCardNumber('visa'))?->value);
        $this->assertSame(19, \strlen($this->faker->testCardNumber('maestro', 19)));
    }

    public function testFormattedNumbersRoundTrip(): void
    {
        $formatted = $this->faker->testCardNumberFormatted('amex');

        $this->assertStringContainsString(' ', $formatted);
        $this->assertTrue(TestCards::validate($formatted)->valid);
    }

    public function testInvalidNumbersFailTheChecksum(): void
    {
        $this->assertFalse(TestCards::isLuhnValid($this->faker->invalidCardNumber('visa')));
    }

    public function testCvvLengthFollowsTheNetwork(): void
    {
        $this->assertSame(4, \strlen($this->faker->testCardCvv('amex')));
        $this->assertSame(3, \strlen($this->faker->testCardCvv('visa')));
    }

    public function testExpiryFormatting(): void
    {
        $this->assertMatchesRegularExpression('#^(0[1-9]|1[0-2])/\d{2}$#', $this->faker->testCardExpiry());
        $this->assertMatchesRegularExpression('#^(0[1-9]|1[0-2])/\d{4}$#', $this->faker->testCardExpiry(false));
    }

    public function testWholeCardFormatter(): void
    {
        $card = $this->faker->testCard('jcb');

        $this->assertInstanceOf(Card::class, $card);
        $this->assertSame('jcb', $card->brand->value);
    }

    public function testASeededServiceMakesFactoriesReproducible(): void
    {
        $a = new Generator();
        $a->addProvider(new TestCardProvider(CardService::seeded(7)));

        $b = new Generator();
        $b->addProvider(new TestCardProvider(CardService::seeded(7)));

        $this->assertSame($a->testCardNumber('visa'), $b->testCardNumber('visa'));
    }
}
