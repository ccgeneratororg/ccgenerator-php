<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Symfony\Command;

use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\ValidationResult;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `bin/console test-cards:validate 4111111111111111` — the same structural
 * checks the form runs, with the failure named rather than guessed at.
 */
#[AsCommand(
    name: 'test-cards:validate',
    description: 'Check a card number: brand, length and Luhn checksum',
)]
final class ValidateCardCommand extends Command
{
    public function __construct(
        private readonly CardService $cards = new CardService(),
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('number', InputArgument::REQUIRED, 'The card number — spaces and hyphens are fine')
            ->addOption('json', null, InputOption::VALUE_NONE, 'Output the raw result')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $result = $this->cards->validate((string) $input->getArgument('number'));

        if ($input->getOption('json')) {
            $output->writeln((string) json_encode($result->toArray(), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES));

            return $result->valid ? Command::SUCCESS : Command::FAILURE;
        }

        $io->definitionList(
            ['Network' => $result->brand?->displayName() ?? 'unknown'],
            ['Digits' => (string) $result->length],
            ['Luhn' => $result->luhn ? 'pass' : 'fail'],
            ['Valid' => $result->valid ? 'yes' : 'no'],
        );

        foreach ($result->errors as $error) {
            $io->error(self::explain($error));
        }

        return $result->valid ? Command::SUCCESS : Command::FAILURE;
    }

    private static function explain(string $code): string
    {
        return match ($code) {
            ValidationResult::ERROR_EMPTY => 'Empty input.',
            ValidationResult::ERROR_NON_DIGIT => 'Contains something other than digits, spaces and hyphens.',
            ValidationResult::ERROR_UNKNOWN_NETWORK => 'No known network issues on this IIN. See https://ccgenerator.org/bin-lookup/',
            ValidationResult::ERROR_BAD_LENGTH => 'Wrong digit count for this network. See https://ccgenerator.org/guides/card-number-length-by-network/',
            ValidationResult::ERROR_LUHN_FAILED => 'Fails the Luhn checksum — usually one mistyped digit. See https://ccgenerator.org/guides/luhn-algorithm/',
            default => $code,
        };
    }
}
