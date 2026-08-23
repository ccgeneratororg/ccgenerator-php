<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Integration;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\CardValidator;
use CCGenerator\TestCards\Generator;
use CCGenerator\TestCards\Laravel\TestCardsFacade;
use CCGenerator\TestCards\Laravel\TestCardsServiceProvider;
use CCGenerator\TestCards\Random\CryptoRandom;
use CCGenerator\TestCards\Random\RandomSource;
use CCGenerator\TestCards\Random\SeededRandom;
use Illuminate\Support\Facades\Validator;
use Orchestra\Testbench\TestCase;

/**
 * The Laravel bridge inside a real (minimal) Laravel application: container
 * bindings, the facade, the string rule, the Faker hook and both commands.
 */
final class LaravelPackageTest extends TestCase
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [TestCardsServiceProvider::class];
    }

    /**
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['TestCards' => TestCardsFacade::class];
    }

    public function testBindsItsServices(): void
    {
        $this->assertInstanceOf(CardService::class, $this->app->make(CardService::class));
        $this->assertInstanceOf(Generator::class, $this->app->make(Generator::class));
        $this->assertInstanceOf(CardValidator::class, $this->app->make(CardValidator::class));
        $this->assertInstanceOf(CryptoRandom::class, $this->app->make(RandomSource::class));

        // Singletons, so a seeded run stays on one sequence.
        $this->assertSame($this->app->make(CardService::class), $this->app->make(CardService::class));
    }

    public function testTheFacadeGenerates(): void
    {
        $card = TestCardsFacade::generate('visa');

        $this->assertSame(Brand::Visa, $card->brand);
        $this->assertTrue(TestCardsFacade::validate($card->pan)->valid);
    }

    public function testTheStringRuleAcceptsAGeneratedNumber(): void
    {
        foreach (Brand::cases() as $brand) {
            $validator = Validator::make(
                ['card_number' => TestCardsFacade::generate($brand)->pan],
                ['card_number' => 'required|test_card'],
            );

            $this->assertTrue($validator->passes(), $brand->value . ': ' . $validator->errors()->first());
        }
    }

    public function testTheStringRuleRejectsAMistypedNumber(): void
    {
        $validator = Validator::make(
            ['card_number' => '4111111111111112'],
            ['card_number' => 'required|test_card'],
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'The card number field must be a valid card number.',
            $validator->errors()->first('card_number'),
        );
    }

    public function testTheStringRuleTakesNetworkParameters(): void
    {
        $visa = TestCardsFacade::generate('visa')->pan;

        $this->assertTrue(Validator::make(['n' => $visa], ['n' => 'test_card:visa,mastercard'])->passes());

        $validator = Validator::make(['n' => $visa], ['n' => 'test_card:amex']);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'The n field must be a valid American Express card number.',
            $validator->errors()->first('n'),
        );
    }

    public function testAcceptedNetworksConfigNarrowsTheBareRule(): void
    {
        config()->set('test-cards.accepted_networks', ['amex']);

        $this->assertTrue(Validator::make(['n' => TestCardsFacade::generate('visa')->pan], ['n' => 'test_card'])->fails());
        $this->assertTrue(Validator::make(['n' => TestCardsFacade::generate('amex')->pan], ['n' => 'test_card'])->passes());
    }

    public function testFakerGetsTheProviderForModelFactories(): void
    {
        $faker = $this->app->make(\Faker\Generator::class);

        $this->assertTrue(TestCardsFacade::validate($faker->testCardNumber('visa'))->valid);
        $this->assertSame(4, \strlen($faker->testCardCvv('amex')));

        // Modern factories call fake(), which resolves a locale-specific
        // instance under a different container key. The provider has to reach
        // that one too, or the documented example fails for everyone.
        $this->assertTrue(TestCardsFacade::validate(fake()->testCardNumber('mastercard'))->valid);
        $this->assertSame(19, \strlen(fake('en_GB')->testCardNumber('unionpay', 19)));
    }

    public function testTheSeedConfigMakesTheApplicationDeterministic(): void
    {
        config()->set('test-cards.seed', 2026);
        $this->refreshApplication();
        config()->set('test-cards.seed', 2026);

        $this->assertInstanceOf(SeededRandom::class, $this->app->make(RandomSource::class));
        $this->assertSame(
            CardService::seeded(2026)->generate('visa')->pan,
            $this->app->make(CardService::class)->generate('visa')->pan,
        );
    }

    public function testGenerateCommand(): void
    {
        $this->artisan('test-cards:generate', ['network' => 'amex', '--count' => 3, '--format' => 'pan'])
            ->assertSuccessful();

        $this->artisan('test-cards:generate', ['network' => 'nope'])
            ->assertFailed();

        $this->artisan('test-cards:generate', ['network' => 'amex', '--length' => 16])
            ->assertFailed();
    }

    public function testValidateCommandExitsNonZeroOnABadNumber(): void
    {
        $this->artisan('test-cards:validate', ['number' => TestCardsFacade::generate('visa')->pan])
            ->assertSuccessful();

        $this->artisan('test-cards:validate', ['number' => '4111111111111112'])
            ->assertFailed();
    }
}
