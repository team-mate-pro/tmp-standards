<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks the path format of REST API routes declared with the Symfony #[Route] attribute.
 *
 * @see ARCH-003.6: Path Format (kebab-case, no trailing slash, no file extension, max two path parameters)
 * @see ARCH-002.1: No Format Indicators in Route Paths
 *
 * @implements Rule<Class_>
 */
final class RestApiRoutePathRule implements Rule
{
    /** @var list<string> */
    private const ROUTE_ATTRIBUTES = [
        'Symfony\Component\Routing\Attribute\Route',
        'Symfony\Component\Routing\Annotation\Route',
    ];

    /** @var list<string> */
    private const FORMAT_TOKENS = ['pdf', 'csv', 'xlsx', 'xls', 'xml', 'json', 'html', 'txt', 'docx'];

    private const MAX_PATH_PARAMETERS = 2;

    private const TIP_ARCH_003 = 'See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/architecture/ARCH-003-rest-api-http-semantics.md';

    private const TIP_ARCH_002 = 'See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/architecture/ARCH-002-no-content-format-in-route-path.md';

    /**
     * @param list<string> $apiPathPrefixes Only routes whose full path starts with one of these prefixes are checked
     */
    public function __construct(
        private readonly array $apiPathPrefixes = ['/api'],
    ) {
    }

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
        $classPaths = $this->routePaths($node->attrGroups);
        $hasInvoke = false;
        $errors = [];

        foreach ($node->getMethods() as $method) {
            $methodName = $method->name->toString();
            $methodPaths = $this->routePaths($method->attrGroups);

            if ($methodName === '__invoke') {
                $hasInvoke = true;
            }

            if ($methodPaths === []) {
                continue;
            }

            $prefixes = $classPaths === [] ? [''] : array_column($classPaths, 'path');

            foreach ($prefixes as $prefix) {
                foreach ($methodPaths as $route) {
                    $errors = [...$errors, ...$this->checkPath($prefix . $route['path'], $route['line'])];
                }
            }
        }

        // An invokable controller with a class-level #[Route] and no method-level route: the class route is the route
        if ($hasInvoke && $classPaths !== [] && !$this->invokeHasRoute($node)) {
            foreach ($classPaths as $route) {
                $errors = [...$errors, ...$this->checkPath($route['path'], $route['line'])];
            }
        }

        return $errors;
    }

    private function invokeHasRoute(Class_ $node): bool
    {
        $invoke = $node->getMethod('__invoke');

        return $invoke !== null && $this->routePaths($invoke->attrGroups) !== [];
    }

    /**
     * @param array<Node\AttributeGroup> $attrGroups
     *
     * @return list<array{path: string, line: int}>
     */
    private function routePaths(array $attrGroups): array
    {
        $paths = [];

        foreach ($attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (!in_array($attribute->name->toString(), self::ROUTE_ATTRIBUTES, true)) {
                    continue;
                }

                $pathArg = $this->pathArgument($attribute);

                if ($pathArg === null) {
                    continue;
                }

                foreach ($this->stringValues($pathArg) as $path) {
                    $paths[] = ['path' => $path, 'line' => $attribute->getStartLine()];
                }
            }
        }

        return $paths;
    }

    private function pathArgument(Attribute $attribute): ?Arg
    {
        foreach ($attribute->args as $index => $arg) {
            if ($arg->name !== null && $arg->name->toString() === 'path') {
                return $arg;
            }

            if ($arg->name === null && $index === 0) {
                return $arg;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function stringValues(Arg $arg): array
    {
        if ($arg->value instanceof String_) {
            return [$arg->value->value];
        }

        // Localized routes: ['en' => '/api/...', 'pl' => '/api/...']
        if ($arg->value instanceof Array_) {
            $values = [];

            foreach ($arg->value->items as $item) {
                if ($item->value instanceof String_) {
                    $values[] = $item->value->value;
                }
            }

            return $values;
        }

        return [];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkPath(string $path, int $line): array
    {
        if (!$this->isApiPath($path)) {
            return [];
        }

        $errors = [];

        if (strlen($path) > 1 && str_ends_with($path, '/')) {
            $errors[] = $this->error(
                sprintf('REST API route "%s" must not end with a trailing slash.', $path),
                'restApi.trailingSlash',
                self::TIP_ARCH_003,
                $line,
            );
        }

        $parameters = 0;

        foreach (explode('/', trim($path, '/')) as $segment) {
            preg_match_all('/\{([^}]*)}/', $segment, $matches);

            foreach ($matches[1] as $parameter) {
                if (!str_starts_with($parameter, '_')) {
                    $parameters++;
                }
            }

            $static = (string) preg_replace('/\{[^}]*}/', '', $segment);

            if (str_contains($segment, '.')) {
                $errors[] = $this->error(
                    sprintf('REST API route "%s" must not contain a file extension in segment "%s". Select the format with the Accept header.', $path, $segment),
                    'restApi.fileExtension',
                    self::TIP_ARCH_003,
                    $line,
                );

                continue;
            }

            if ($static === '') {
                continue;
            }

            $kebabCase = $static === $segment
                ? preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $static) === 1
                : preg_match('/^[a-z0-9-]*$/', $static) === 1;

            if (!$kebabCase) {
                $errors[] = $this->error(
                    sprintf('REST API route "%s" has segment "%s" that is not lowercase kebab-case (e.g. "%s").', $path, $segment, $this->toKebabCase($segment)),
                    'restApi.pathSegmentCase',
                    self::TIP_ARCH_003,
                    $line,
                );

                continue;
            }

            if (array_intersect(explode('-', $static), self::FORMAT_TOKENS) !== []) {
                $errors[] = $this->error(
                    sprintf('REST API route "%s" contains a content format in segment "%s". Select the format with the Accept header.', $path, $segment),
                    'restApi.formatInPath',
                    self::TIP_ARCH_002,
                    $line,
                );
            }
        }

        if ($parameters > self::MAX_PATH_PARAMETERS) {
            $errors[] = $this->error(
                sprintf('REST API route "%s" has %d path parameters, at most %d are allowed. Expose the deeper resource as a top-level resource with a filter.', $path, $parameters, self::MAX_PATH_PARAMETERS),
                'restApi.nestingDepth',
                self::TIP_ARCH_003,
                $line,
            );
        }

        return $errors;
    }

    private function isApiPath(string $path): bool
    {
        foreach ($this->apiPathPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/')) {
                return true;
            }
        }

        return false;
    }

    private function toKebabCase(string $segment): string
    {
        // Convert only the static parts, keep {placeholders} untouched
        $parts = (array) preg_split('/(\{[^}]*})/', $segment, -1, PREG_SPLIT_DELIM_CAPTURE);
        $result = '';

        foreach ($parts as $part) {
            $part = (string) $part;

            if (str_starts_with($part, '{')) {
                $result .= $part;

                continue;
            }

            $part = (string) preg_replace('/([a-z0-9])([A-Z])/', '$1-$2', $part);
            $result .= strtolower(str_replace('_', '-', $part));
        }

        return $result;
    }

    private function error(string $message, string $identifier, string $tip, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier($identifier)
            ->tip($tip)
            ->line($line)
            ->build();
    }
}
