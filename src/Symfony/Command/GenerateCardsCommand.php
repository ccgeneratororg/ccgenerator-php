<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Symfony\Command;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\Exception\TestCardsException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Completion\CompletionInput;
use Symfony\Component\Console\Completion\CompletionSuggestions;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `bin/console test-cards:generate` — numbers at the terminal, for when you are
 * poking at a form by hand rather than writing a test.
 */
#[AsCommand(
    name: 'test-cards:generate',
    description: 'Generate synthetic, Luhn-valid test card numbers',
)]
final class GenerateCardsCommand extends Command
{
    public function __construct(
        private readonly CardService $cards = new CardService(),
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('network', InputArgument::OPTIONAL, 'Network key; omit for a random mix')
            ->addOption('count', 'c', InputOption::VALUE_REQUIRED, 'How many cards to generate', '1')
            ->addOption('length', 'l', InputOption::VALUE_REQUIRED, 'Force a PAN length the network actually issues')
            ->addOption('seed', 's', InputOption::VALUE_REQUIRED, 'Reproducible output — the same seed gives the same cards')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'table, json, csv or pan', 'table')
            ->setHelp(<<<'HELP'
                Every number is synthetic: Luhn-valid, inside a published IIN range, and
                attached to no account anywhere. A real gateway declines it at the first hop.

                  <info>%command.full_name% visa</info>
                  <info>%command.full_name% maestro --length=19 --count=10 --format=csv</info>
                  <info>%command.full_name% --seed=1337 --count=5</info>

                Gateway sandbox numbers (Stripe, PayPal, Adyen) are assigned, not derived,
                so this command cannot produce them: https://ccgenerator.org/test-card-numbers/
                HELP)
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $seed = $input->getOption('seed');
        $cards = null === $seed ? $this->cards : CardService::seeded((int) $seed);

        $length = null === $input->getOption('length') ? null : (int) $input->getOption('length');

        try {
            $generated = $cards->many(
                max(1, (int) $input->getOption('count')),
                $input->getArgument('network'),
                $length,
            );
        } catch (TestCardsException $e) {
            $io->error($e->getMessage());

            return Command::INVALID;
        }

        $rows = array_map(static fn ($card): array => $card->toArray(), $generated);

        switch ((string) $input->getOption('format')) {
            case 'json':
                $output->writeln((string) json_encode($rows, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES));
                break;

            case 'csv':
                $output->writeln('network,pan,cvv,expiry_month,expiry_year');
                foreach ($rows as $row) {
                    $output->writeln(implode(',', [
                        $row['network'], $row['pan'], $row['cvv'], $row['expiryMonth'], $row['expiryYear'],
                    ]));
                }
                break;

            case 'pan':
                foreach ($rows as $row) {
                    $output->writeln($row['pan']);
                }
                break;

            default:
                $io->table(
                    ['Network', 'Number', 'CVV', 'Expires'],
                    array_map(static fn (array $row): array => [
                        $row['networkName'],
                        $row['formatted'],
                        $row['cvv'],
                        $row['expiryMonth'] . '/' . substr($row['expiryYear'], -2),
                    ], $rows),
                );
                $io->comment('Synthetic numbers: no account, no balance, declined by any real gateway.');
        }

        return Command::SUCCESS;
    }

    public function complete(CompletionInput $input, CompletionSuggestions $suggestions): void
    {
        if ($input->mustSuggestArgumentValuesFor('network')) {
            $suggestions->suggestValues(Brand::keys());
        }

        if ($input->mustSuggestOptionValuesFor('format')) {
            $suggestions->suggestValues(['table', 'json', 'csv', 'pan']);
        }
    }
}
