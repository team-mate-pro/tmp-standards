<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Ensures that UseCase::__invoke() declares the contracts Result as its return type.
 *
 * @see UCB-008: UseCase Must Return Result
 *
 * @implements Rule<Class_>
 */
final class UseCaseMustReturnResultRule implements Rule
{
    // The Result from team-mate-pro/contracts.
    private const RESULT = 'TeamMatePro\\Contracts\\Collection\\Result';

    /**
     * @codeCoverageIgnore Called internally by PHPStan — not instrumentable via PCOV
     */
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /**
     * @param Class_ $node
     */
    public function processNode(Node $node, Scope $scope): array
    {
        // @codeCoverageIgnoreStart
        if ($node->name === null) {
            return [];
        }
        // @codeCoverageIgnoreEnd

        $className = $node->name->toString();

        if (!str_ends_with($className, 'UseCase')) {
            return [];
        }

        // A missing __invoke() is reported by UCB-002.
        $invoke = $node->getMethod('__invoke');
        if ($invoke === null) {
            return [];
        }

        // Nullable, union, void and missing return types are not a Name node, so they fall through.
        $returnType = $invoke->returnType;
        if ($returnType instanceof Node\Name && ltrim($scope->resolveName($returnType), '\\') === self::RESULT) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'UseCase "%s" must declare %s as the return type of __invoke(). Wrap the payload in Result instead of returning a custom shape.',
                    $className,
                    self::RESULT
                )
            )
                ->identifier('useCase.mustReturnResult')
                ->tip('See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/use-case-bundle/UCB-008-use-case-must-return-result.md')
                ->line($invoke->getStartLine())
                ->build(),
        ];
    }
}
