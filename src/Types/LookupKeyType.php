<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Type\CompoundType;
use PHPStan\Type\GeneralizePrecision;
use PHPStan\Type\Generic\TemplateTypeVariance;
use PHPStan\Type\IntegerType;
use PHPStan\Type\LateResolvableType;
use PHPStan\Type\NeverType;
use PHPStan\Type\StringType;
use PHPStan\Type\Traits\LateResolvableTypeTrait;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use PHPStan\Type\VerbosityLevel;

/**
 * The keys that a collection can be searched for. TKey may be inferred as
 * narrowly as int<0, max>, while any int that may be in that range is a valid
 * key to look up. Only a key that can never match is rejected.
 *
 * @phpstan-ignore phpstanApi.interface (LateResolvableType has no public substitute)
 */
final class LookupKeyType implements CompoundType, LateResolvableType
{
    use LateResolvableTypeTrait;

    public function __construct(private Type $type)
    {
    }

    protected function getResult(): Type
    {
        if (! $this->isResolvable()) {
            return $this->type;
        }

        $types = [];

        foreach ([new IntegerType(), new StringType()] as $general) {
            $keys = TypeCombinator::intersect($this->type, $general);

            if ($keys instanceof NeverType) {
                continue;
            }

            $types[] = match (true) {
                $keys->equals($general) => $general,
                $keys->isInteger()->yes() => new LookupIntegerKeyType($keys, $general),
                default => new LookupStringKeyType($keys, $general),
            };
        }

        return $types === [] ? $this->type : TypeCombinator::union(...$types);
    }

    public function isResolvable(): bool
    {
        return ! TypeUtils::containsTemplateType($this->type);
    }

    /** @inheritDoc */
    public function getReferencedClasses(): array
    {
        return $this->type->getReferencedClasses();
    }

    /** @inheritDoc */
    public function getReferencedTemplateTypes(TemplateTypeVariance $positionVariance): array
    {
        return $this->type->getReferencedTemplateTypes($positionVariance);
    }

    public function equals(Type $type): bool
    {
        return $type instanceof self && $this->type->equals($type->type);
    }

    public function describe(VerbosityLevel $level): string
    {
        return 'lookup-key<' . $this->type->describe($level) . '>';
    }

    /** @param callable(Type): Type $cb */
    public function traverse(callable $cb): Type
    {
        $type = $cb($this->type);

        return $type === $this->type ? $this : new self($type);
    }

    public function traverseSimultaneously(Type $right, callable $cb): Type
    {
        if (! $right instanceof self) {
            return $this;
        }

        $type = $cb($this->type, $right->type);

        return $type === $this->type ? $this : new self($type);
    }

    public function toPhpDocNode(): TypeNode
    {
        return new GenericTypeNode(new IdentifierTypeNode('lookup-key'), [$this->type->toPhpDocNode()]);
    }

    public function generalize(GeneralizePrecision $precision): Type
    {
        return $this->traverse(static fn (Type $type) => $type->generalize($precision));
    }
}
