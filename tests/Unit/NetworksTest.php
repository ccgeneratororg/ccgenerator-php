<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Tests\Unit;

use CCGenerator\TestCards\Brand;
use CCGenerator\TestCards\Exception\UnknownNetworkException;
use CCGenerator\TestCards\Networks;
use CCGenerator\TestCards\Prefix;
use PHPUnit\Framework\TestCase;

final class NetworksTest extends TestCase
{
    public function testEveryBrandHasARule(): void
    {
        $this->assertSame(Brand::keys(), array_keys(Networks::all()));

        foreach (Networks::all() as $key => $network) {
            $this->assertSame($key, $network->key());
            $this->assertNotEmpty($network->prefixes, $key);
            $this->assertNotEmpty($network->lengths, $key);
            $this->assertContains($network->cvvLength, [3, 4], $key);
        }
    }

    public function testTheLengthsThatFormsUsuallyGetWrong(): void
    {
        $this->assertSame([15], Networks::get('amex')->lengths);
        $this->assertSame([14], Networks::get('diners')->lengths);
        $this->assertSame([16, 19], Networks::get('maestro')->lengths);
        $this->assertSame([16, 19], Networks::get('unionpay')->lengths);
        $this->assertSame(4, Networks::get('amex')->cvvLength);
    }

    public function testUnknownNetworksThrow(): void
    {
        $this->expectException(UnknownNetworkException::class);

        Networks::get('sofortcard');
    }

    public function testTryGetIsNullSafe(): void
    {
        $this->assertNull(Networks::tryGet('nope'));
        $this->assertNull(Networks::tryGet(null));
        $this->assertSame('Visa', Networks::tryGet('visa')?->name);
    }

    public function testRangePrefixesKeepTheirDigitCount(): void
    {
        // 300–305 must yield "300", never "3", or the number ends up 13 digits
        // and is no longer a Diners Club card.
        $prefix = Prefix::range(300, 305);

        $this->assertSame(3, $prefix->width);
        $this->assertTrue($prefix->matches('3050'));
        $this->assertTrue($prefix->matches('30'));
        $this->assertFalse($prefix->matches('306'));
        $this->assertFalse($prefix->matches(''));
    }

    public function testPrefixesRejectMalformedRules(): void
    {
        $this->expectException(\CCGenerator\TestCards\Exception\InvalidArgumentException::class);

        Prefix::range(5, 55);
    }
}
