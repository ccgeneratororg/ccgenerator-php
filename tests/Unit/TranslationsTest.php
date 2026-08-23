<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * A locale that has drifted from the reference file ships a raw key to a
 * customer, so the keys are pinned rather than trusted.
 */
final class TranslationsTest extends TestCase
{
    private const REQUIRED_KEYS = [
        'not_a_string', 'empty', 'non_digit', 'unknown_network',
        'bad_length', 'luhn_failed', 'brand_not_allowed', 'rule', 'rule_networks',
    ];

    public function testEveryLocaleHasEveryKey(): void
    {
        $locales = glob(\dirname(__DIR__, 2) . '/lang/*', \GLOB_ONLYDIR);
        $this->assertNotEmpty($locales);

        foreach ($locales as $directory) {
            $file = $directory . '/validation.php';
            $this->assertFileExists($file);

            /** @var array<string, string> $messages */
            $messages = require $file;
            $locale = basename($directory);

            $this->assertSame(self::REQUIRED_KEYS, array_keys($messages), $locale);

            foreach ($messages as $key => $message) {
                $this->assertStringContainsString(':attribute', $message, "{$locale}.{$key}");
            }
        }
    }

    public function testPlaceholdersMatchTheReferenceLocale(): void
    {
        $reference = require \dirname(__DIR__, 2) . '/lang/en/validation.php';

        foreach (glob(\dirname(__DIR__, 2) . '/lang/*', \GLOB_ONLYDIR) as $directory) {
            $messages = require $directory . '/validation.php';

            foreach ($messages as $key => $message) {
                $this->assertSame(
                    self::placeholders($reference[$key]),
                    self::placeholders($message),
                    sprintf('%s.%s uses different placeholders from en', basename($directory), $key),
                );
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function placeholders(string $message): array
    {
        preg_match_all('/:[a-z_]+/', $message, $matches);
        sort($matches[0]);

        return $matches[0];
    }
}
