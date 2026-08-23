<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

use CCGenerator\TestCards\Exception\UnknownNetworkException;

/**
 * The card networks this package supports.
 *
 * A backed enum rather than loose strings, so a typo is a type error at the
 * boundary instead of an empty result set three layers in. Every public method
 * that takes a network also accepts the plain string, so string-keyed config,
 * CLI input and request payloads do not need converting by hand.
 */
enum Brand: string
{
    case Visa = 'visa';
    case Mastercard = 'mastercard';
    case Amex = 'amex';
    case Discover = 'discover';
    case Jcb = 'jcb';
    case Diners = 'diners';
    case Maestro = 'maestro';
    case UnionPay = 'unionpay';
    case Troy = 'troy';

    /**
     * The name as the network itself writes it, for display.
     */
    public function displayName(): string
    {
        return match ($this) {
            self::Visa => 'Visa',
            self::Mastercard => 'Mastercard',
            self::Amex => 'American Express',
            self::Discover => 'Discover',
            self::Jcb => 'JCB',
            self::Diners => 'Diners Club',
            self::Maestro => 'Maestro',
            self::UnionPay => 'UnionPay',
            self::Troy => 'Troy',
        };
    }

    /**
     * The IIN ranges, lengths, CVV length and display grouping for this network.
     */
    public function network(): Network
    {
        return Networks::get($this);
    }

    /**
     * Accept either an enum case or its string key.
     *
     * Matching is case-insensitive and tolerates the spellings people actually
     * type — "amex" and "american-express" are the same network, and no one
     * should have to remember which one this package chose.
     *
     * @throws UnknownNetworkException
     */
    public static function coerce(self|string $brand): self
    {
        if ($brand instanceof self) {
            return $brand;
        }

        $key = strtolower(str_replace([' ', '_', '-'], '', trim($brand)));

        return match ($key) {
            'visa' => self::Visa,
            'mastercard', 'mc', 'master' => self::Mastercard,
            'amex', 'americanexpress' => self::Amex,
            'discover' => self::Discover,
            'jcb' => self::Jcb,
            'diners', 'dinersclub', 'dinersclubinternational' => self::Diners,
            'maestro' => self::Maestro,
            'unionpay', 'chinaunionpay', 'cup' => self::UnionPay,
            'troy' => self::Troy,
            default => throw UnknownNetworkException::for($brand),
        };
    }

    /**
     * Like {@see coerce()}, but null instead of an exception.
     */
    public static function tryCoerce(self|string|null $brand): ?self
    {
        if (null === $brand) {
            return null;
        }

        try {
            return self::coerce($brand);
        } catch (UnknownNetworkException) {
            return null;
        }
    }

    /**
     * Every supported key: ['visa', 'mastercard', ...].
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_map(static fn (self $brand): string => $brand->value, self::cases());
    }
}
