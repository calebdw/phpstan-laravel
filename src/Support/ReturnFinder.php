<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use PhpParser\Node;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;

final class ReturnFinder
{
    /**
     * The returns of the statements themselves, without the ones that belong
     * to a function or a class declared inside them.
     *
     * @param array<Node> $stmts
     *
     * @return list<Return_>
     */
    public static function find(array $stmts): array
    {
        $visitor = new class extends NodeVisitorAbstract {
            /** @var list<Return_> */
            public array $returns = [];

            public function enterNode(Node $node): int|null
            {
                if ($node instanceof FunctionLike || $node instanceof ClassLike) {
                    return NodeVisitor::DONT_TRAVERSE_CHILDREN;
                }

                if ($node instanceof Return_) {
                    $this->returns[] = $node;
                }

                return null;
            }
        };

        (new NodeTraverser($visitor))->traverse($stmts);

        return $visitor->returns;
    }
}
