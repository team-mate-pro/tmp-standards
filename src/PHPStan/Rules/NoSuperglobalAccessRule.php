<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Forbids reading global state (superglobals, getenv/putenv) from application code.
 *
 * @see CC-004: No Superglobals — Inject Configuration
 *
 * @implements Rule<Expr>
 */
final class NoSuperglobalAccessRule implements Rule
{
    private const SUPERGLOBALS = [
        '_ENV' => 'inject the value via `#[Autowire(\'%env(VAR)%\')]` or a container parameter',
        '_SERVER' => 'inject the value via `#[Autowire(\'%env(VAR)%\')]`, or read request data from `Request`',
        '_GET' => 'read query data from `Request::$query` (RequestStack / controller argument)',
        '_POST' => 'read body data from `Request::$request` (RequestStack / controller argument)',
        '_REQUEST' => 'read data from `Request` explicitly (`$query`, `$request`)',
        '_COOKIE' => 'read cookies from `Request::$cookies`',
        '_SESSION' => 'use `SessionInterface` from `RequestStack::getSession()`',
        '_FILES' => 'read uploads from `Request::$files`',
        'GLOBALS' => 'pass the value as a constructor dependency or a method argument',
    ];

    private const FUNCTIONS = [
        'getenv' => 'inject the value via `#[Autowire(\'%env(VAR)%\')]` or a container parameter',
        'putenv' => 'configure the environment outside the application (`.env`, Docker, CI)',
    ];

    /**
     * @codeCoverageIgnore Called internally by PHPStan — not instrumentable via PCOV
     */
    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof Variable && is_string($node->name) && isset(self::SUPERGLOBALS[$node->name])) {
            return [$this->error(
                sprintf('Direct access to superglobal $%s is forbidden — %s.', $node->name, self::SUPERGLOBALS[$node->name]),
                'superglobal.directAccess',
            )];
        }

        if ($node instanceof FuncCall && $node->name instanceof Name) {
            $functionName = strtolower($node->name->toString());

            if (isset(self::FUNCTIONS[$functionName])) {
                return [$this->error(
                    sprintf('Call to %s() is forbidden — %s.', $functionName, self::FUNCTIONS[$functionName]),
                    'superglobal.envFunctionCall',
                )];
            }
        }

        return [];
    }

    /**
     * @return \PHPStan\Rules\IdentifierRuleError
     */
    private function error(string $message, string $identifier): \PHPStan\Rules\IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier($identifier)
            ->tip('See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/clean-code/CC-004-no-superglobals-inject-configuration.md')
            ->build();
    }
}
