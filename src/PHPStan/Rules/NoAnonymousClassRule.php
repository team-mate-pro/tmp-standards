<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Forbids anonymous classes — an object with a constructor, state or an implemented interface
 * must be a named class in its own file.
 *
 * @see TEST-004: No Anonymous Classes
 *
 * @implements Rule<Class_>
 */
final class NoAnonymousClassRule implements Rule
{
    /**
     * @codeCoverageIgnore Called internally by PHPStan — not instrumentable via PCOV
     */
    public function getNodeType(): string
    {
        return Class_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        // NOT $node->isAnonymous(): PHPStan names anonymous classes `AnonymousClassXXXX`
        // before rules see them, so isAnonymous() always returns false.
        // See https://github.com/phpstan/phpstan/issues/6214
        if ($node->getAttribute('anonymousClass') !== true) {
            return [];
        }

        if ($node->implements !== []) {
            $interfaces = implode(', ', array_map(static fn (Node\Name $name): string => $name->toString(), $node->implements));

            return [$this->error(
                sprintf('Anonymous class implementing %s is forbidden — create a named class in its own file.', $interfaces),
                'class.anonymousImplementsInterface',
            )];
        }

        // TEST-004.5: a throwaway class with no constructor, no state and at most one
        // single-statement method (e.g. a Kernel subclass in a bootstrap file) is tolerated.
        if ($this->isTrivial($node)) {
            return [];
        }

        return [$this->error(
            'Anonymous class with a constructor, state or logic is forbidden — create a named class in its own file.',
            'class.anonymous',
        )];
    }

    private function isTrivial(Class_ $node): bool
    {
        $methods = 0;

        foreach ($node->stmts as $stmt) {
            if ($stmt instanceof Property) {
                return false;
            }

            if (!$stmt instanceof ClassMethod) {
                continue;
            }

            if ($stmt->name->toLowerString() === '__construct') {
                return false;
            }

            if (++$methods > 1 || count($stmt->stmts ?? []) > 1) {
                return false;
            }
        }

        return true;
    }

    private function error(string $message, string $identifier): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier($identifier)
            ->tip('See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/tests/TEST-004-no-anonymous-classes.md')
            ->build();
    }
}
