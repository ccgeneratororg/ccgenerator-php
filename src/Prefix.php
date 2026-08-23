<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

use CCGenerator\TestCards\Exception\InvalidArgumentException;
use CCGenerator\TestCards\Random\RandomSource;

/**
 * One IIN allocation rule: either a literal prefix ("6011") or an inclusive
 * numeric range whose bounds have the same digit count (2221–2720).
 *
 * The digit count matters and is why a range is not just two ints: 300–305 must
 * yield "300", never "3", or the generated number is 13 digits and no longer a
 * Diners Club card.
 */
final class Prefix
{
    private function __construct(
        public readonly ?string $literal,
        public readonly ?int $from,
        public readonly ?int $to,
        public readonly int $width,
    ) {
    }

    public static function literal(string $digits): self
    {
        if (1 !== preg_match('/^\d+$/', $digits)) {
            throw new InvalidArgumentException(sprintf('Prefix "%s" must be digits only.', $digits));
        }

        return new self($digits, null, null, \strlen($digits));
    }

    public static function range(int $from, int $to): self
    {
        $width = \strlen((string) $to);

        if ($from > $to) {
            throw new InvalidArgumentException(sprintf('Prefix range %d–%d is inverted.', $from, $to));
        }

        if (\strlen((string) $from) !== $width) {
            throw new InvalidArgumentException(sprintf(
                'Prefix range %d–%d mixes digit counts; both bounds must have the same width.',
                $from,
                $to,
            ));
        }

        return new self(null, $from, $to, $width);
    }

    public function isLiteral(): bool
    {
        return null !== $this->literal;
    }

    /**
     * Whether a PAN — full or partial — starts inside this rule.
     *
     * Partial input matches on purpose: "42" is enough to identify Visa, and
     * "22" is enough to keep Mastercard in play without committing to it. That
     * is exactly what a brand indicator needs while someone is still typing.
     */
    public function matches(string $digits): bool
    {
        if ('' === $digits) {
            return false;
        }

        if (null !== $this->literal) {
            $width = min(\strlen($digits), $this->width);

            return substr($digits, 0, $width) === substr($this->literal, 0, $width);
        }

        $head = substr($digits, 0, $this->width);

        // Compare at the length actually available: a partial "22" against
        // 2221–2720 is checked as 22 against 22–27.
        $scale = 10 ** ($this->width - \strlen($head));

        return (int) $head >= intdiv((int) $this->from, $scale)
            && (int) $head <= intdiv((int) $this->to, $scale);
    }

    /**
     * A concrete prefix drawn from this rule, zero-padded to its full width.
     */
    public function pick(RandomSource $random): string
    {
        if (null !== $this->literal) {
            return $this->literal;
        }

        return str_pad(
            (string) $random->int((int) $this->from, (int) $this->to),
            $this->width,
            '0',
            \STR_PAD_LEFT,
        );
    }

    public function __toString(): string
    {
        return $this->literal ?? sprintf('%d–%d', $this->from, $this->to);
    }
}
