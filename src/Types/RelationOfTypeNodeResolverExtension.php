<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use CalebDW\PhpstanLaravel\Support\BuilderHelper;
use Illuminate\Database\Eloquent\Model;
use PHPStan\Analyser\NameScope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\PhpDoc\TypeNodeResolver;
use PHPStan\PhpDoc\TypeNodeResolverExtension;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Type\IntegerType;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function count;

#[AutowiredService]
final class RelationOfTypeNodeResolverExtension implements TypeNodeResolverExtension
{
    public function __construct(
        private TypeNodeResolver $typeNodeResolver,
        private BuilderHelper $builderHelper,
    ) {
    }

    public function resolve(TypeNode $typeNode, NameScope $nameScope): Type|null
    {
        if (
            ! $typeNode instanceof GenericTypeNode
            || (string) $typeNode->type !== 'relation-of'
            || count($typeNode->genericTypes) !== 2
        ) {
            return null;
        }

        $modelType = $this->typeNodeResolver->resolve($typeNode->genericTypes[0], $nameScope);

        if ((new ObjectType(Model::class))->isSuperTypeOf($modelType)->no() || $modelType instanceof NeverType) {
            return null;
        }

        $relationNames = $this->typeNodeResolver->resolve($typeNode->genericTypes[1], $nameScope);

        if (
            $relationNames instanceof NeverType
            || $relationNames->isString()->no()
            || ! TypeCombinator::union(new IntegerType(), new StringType())->isSuperTypeOf($relationNames)->yes()
        ) {
            return null;
        }

        return new RelationOfType($modelType, $relationNames, $this->builderHelper);
    }
}
