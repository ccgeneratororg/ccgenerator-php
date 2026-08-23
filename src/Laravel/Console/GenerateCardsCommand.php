<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Laravel\Console;

use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\Exception\TestCardsException;
use Illuminate\Console\Command;

/**
 * `php artisan test-cards:generate` — numbers at the terminal, for when you are
 * poking at a form by hand rather than writing a test.
 */
final class GenerateCardsCommand extends Command
{
    /** @var string */
    protected $signature = 'test-cards:generate
        {network? : visa, mastercard, amex, discover, jcb, diners, maestro, unionpay, troy — omit for a random mix}
        {--c|count=1 : How many cards to generate}
        {--l|length= : Force a PAN length the network actually issues}
        {--s|seed= : Reproducible output — the same seed gives the same cards}
        {--f|format=table : table, json, csv or pan}';

    /** @var string */
    protected $description = 'Generate synthetic, Luhn-valid test card numbers';

    public function handle(CardService $cards): int
    {
        $seed = $this->option('seed');

        if (null !== $seed) {
            $cards = CardService::seeded((int) $seed);
        }

        $count = max(1, (int) $this->option('count'));
        $length = null === $this->option('length') ? null : (int) $this->option('length');

        try {
            $generated = $cards->many($count, $this->argument('network'), $length);
        } catch (TestCardsException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $rows = array_map(static fn ($card): array => $card->toArray(), $generated);

        match ((string) $this->option('format')) {
            'json' => $this->line((string) json_encode($rows, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES)),
            'csv' => $this->csv($rows),
            'pan' => $this->pans($rows),
            default => $this->table(
                ['Network', 'Number', 'CVV', 'Expires'],
                array_map(static fn (array $row): array => [
                    $row['networkName'],
                    $row['formatted'],
                    $row['cvv'],
                    $row['expiryMonth'] . '/' . substr($row['expiryYear'], -2),
                ], $rows),
            ),
        };

        if ('table' === $this->option('format')) {
            $this->newLine();
            $this->components->warn('Synthetic numbers. No account, no balance, declined by any real gateway.');
            $this->components->info('Gateway sandbox numbers: https://ccgenerator.org/test-card-numbers/');
        }

        return self::SUCCESS;
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function pans(array $rows): void
    {
        foreach ($rows as $row) {
            $this->line($row['pan']);
        }
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function csv(array $rows): void
    {
        $this->line('network,pan,cvv,expiry_month,expiry_year');

        foreach ($rows as $row) {
            $this->line(implode(',', [
                $row['network'],
                $row['pan'],
                $row['cvv'],
                $row['expiryMonth'],
                $row['expiryYear'],
            ]));
        }
    }
}
