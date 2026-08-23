<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Integration;

use CCGenerator\TestCards\Symfony\Validator\TestCardNumber;
use CCGenerator\TestCards\TestCards;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class SymfonyConstraintTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testAcceptsAGeneratedNumber(): void
    {
        $this->assertCount(0, $this->validator->validate(TestCards::generate('visa')->pan, new TestCardNumber()));
    }

    public function testRejectsABrokenCheckDigit(): void
    {
        $violations = $this->validator->validate('4111111111111112', new TestCardNumber());

        $this->assertCount(1, $violations);
        $this->assertSame(TestCardNumber::LUHN_FAILED_ERROR, $violations->get(0)->getCode());
    }

    public function testNamesTheLengthProblemRatherThanSayingInvalid(): void
    {
        $violations = $this->validator->validate('3782822463100516', new TestCardNumber());

        $this->assertCount(1, $violations);
        $this->assertSame(TestCardNumber::BAD_LENGTH_ERROR, $violations->get(0)->getCode());
        $this->assertSame(
            'American Express card numbers are 15 digits, not 16.',
            $violations->get(0)->getMessage(),
        );
    }

    public function testRestrictsToTheAllowedNetworks(): void
    {
        $constraint = new TestCardNumber(networks: ['visa', 'mastercard']);

        $this->assertCount(0, $this->validator->validate(TestCards::generate('visa')->pan, $constraint));

        $violations = $this->validator->validate(TestCards::generate('amex')->pan, $constraint);

        $this->assertCount(1, $violations);
        $this->assertSame(TestCardNumber::NETWORK_NOT_ALLOWED_ERROR, $violations->get(0)->getCode());
        $this->assertStringContainsString('visa, mastercard', $violations->get(0)->getMessage());
    }

    public function testEmptinessIsNotBlanksJob(): void
    {
        // Composing with NotBlank is what lets an optional card field stay
        // optional, so this constraint stays quiet on empty input.
        $this->assertCount(0, $this->validator->validate('', new TestCardNumber()));
        $this->assertCount(0, $this->validator->validate(null, new TestCardNumber()));
    }

    public function testToleratesABrokenChecksumWhenAsked(): void
    {
        $this->assertCount(
            0,
            $this->validator->validate('4111111111111112', new TestCardNumber(requireLuhn: false)),
        );
    }

    public function testWorksAsAPropertyAttribute(): void
    {
        $input = new class() {
            #[TestCardNumber(networks: ['amex'])]
            public string $cardNumber = '4111111111111111';
        };

        $violations = $this->validator->validate($input);

        $this->assertCount(1, $violations);
        $this->assertSame('cardNumber', $violations->get(0)->getPropertyPath());
    }
}
