<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Symfony;

use CCGenerator\TestCards\Random\RandomSource;
use CCGenerator\TestCards\Random\SeededRandom;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Registers the generator, the validator and the `TestCardNumber` constraint.
 *
 * Enable it in `config/bundles.php` for the environments that need it — which
 * for a test-data package is dev and test, not prod:
 *
 * ```php
 * return [
 *     // ...
 *     CCGenerator\TestCards\Symfony\CCGeneratorTestCardsBundle::class => ['dev' => true, 'test' => true],
 * ];
 * ```
 *
 * Configure it in `config/packages/ccgenerator_test_cards.yaml`:
 *
 * ```yaml
 * ccgenerator_test_cards:
 *     seed: 1337              # deterministic output; omit for a fresh draw each run
 *     expiry_years_ahead: 5
 * ```
 */
final class CCGeneratorTestCardsBundle extends AbstractBundle
{
    protected string $extensionAlias = 'ccgenerator_test_cards';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->integerNode('seed')
                    ->defaultNull()
                    ->info('Fixes the random source so generated cards repeat exactly. Leave null outside the test environment.')
                ->end()
                ->integerNode('expiry_years_ahead')
                    ->defaultValue(5)
                    ->min(1)
                    ->info('Generated expiry dates land between one and this many years from today.')
                ->end()
            ->end()
        ;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->setParameter(
            'ccgenerator_test_cards.expiry_years_ahead',
            $config['expiry_years_ahead'] ?? 5,
        );

        $container->import(\dirname(__DIR__, 2) . '/config/symfony/services.php');

        if (null !== ($config['seed'] ?? null)) {
            // Replaces the CSPRNG source registered in services.php.
            $builder->register(RandomSource::class, SeededRandom::class)
                ->setArguments([(int) $config['seed']]);
        }
    }
}
