<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Integration;

use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\Generator;
use CCGenerator\TestCards\Random\CryptoRandom;
use CCGenerator\TestCards\Random\RandomSource;
use CCGenerator\TestCards\Random\SeededRandom;
use CCGenerator\TestCards\Symfony\CCGeneratorTestCardsBundle;
use CCGenerator\TestCards\Symfony\Command\GenerateCardsCommand;
use CCGenerator\TestCards\Symfony\Validator\TestCardNumberValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The bundle's wiring, exercised through the real container rather than
 * asserted about in a README.
 */
final class SymfonyBundleTest extends TestCase
{
    /**
     * A container with the extension loaded but not yet compiled — the only
     * place tags are still visible, since compilation removes services that
     * nothing in this bare container references.
     *
     * @param array<string, mixed> $config
     */
    private static function load(array $config = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());

        $extension = (new CCGeneratorTestCardsBundle())->getContainerExtension();
        self::assertNotNull($extension);

        // Loading the extension directly runs the same code the kernel runs,
        // including the Configuration tree, without booting one.
        $extension->load([$config], $container);

        return $container;
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function build(array $config = []): ContainerBuilder
    {
        $container = self::load($config);

        // The services are private, as a bundle's services should be. Making a
        // few public for the duration of the test is cheaper than booting a
        // kernel to reach them.
        $container->addCompilerPass(new class() implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                foreach ([CardService::class, Generator::class, RandomSource::class, TestCardNumberValidator::class] as $id) {
                    if ($container->hasDefinition($id)) {
                        $container->getDefinition($id)->setPublic(true);
                    }
                }
            }
        });

        $container->compile();

        return $container;
    }

    public function testTheContainerBuildsAndProducesUsableCards(): void
    {
        $container = self::build();

        $cards = $container->get(CardService::class);
        self::assertInstanceOf(CardService::class, $cards);

        $card = $cards->generate('visa');

        $this->assertTrue($cards->validate($card->pan)->valid);
        $this->assertInstanceOf(CryptoRandom::class, $container->get(RandomSource::class));
    }

    public function testSeedConfigurationSwapsInTheDeterministicSource(): void
    {
        $container = self::build(['seed' => 4242]);

        $this->assertInstanceOf(SeededRandom::class, $container->get(RandomSource::class));

        $cards = $container->get(CardService::class);
        self::assertInstanceOf(CardService::class, $cards);

        $this->assertSame(
            CardService::seeded(4242)->generate('visa')->pan,
            $cards->generate('visa')->pan,
        );
    }

    public function testExpiryWindowIsConfigurable(): void
    {
        $container = self::build(['expiry_years_ahead' => 1]);
        $cards = $container->get(CardService::class);
        self::assertInstanceOf(CardService::class, $cards);

        for ($i = 0; $i < 25; ++$i) {
            $this->assertSame((int) date('Y') + 1, (int) $cards->generate()->expiryYear);
        }
    }

    public function testConstraintValidatorAndCommandsAreTagged(): void
    {
        $container = self::load();

        $this->assertArrayHasKey(
            TestCardNumberValidator::class,
            $container->findTaggedServiceIds('validator.constraint_validator'),
        );

        $this->assertArrayHasKey(
            GenerateCardsCommand::class,
            $container->findTaggedServiceIds('console.command'),
        );
    }
}
