<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ModelHelper;
use CalebDW\PhpstanLaravel\Support\TypeHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function in_array;

final class QualifyColumnExtension implements DynamicMethodReturnTypeExtension
{
    private const array TABLE_MUTATIONS = [
        'from',
        'fromraw',
        'fromsub',
        'pipe',
        'setmodel',
        'setquery',
        'settable',
        'tap',
        'unless',
        'when',
    ];

    public function __construct(
        private ModelHelper $modelHelper,
        private CallHelper $callHelper,
        private TypeHelper $typeHelper,
        /** @var class-string receiver the extension is registered for */
        private string $class,
        /** @var string|null template parameter naming the model; null for the model itself */
        private string|null $templateType = null,
    ) {
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['qualifyColumn', 'qualifyColumns'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $name      = $methodReflection->getName();
        $columnArg = $methodCall->getArg($name === 'qualifyColumns' ? 'columns' : 'column', 0);

        if ($columnArg === null || $this->hasTableMutation($methodCall->var, $scope)) {
            return null;
        }

        $types = [];

        foreach (TypeUtils::flattenTypes($this->callHelper->receiverType($methodCall, $scope)) as $receiver) {
            if (! $receiver->hasMethod($name)->yes()) {
                return null;
            }

            $type = $this->callHelper->returnType($receiver->getMethod($name, $scope), $methodCall, $scope);

            // qualifyColumns() calls qualifyColumn() for each column.
            if ($this->callHelper->isFrameworkMethod($receiver, $name) && $this->callHelper->isFrameworkMethod($receiver, 'qualifyColumn')) {
                $models = $this->templateType === null
                    ? $receiver
                    : $receiver->getTemplateType($this->class, $this->templateType);
                $column = $scope->getType($columnArg->value);
                $type   = ($name === 'qualifyColumns'
                    ? $this->modelHelper->getQualifiedColumnsType($models, $column)
                    : $this->modelHelper->getQualifiedColumnType($models, $column)) ?? $type;
            }

            $types[] = $type;
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }

    /**
     * Whether a call in the chain can put the query on another table or alias:
     * one that sets it, one that hands the query to a callback, or a method
     * Laravel does not know, such as a scope or a custom builder method.
     */
    private function hasTableMutation(Expr $receiver, Scope $scope): bool
    {
        while ($receiver instanceof MethodCall || $receiver instanceof NullsafeMethodCall || $receiver instanceof StaticCall) {
            if (! $receiver->name instanceof Identifier || in_array($receiver->name->toLowerString(), self::TABLE_MUTATIONS, true)) {
                return true;
            }

            $static = $receiver instanceof StaticCall;
            $query  = $static ? $scope->getType($receiver) : $this->callHelper->receiverType($receiver, $scope);

            // A static call starts the query on the model, which may override query() to narrow its type.
            if (
                $this->isQuery($query)
                && ! $this->isFrameworkQueryMethod($static ? new ObjectType(Model::class) : $query, $receiver->name->toString())
            ) {
                return true;
            }

            if ($static) {
                break;
            }

            $receiver = $receiver->var;
        }

        return false;
    }

    /** A builder and a relation forward what they do not have themselves. */
    private function isFrameworkQueryMethod(Type $query, string $name): bool
    {
        if ($this->typeHelper->hasMethod($query, $name, native: true)) {
            return $this->callHelper->isFrameworkMethod($query, $name);
        }

        return $this->typeHelper->hasMethod(new ObjectType(Builder::class), $name, native: true)
            || $this->typeHelper->hasMethod(new ObjectType(QueryBuilder::class), $name, native: true);
    }

    private function isQuery(Type $type): bool
    {
        return TypeCombinator::union(new ObjectType(Builder::class), new ObjectType(Relation::class))->isSuperTypeOf($type)->yes();
    }
}
