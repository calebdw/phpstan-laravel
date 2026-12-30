<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\CollectionHelper;
use Illuminate\Support\Enumerable;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Return_;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\ShouldNotHappenException;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function assert;
use function count;
use function in_array;
use function is_string;

#[AutowiredService]
final class CollectionFilterRejectDynamicReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    private const array SUPPORTED_METHOD_NAMES = ['filter', 'reject', 'where'];

    public function __construct(private CallHelper $callHelper, private CollectionHelper $collectionHelper)
    {
    }

    public function getClass(): string
    {
        return Enumerable::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), self::SUPPORTED_METHOD_NAMES, true);
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        Scope $scope,
    ): Type|null {
        $calledOnType = $this->callHelper->frameworkReceiver($methodCall, $scope);

        if ($calledOnType === null) {
            return $this->callHelper->returnTypePerReceiver($methodCall, $scope);
        }

        $calledOnType = TypeCombinator::removeNull($calledOnType);
        $classes      = $calledOnType->getObjectClassReflections();

        if ($classes === []) {
            return null;
        }

        foreach ($classes as $class) {
            if (! $class->isGeneric()) {
                return null;
            }
        }

        $types = [];

        foreach (TypeUtils::flattenTypes($calledOnType) as $member) {
            $type = $this->filterType($member, $methodCall, $scope, $methodReflection->getName());

            if ($type === null) {
                return null;
            }

            $types[] = $type;
        }

        return TypeCombinator::union(...$types);
    }

    private function filterType(Type $calledOnType, MethodCall $methodCall, Scope $scope, string $methodName): Type|null
    {
        $keyType   = $this->templateType($calledOnType, 'TKey');
        $valueType = $this->templateType($calledOnType, 'TValue');

        assert(in_array($methodName, self::SUPPORTED_METHOD_NAMES), 'proven in isMethodSupported');

        if (count($methodCall->getArgs()) < 1) {
            $modifiedType = match ($methodName) {
                'filter' => TypeCombinator::removeFalsey($valueType),
                'reject' => TypeCombinator::removeTruthy($valueType),
                'where' => null,
            };

            if ($modifiedType === null) {
                return null;
            }

            return $this->collectionHelper->of($calledOnType, $keyType, $modifiedType);
        }

        $callbackArg = $methodCall->getArgs()[0]->value;

        $var  = null;
        $expr = null;

        if ($callbackArg instanceof Closure && count($callbackArg->stmts) === 1 && count($callbackArg->params) > 0) {
            $statement = $callbackArg->stmts[0];
            if ($statement instanceof Return_ && $statement->expr !== null) {
                $var  = $callbackArg->params[0]->var;
                $expr = $statement->expr;
            }
        } elseif ($callbackArg instanceof ArrowFunction && count($callbackArg->params) > 0) {
            $var  = $callbackArg->params[0]->var;
            $expr = $callbackArg->expr;
        } elseif ($methodName === 'where') {
            // where call may have non-callable as first parameter; we don't support narrowing in this case
            return null;
        }

        if ($expr !== null) {
            if (! $var instanceof Variable || ! is_string($var->name)) {
                throw new ShouldNotHappenException();
            }

            $itemVariableName = $var->name;

            $node = new Variable($itemVariableName);
            /** @phpstan-ignore method.notFound (assignExpression is only on MutatingScope) */
            $scope = $scope->assignExpression($node, $valueType, $valueType);
            $scope = match ($methodName) {
                'filter', 'where' => $scope->filterByTruthyValue($expr),
                'reject' => $scope->filterByFalseyValue($expr),
            };
            $valueType = $scope->getVariableType($itemVariableName);
        }

        return $this->collectionHelper->of($calledOnType, $keyType, $valueType);
    }

    /**
     * Type::getTemplateType() resolves an argument that PHPStan still infers from its usages (bleeding edge),
     * so the filtered collection would no longer widen to a declared type. The template map keeps it.
     */
    private function templateType(Type $calledOnType, string $name): Type
    {
        $types = [];

        foreach ($calledOnType->getObjectClassReflections() as $class) {
            $type = $class->getAncestorWithClassName(Enumerable::class)?->getActiveTemplateTypeMap()->getType($name);

            if ($type === null) {
                continue;
            }

            $types[] = $type;
        }

        return $types === [] ? $calledOnType->getTemplateType(Enumerable::class, $name) : TypeCombinator::intersect(...$types);
    }
}
