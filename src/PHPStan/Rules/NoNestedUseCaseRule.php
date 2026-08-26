<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Ensures that a UseCase does not depend on another UseCase.
 *
 * @see UCB-007: UseCase Must Not Depend on Another UseCase
 *
 * @implements Rule<Class_>
 */
final class NoNestedUseCaseRule implements Rule
{
    private const TIP = 'See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/use-case-bundle/UCB-007-no-nested-use-case.md';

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

        if (!$this->isUseCaseName($className) && !$this->isUseCaseNamespace($scope->getNamespace() ?? '')) {
            return [];
        }

        $errors = [];

        foreach ($node->getMethods() as $method) {
            foreach ($method->params as $param) {
                foreach ($this->typeNames($param->type) as $typeName) {
                    $errors[] = $this->check($typeName, $className, $scope, $param->getStartLine());
                }
            }
        }

        foreach ((new NodeFinder())->findInstanceOf($node, Node\Expr\New_::class) as $new) {
            if ($new->class instanceof Node\Name) {
                $errors[] = $this->check($new->class, $className, $scope, $new->getStartLine());
            }
        }

        foreach ($node->getProperties() as $property) {
            foreach ($this->typeNames($property->type) as $typeName) {
                $errors[] = $this->check($typeName, $className, $scope, $property->getStartLine());
            }
        }

        return array_values(array_filter($errors));
    }

    private function check(Node\Name $typeName, string $className, Scope $scope, int $line): ?IdentifierRuleError
    {
        $resolved = $scope->resolveName($typeName);

        // Only the class-name suffix marks a dependency as a UseCase — a `\UseCase\` namespace
        // usually also holds DTO interfaces and results, which are legal dependencies.
        if (!$this->isUseCaseName($resolved)) {
            return null;
        }

        return RuleErrorBuilder::message(
            sprintf(
                'UseCase "%s" must not depend on another UseCase "%s". Extract the shared logic into a service or orchestrate both UseCases from the caller (Controller/Command/Handler).',
                $className,
                $resolved
            )
        )
            ->identifier('useCase.nestedUseCase')
            ->tip(self::TIP)
            ->line($line)
            ->build();
    }

    private function isUseCaseName(string $name): bool
    {
        $shortName = substr(strrchr($name, '\\') ?: '\\' . $name, 1);

        return str_ends_with($shortName, 'UseCase') || str_ends_with($shortName, 'UseCaseInterface');
    }

    private function isUseCaseNamespace(string $name): bool
    {
        return str_contains('\\' . trim($name, '\\') . '\\', '\\UseCase\\');
    }

    /**
     * Flattens nullable/union/intersection type declarations into class name nodes.
     *
     * @return list<Node\Name>
     */
    private function typeNames(?Node $type): array
    {
        if ($type instanceof Node\NullableType) {
            return $this->typeNames($type->type);
        }

        if ($type instanceof Node\UnionType || $type instanceof Node\IntersectionType) {
            $names = [];
            foreach ($type->types as $inner) {
                $names = array_merge($names, $this->typeNames($inner));
            }

            return $names;
        }

        if ($type instanceof Node\Name) {
            return [$type];
        }

        return [];
    }
}
