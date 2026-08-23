<?php

declare(strict_types=1);

namespace CCGenerator\TestCards\Random;

use CCGenerator\TestCards\Exception\InvalidArgumentException;

/**
 * The parts of {@see RandomSource} that follow from `int()`, so an
 * implementation only has to supply one method.
 */
trait DerivesValues
{
    public function digits(int $length): string
    {
        $digits = '';

        for ($i = 0; $i < $length; ++$i) {
            $digits .= (string) $this->int(0, 9);
        }

        return $digits;
    }

    public function pick(array $items): mixed
    {
        if ([] === $items) {
            throw new InvalidArgumentException('Cannot pick from an empty list.');
        }

        $keys = array_keys($items);

        return $items[$keys[$this->int(0, \count($keys) - 1)]];
    }
}
