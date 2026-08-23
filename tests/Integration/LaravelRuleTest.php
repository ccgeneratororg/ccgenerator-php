<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Integration;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\Laravel\Rules\TestCardNumber;
use CCGenerator\TestCards\TestCards;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\PotentiallyTranslatedString;
use Illuminate\Translation\Translator;
use PHPUnit\Framework\TestCase;

/**
 * The rule object, driven the way Laravel's Validator drives it, with the real
 * translator loading the package's real language file. If a message key ever
 * stops resolving, these fail rather than shipping "test-cards::validation.x"
 * to a customer.
 */
final class LaravelRuleTest extends TestCase
{
    private Translator $translator;

    protected function setUp(): void
    {
        $loader = new FileLoader(new Filesystem(), []);
        $loader->addNamespace('test-cards', \dirname(__DIR__, 2) . '/lang');

        $this->translator = new Translator($loader, 'en');
    }

    /**
     * @return list<string> The rendered failure messages
     */
    private function failures(TestCardNumber $rule, mixed $value, string $attribute = 'card_number'): array
    {
        $messages = [];

        $rule->validate($attribute, $value, function (string $message) use (&$messages): PotentiallyTranslatedString {
            $string = new PotentiallyTranslatedString($message, $this->translator);
            $messages[] = $string;

            return $string;
        });

        return array_map(strval(...), $messages);
    }

    public function testPassesAGeneratedNumber(): void
    {
        $this->assertSame([], $this->failures(new TestCardNumber(), TestCards::generate('visa')->pan));
    }

    public function testEveryNetworkPasses(): void
    {
        foreach (Brand::cases() as $brand) {
            $this->assertSame(
                [],
                $this->failures(new TestCardNumber(), TestCards::generate($brand)->pan),
                $brand->value,
            );
        }
    }

    public function testAMistypedDigitGetsItsOwnMessage(): void
    {
        $messages = $this->failures(new TestCardNumber(), '4111111111111112');

        $this->assertCount(1, $messages);
        $this->assertStringContainsString('mistyped digit', $messages[0]);
        $this->assertStringContainsString('card number', $messages[0]);
    }

    public function testTheMessageNamesTheAttribute(): void
    {
        $messages = $this->failures(new TestCardNumber(), 'not-a-number', 'payment.card');

        $this->assertCount(1, $messages);
        $this->assertStringContainsString('payment.card', $messages[0]);
        $this->assertStringContainsString('digits only', $messages[0]);
    }

    public function testAWrongLengthNamesTheNetworkAndTheLength(): void
    {
        $messages = $this->failures(new TestCardNumber(), '3782822463100516');

        $this->assertCount(1, $messages);
        $this->assertStringContainsString('American Express', $messages[0]);
        $this->assertStringContainsString('15', $messages[0]);
    }

    public function testRestrictingNetworksListsTheAcceptedOnes(): void
    {
        $rule = TestCardNumber::only('visa', Brand::Mastercard);

        $this->assertSame([], $this->failures($rule, TestCards::generate('mastercard')->pan));

        $messages = $this->failures($rule, TestCards::generate('amex')->pan);

        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Visa, Mastercard', $messages[0]);
    }

    public function testNonStringInputFails(): void
    {
        $this->assertCount(1, $this->failures(new TestCardNumber(), ['4111111111111111']));
        $this->assertCount(1, $this->failures(new TestCardNumber(), null));
    }

    public function testALooseRuleToleratesABrokenChecksum(): void
    {
        $rule = new TestCardNumber(requireLuhn: false);

        $this->assertSame([], $this->failures($rule, '4111111111111112'));
    }
}
