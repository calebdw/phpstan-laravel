<?php

declare(strict_types=1);

namespace Type;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function Orchestra\Testbench\laravel_version_compare;

class GeneralTypeTest extends TypeInferenceTestCase
{
    /** @return iterable<mixed> */
    public static function dataFileAsserts(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__ . '/data/abort.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/abstract-manager.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/app-make.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/application-make.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-except.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-predicates.php');

        if (laravel_version_compare('13.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/arr-predicates-iterable.php');
        }

        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-get-pull.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-map.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-map-spread.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-nesting.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-only.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-pluck.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-random.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-select.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arrayable.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arrow-migrations.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/literal-sql-migrations.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/auth.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/belongs-to-many-generics.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/belongs-to-many-pivot-accessor.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/benchmark.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/boolean-rules.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/builder-of-type.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/builder-column-values.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/builder-pluck-generalized-keys.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/builder-touch.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/builder-attributes.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/cache-lock.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/cache-remember.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-aggregates.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-function-name-keys.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-collapse.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-count-by.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-dot.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-duplicates.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-flatten.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-filter.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-fixed-value-type.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-subclass-templates.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-generic-static-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-helper.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-list-all.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-map-spread.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-map-to-groups.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-nullsafe-chain.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-merge.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-method-correctness.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-pipe-through.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-reduce-spread.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-only-except.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-overrides.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-of-type.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-intersection-types.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-make-static.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-reject.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-select.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-structure.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-stubs.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-to-array.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-transform.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-unions.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-value.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-where-not-null.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-where.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/conditionable.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/container-array-access.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/container-make.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/contracts.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/custom-eloquent-builder.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/custom-query-builder.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/custom-eloquent-collection.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/custom-model-collection-make.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/custom-model-collection-unique.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/custom-support-collection.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/data-get.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/database-transaction.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/date-extension.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/date-helpers.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eager-load-arrays.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-collection-map.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-aggregates.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-builder-pluck.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-qualify-column.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-builder.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-value.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/dynamic-relations.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-getter-types.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-where.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/enumerable-pluck.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/environment-helper.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/facades.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/factory-of-type.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/factory-inheritance.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/fill-and-insert.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-returns.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-validated-key.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/framework-docblock-types.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/gate-facade.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/group-by.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/has-events.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/helpers.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/higher-order-collection-proxy-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/http-client-pool.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/key-by.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/managers.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/mcp-request-validate.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/mixin-infinite-recursion.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-attributes.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-get-attribute.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-collections.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-collected-by.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-class-properties.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-factories.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-factory-generics.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/macro-body-inference.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-keyed-chunks.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-property-create-find.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-fill.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-template-class-string.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-keys.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-morph-columns.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-original.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-date-column-casts.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-find-or.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-foreign-reference-columns.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-increment-or-create.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-properties-relations.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-properties.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-property-plain-model.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-relations.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-serialization.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-to-resource.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-to-resource-laravel' . (laravel_version_compare('13.0', '>=') ? '13' : '12') . '.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-scope-attribute.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-scopes.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/nullsafe-chain.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/optional-helper.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/paginator-extension.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/phpredis-queues.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/pagination-signatures.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/passthru.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/query-builder.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/relation-of-type.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/relation-array-keys.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/relation-with-default.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/request-header.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/relationship-query-callbacks.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/request-validate.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/request-validate-unknown-rule.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/request-object.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/request-user.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/resource-conditionals.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/resource-collections.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/resource-when-loaded.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/route.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/scout-builder.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/soft-deletes-static-builder.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/rule-objects.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/tappable.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/throw.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/translate.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/translator.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/validated-input.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/validation-array-parents.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/validation-keys.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/validation-nullable-parent.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/validation-presence.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/validator.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/view-exists.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/view.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/where-relation.php');

        if (laravel_version_compare('13.33.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/belongs-to-many-quiet.php');
        }

        if (laravel_version_compare('13.39.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/belongs-to-many-force-restore.php');
        } else {
            yield from self::gatherAssertTypes(__DIR__ . '/data/belongs-to-many-forwarded-create.php');
        }

        if (laravel_version_compare('13.0.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/l13-builder-attributes.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/l13-cache-remember.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/l13-eloquent-builder-model-keys.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/l13-http-client-query.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/l13-model-class-properties.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/l13-model-counter-methods.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/l13-model-serialization.php');
        } else {
            yield from self::gatherAssertTypes(__DIR__ . '/data/l12-builder-attributes.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/l12-model-class-properties.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/l12-model-counter-methods.php');
        }

        //##############################################################################################################

        // Console Commands
        yield from self::gatherAssertTypes(__DIR__ . '/../application/app/Console/Commands/BarCommand.php');
        yield from self::gatherAssertTypes(__DIR__ . '/../application/app/Console/Commands/BazCommand.php');
        yield from self::gatherAssertTypes(__DIR__ . '/../application/app/Console/Commands/FooCommand.php');
    }

    #[DataProvider('dataFileAsserts')]
    public function testFileAsserts(string $assertType, string $file, mixed ...$args): void
    {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/data/config-with-migrations.neon'];
    }
}
