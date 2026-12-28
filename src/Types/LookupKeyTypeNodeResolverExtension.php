<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use PHPStan\Analyser\NameScope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\PhpDoc\TypeNodeResolver;
use PHPStan\PhpDoc\TypeNodeResolverExtension;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Type\Type;

use function count;

#[AutowiredService]
final class LookupKeyTypeNodeResolverExtension implements TypeNodeResolverExtension
{
    public function __construct(private TypeNodeResolver $typeNodeResolver)
    {
    }

    public function resolve(TypeNode $typeNode, NameScope $nameScope): Type|null
    {
        if (! $typeNode instanceof GenericTypeNode || (string) $typeNode->type !== 'lookup-key') {
            return null;
        }

        if (count($typeNode->genericTypes) !== 1) {
            return null;
        }

        return new LookupKeyType($this->typeNodeResolver->resolve($typeNode->genericTypes[0], $nameScope));
    }
}
