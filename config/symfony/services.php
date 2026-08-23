<?php

declare(strict_types=1);

use CCGenerator\TestCards\BrandDetector;
use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\CardValidator;
use CCGenerator\TestCards\Generator;
use CCGenerator\TestCards\Random\CryptoRandom;
use CCGenerator\TestCards\Random\RandomSource;
use CCGenerator\TestCards\Symfony\Command\GenerateCardsCommand;
use CCGenerator\TestCards\Symfony\Command\ValidateCardCommand;
use CCGenerator\TestCards\Symfony\Validator\TestCardNumberValidator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/*
 * Services are registered by their FQCN, so autowiring picks them up in the
 * application without an alias. Arguments are wired explicitly rather than
 * autowired: a bundle that autowires its own internals inherits the
 * application's configuration mistakes.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(RandomSource::class, CryptoRandom::class);

    $services->set(Generator::class)
        ->args([
            service(RandomSource::class),
            param('ccgenerator_test_cards.expiry_years_ahead'),
        ]);

    $services->set(BrandDetector::class);

    $services->set(CardValidator::class)
        ->args([service(BrandDetector::class)]);

    $services->set(CardService::class)
        ->args([
            service(Generator::class),
            service(CardValidator::class),
            service(BrandDetector::class),
        ]);

    $services->set(TestCardNumberValidator::class)
        ->args([service(CardValidator::class)])
        ->tag('validator.constraint_validator');

    $services->set(GenerateCardsCommand::class)
        ->args([service(CardService::class)])
        ->tag('console.command');

    $services->set(ValidateCardCommand::class)
        ->args([service(CardService::class)])
        ->tag('console.command');
};
