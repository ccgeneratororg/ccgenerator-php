<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Laravel;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\BrandDetector;
use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\CardValidator;
use CCGenerator\TestCards\Generator;
use CCGenerator\TestCards\Laravel\Console\GenerateCardsCommand;
use CCGenerator\TestCards\Laravel\Console\ValidateCardCommand;
use CCGenerator\TestCards\Laravel\Faker\TestCardProvider;
use CCGenerator\TestCards\Random\CryptoRandom;
use CCGenerator\TestCards\Random\RandomSource;
use CCGenerator\TestCards\Random\SeededRandom;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Factory as ValidationFactory;

/**
 * Laravel wiring: container bindings, the `test_card` validation rule, a Faker
 * provider for factories, and two Artisan commands.
 *
 * Registered automatically by package discovery. Nothing here reaches outside
 * the package — no middleware, no routes, no migrations.
 */
final class TestCardsServiceProvider extends ServiceProvider
{
    /**
     * A sentinel rather than a sentence: it marks a message the package still
     * owns, so an application that customises `validation.test_card` wins.
     */
    private const FALLBACK_MESSAGE = 'test-cards::validation.rule';

    public function register(): void
    {
        $this->mergeConfigFrom(self::configPath(), 'test-cards');

        $this->app->bind(RandomSource::class, function ($app): RandomSource {
            $seed = $app['config']->get('test-cards.seed');

            return null === $seed || '' === $seed
                ? new CryptoRandom()
                : new SeededRandom((int) $seed);
        });

        $this->app->singleton(Generator::class, fn ($app): Generator => new Generator(
            $app->make(RandomSource::class),
            (int) $app['config']->get('test-cards.expiry_years_ahead', 5),
        ));

        $this->app->singleton(BrandDetector::class, static fn (): BrandDetector => new BrandDetector());

        $this->app->singleton(CardValidator::class, fn ($app): CardValidator => new CardValidator(
            $app->make(BrandDetector::class),
        ));

        $this->app->singleton(CardService::class, fn ($app): CardService => new CardService(
            $app->make(Generator::class),
            $app->make(CardValidator::class),
            $app->make(BrandDetector::class),
        ));

        // The accessor behind the TestCards facade.
        $this->app->alias(CardService::class, 'test-cards');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(self::langPath(), 'test-cards');

        $this->registerValidationRule();
        $this->registerFakerProvider();

        if ($this->app->runningInConsole()) {
            $this->commands([GenerateCardsCommand::class, ValidateCardCommand::class]);

            $this->publishes(
                [self::configPath() => $this->app->configPath('test-cards.php')],
                ['test-cards', 'test-cards-config'],
            );

            $this->publishes(
                [self::langPath() => $this->app->langPath('vendor/test-cards')],
                ['test-cards', 'test-cards-lang'],
            );
        }
    }

    /**
     * @return list<string>
     */
    public function provides(): array
    {
        return [
            RandomSource::class,
            Generator::class,
            BrandDetector::class,
            CardValidator::class,
            CardService::class,
            'test-cards',
        ];
    }

    /**
     * Adds `test_card` as a string rule, so it composes with everything else in
     * a rule string:
     *
     *     'card_number' => 'required|test_card:visa,mastercard'
     *
     * With no parameters it falls back to config('test-cards.accepted_networks'),
     * which lets one config entry govern every card field in the application.
     */
    private function registerValidationRule(): void
    {
        $this->callAfterResolving('validator', function (ValidationFactory $factory, $app): void {
            $factory->extend(
                'test_card',
                function (string $attribute, mixed $value, array $parameters) use ($app): bool {
                    if (!\is_string($value) && !$value instanceof \Stringable) {
                        return false;
                    }

                    $allowed = [] !== $parameters
                        ? $parameters
                        : (array) $app['config']->get('test-cards.accepted_networks', []);

                    return $app->make(CardValidator::class)->isValid((string) $value, array_values($allowed));
                },
                self::FALLBACK_MESSAGE,
            );

            // Laravel hands an extension's fallback message straight through
            // without translating it, so the message is resolved here instead —
            // late enough to honour the request's locale, and only when the
            // application has not supplied its own copy.
            $factory->replacer('test_card', static function (
                string $message,
                string $attribute,
                string $rule,
                array $parameters,
                $validator,
            ) use ($app): string {
                if (self::FALLBACK_MESSAGE !== $message) {
                    return $message;
                }

                $names = array_map(
                    static fn (string $key): string => Brand::tryCoerce($key)?->displayName() ?? $key,
                    $parameters,
                );

                return $app['translator']->get(
                    [] === $names ? 'test-cards::validation.rule' : 'test-cards::validation.rule_networks',
                    [
                        'attribute' => $validator->getDisplayableAttribute($attribute),
                        'networks' => implode(', ', $names),
                    ],
                );
            });
        });
    }

    /**
     * Makes `$this->faker->testCardNumber()` available inside model factories.
     *
     * Registered through afterResolving so it costs nothing when Faker is not
     * installed and nothing when it is never resolved — which is every
     * production request.
     */
    private function registerFakerProvider(): void
    {
        if (!class_exists(\Faker\Generator::class)) {
            return;
        }

        $this->callAfterResolving(\Faker\Generator::class, function (\Faker\Generator $faker, $app): void {
            $faker->addProvider(new TestCardProvider($app->make(CardService::class)));
        });
    }

    private static function configPath(): string
    {
        return \dirname(__DIR__, 2) . '/config/test-cards.php';
    }

    private static function langPath(): string
    {
        return \dirname(__DIR__, 2) . '/lang';
    }
}
