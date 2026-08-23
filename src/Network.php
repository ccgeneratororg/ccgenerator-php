<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

/**
 * The rule set for one card network.
 *
 * Immutable and inspectable: `Networks::get('amex')->cvvLength` is the honest
 * way to size a CVV field, rather than hard-coding 3 and discovering Amex in
 * production.
 */
final class Network
{
    /**
     * @param list<Prefix> $prefixes IIN allocations this network issues on
     * @param list<int>    $lengths  Accepted PAN lengths, shortest first
     * @param list<int>    $groups   Digit grouping for display, e.g. [4, 6, 5]
     */
    public function __construct(
        public readonly Brand $brand,
        public readonly string $name,
        public readonly array $prefixes,
        public readonly array $lengths,
        public readonly int $cvvLength,
        public readonly array $groups,
    ) {
    }

    public function key(): string
    {
        return $this->brand->value;
    }

    public function supportsLength(int $length): bool
    {
        return \in_array($length, $this->lengths, true);
    }

    /**
     * Group a PAN the way this network prints it: "3782 822463 10005".
     *
     * Digits beyond the declared groups are appended rather than dropped, so a
     * 19-digit Maestro still formats cleanly.
     */
    public function format(string $pan): string
    {
        $chunks = [];
        $at = 0;

        foreach ($this->groups as $size) {
            if ($at >= \strlen($pan)) {
                break;
            }

            $chunks[] = substr($pan, $at, $size);
            $at += $size;
        }

        if ($at < \strlen($pan)) {
            $chunks[] = substr($pan, $at);
        }

        return implode(' ', $chunks);
    }

    /**
     * @return array{key: string, name: string, prefixes: list<string>, lengths: list<int>, cvvLength: int, groups: list<int>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->brand->value,
            'name' => $this->name,
            'prefixes' => array_map(strval(...), $this->prefixes),
            'lengths' => $this->lengths,
            'cvvLength' => $this->cvvLength,
            'groups' => $this->groups,
        ];
    }
}
