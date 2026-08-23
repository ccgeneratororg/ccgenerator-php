<?php

declare(strict_types=1);

namespace CCGenerator\TestCards;

use CCGenerator\TestCards\Random\RandomSource;

/**
 * Everything the package does, behind one injectable object.
 *
 * This is the class to type-hint in a Laravel controller or a Symfony service:
 * it is stateless, container-friendly and mockable. {@see TestCards} is the
 * static shortcut over the same thing, for tests and scripts where wiring a
 * container is more ceremony than the job deserves.
 */
final class CardService
{
    public function __construct(
        private readonly Generator $generator = new Generator(),
        private readonly CardValidator $validator = new CardValidator(),
        private readonly BrandDetector $detector = new BrandDetector(),
    ) {
    }

    /**
     * A service whose generated cards are reproducible from a seed.
     */
    public static function seeded(int $seed, int $expiryYearsAhead = 5): self
    {
        return new self(Generator::seeded($seed, $expiryYearsAhead));
    }

    public static function withRandomSource(RandomSource $random, int $expiryYearsAhead = 5): self
    {
        return new self(new Generator($random, $expiryYearsAhead));
    }

    public function generate(
        Brand|string|null $brand = null,
        ?int $length = null,
        ?int $expiryYearsAhead = null,
    ): Card {
        return $this->generator->generate($brand, $length, $expiryYearsAhead);
    }

    /**
     * @return list<Card>
     */
    public function many(
        int $count,
        Brand|string|null $brand = null,
        ?int $length = null,
        ?int $expiryYearsAhead = null,
    ): array {
        return $this->generator->many($count, $brand, $length, $expiryYearsAhead);
    }

    /**
     * @return array<string, Card>
     */
    public function oneOfEach(?int $expiryYearsAhead = null): array
    {
        return $this->generator->oneOfEach($expiryYearsAhead);
    }

    public function invalid(Brand|string|null $brand = null, ?int $length = null): string
    {
        return $this->generator->invalid($brand, $length);
    }

    /**
     * @param list<Brand|string> $allowed
     */
    public function validate(string $pan, array $allowed = []): ValidationResult
    {
        return $this->validator->validate($pan, $allowed);
    }

    /**
     * @param list<Brand|string> $allowed
     */
    public function isValid(string $pan, array $allowed = []): bool
    {
        return $this->validator->isValid($pan, $allowed);
    }

    public function detectBrand(string $pan): ?Brand
    {
        return $this->detector->detect($pan);
    }

    public function isLuhnValid(string $pan): bool
    {
        return Luhn::isValid($pan);
    }

    public function checkDigit(string $payload): string
    {
        return Luhn::checkDigit($payload);
    }

    /**
     * @return array<string, Network>
     */
    public function networks(): array
    {
        return Networks::all();
    }

    public function generator(): Generator
    {
        return $this->generator;
    }

    public function validator(): CardValidator
    {
        return $this->validator;
    }
}
