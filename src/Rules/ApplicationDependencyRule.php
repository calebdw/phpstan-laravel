<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Rules;

use CalebDW\PhpstanLaravel\Support\ContainerHelper;
use CalebDW\PhpstanLaravel\Support\DependencyHelper;
use Illuminate\Foundation\Application;
use PhpParser\Node;
use PHPStan\Analyser\DependencyTracker;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleError;

/** @implements Rule<FileNode> */
#[AutowiredService]
final class ApplicationDependencyRule implements Rule
{
    public function __construct(
        private ContainerHelper $containerHelper,
        private DependencyHelper $dependencyHelper,
    ) {
    }

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @param Scope&DependencyTracker $scope
     *
     * @return list<RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $application = $this->containerHelper->getContainer();

        if ($application instanceof Application) {
            $this->dependencyHelper->trackFile($scope, $application->environmentFilePath());
            $this->dependencyHelper->trackFile($scope, $application->getCachedConfigPath());
        }

        return [];
    }
}
