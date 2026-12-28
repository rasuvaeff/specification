<?php

declare(strict_types=1);

namespace Rasuvaeff\Specification;

/**
 * @implements Specification<mixed>
 * @api
 */
final readonly class OrSpecification implements Specification
{
    /**
     * @param array<int, Specification<mixed>> $specifications
     */
    public function __construct(private array $specifications = []) {}

    /**
     * @template TVisitorReturn
     * @param SpecificationVisitor<TVisitorReturn> $visitor
     * @return TVisitorReturn
     */
    #[\Override]
    public function accept(SpecificationVisitor $visitor)
    {
        return $visitor->visitOr($this);
    }

    /**
     * @return array<int, Specification<mixed>>
     */
    public function getSpecifications(): array
    {
        return $this->specifications;
    }

    /**
     * Factory method for creating an OR condition
     *
     * @param Specification<mixed> ...$specifications
     */
    public static function create(Specification ...$specifications): self
    {
        // A variadic is always int-keyed at runtime; Psalm types it as
        // `array<array-key, …>`, and `array_values()` is the no-op that
        // restores the `array<int, …>` the constructor declares.
        return new self(specifications: array_values($specifications));
    }
}
