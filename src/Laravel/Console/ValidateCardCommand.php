<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Laravel\Console;

use CCGenerator\TestCards\CardService;
use CCGenerator\TestCards\ValidationResult;
use Illuminate\Console\Command;

/**
 * `php artisan test-cards:validate 4111111111111111` — the same structural
 * checks the form runs, with the failure named rather than guessed at.
 */
final class ValidateCardCommand extends Command
{
    /** @var string */
    protected $signature = 'test-cards:validate
        {number : The card number to check — spaces and hyphens are fine}
        {--json : Output the raw result}';

    /** @var string */
    protected $description = 'Check a card number\'s structure: brand, length and Luhn checksum';

    public function handle(CardService $cards): int
    {
        $result = $cards->validate((string) $this->argument('number'));

        if ($this->option('json')) {
            $this->line((string) json_encode($result->toArray(), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES));

            return $result->valid ? self::SUCCESS : self::FAILURE;
        }

        $this->table(['Check', 'Result'], [
            ['Network', $result->brand?->displayName() ?? 'unknown'],
            ['Digits', (string) $result->length],
            ['Luhn', $result->luhn ? 'pass' : 'fail'],
            ['Valid', $result->valid ? 'yes' : 'no'],
        ]);

        foreach ($result->errors as $error) {
            $this->components->error(self::explain($error));
        }

        return $result->valid ? self::SUCCESS : self::FAILURE;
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
