<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Unit;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\CardValidator;
use CCGenerator\TestCards\ValidationResult;
use PHPUnit\Framework\TestCase;

final class CardValidatorTest extends TestCase
{
    private CardValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new CardValidator();
    }

    public function testAcceptsAWellFormedNumber(): void
    {
        $result = $this->validator->validate('4111 1111 1111 1111');

        $this->assertTrue($result->valid);
        $this->assertSame(Brand::Visa, $result->brand);
        $this->assertSame('visa', $result->network());
        $this->assertSame('4111111111111111', $result->pan);
        $this->assertSame(16, $result->length);
        $this->assertTrue($result->luhn);
        $this->assertSame([], $result->errors);
    }

    public function testReportsEmptyInput(): void
    {
        $result = $this->validator->validate('');

        $this->assertFalse($result->valid);
        $this->assertSame([ValidationResult::ERROR_EMPTY], $result->errors);
    }

    public function testReportsNonDigits(): void
    {
        $result = $this->validator->validate('4111x111111111111');

        $this->assertSame([ValidationResult::ERROR_NON_DIGIT], $result->errors);
    }

    public function testReportsABrokenChecksum(): void
    {
        $result = $this->validator->validate('4111111111111112');

        $this->assertFalse($result->luhn);
        $this->assertTrue($result->hasError(ValidationResult::ERROR_LUHN_FAILED));
        $this->assertSame(Brand::Visa, $result->brand);
    }

    public function testReportsAWrongLengthForTheNetwork(): void
    {
        // A 16-digit Amex number: right prefix, wrong digit count.
        $result = $this->validator->validate('3782822463100516');

        $this->assertSame(Brand::Amex, $result->brand);
        $this->assertTrue($result->hasError(ValidationResult::ERROR_BAD_LENGTH));
    }

    public function testAnUnknownIinIsReportedNotRejectedOutright(): void
    {
        // Passes Luhn, matches no allocation in the table. New ranges get
        // issued; this table will be stale before ISO/IEC 7812 is.
        $result = $this->validator->validate('1234567812345670');

        $this->assertNull($result->brand);
        $this->assertTrue($result->luhn);
        $this->assertSame([ValidationResult::ERROR_UNKNOWN_NETWORK], $result->errors);
    }

    public function testRestrictsToAcceptedNetworks(): void
    {
        $visa = '4111111111111111';

        $this->assertTrue($this->validator->isValid($visa, ['visa', 'mastercard']));
        $this->assertFalse($this->validator->isValid($visa, ['amex']));
        $this->assertTrue(
            $this->validator->validate($visa, [Brand::Amex])
                ->hasError(ValidationResult::ERROR_BRAND_NOT_ALLOWED),
        );
    }

    public function testSerialisesToJson(): void
    {
        $json = json_decode((string) json_encode($this->validator->validate('4111111111111111')), true);

        $this->assertSame('visa', $json['network']);
        $this->assertTrue($json['valid']);
        $this->assertSame([], $json['errors']);
    }
}
