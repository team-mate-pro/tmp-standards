<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\PHPStan\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use TeamMatePro\TmpStandards\PHPStan\Rules\NoSuperglobalAccessRule;

/**
 * @extends RuleTestCase<NoSuperglobalAccessRule>
 */
#[CoversClass(NoSuperglobalAccessRule::class)]
final class NoSuperglobalAccessRuleTest extends RuleTestCase
{
    private const TIP = "\n    💡 See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/clean-code/CC-004-no-superglobals-inject-configuration.md";

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../../phpstan-test.neon',
        ];
    }

    protected function getRule(): Rule
    {
        return new NoSuperglobalAccessRule();
    }

    public function testInjectedConfigurationIsAllowed(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/Superglobals/ValidInjectedConfiguration.php'],
            []
        );
    }

    public function testSuperglobalsAndEnvFunctionsAreReported(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/Superglobals/InvalidSuperglobalUsage.php'],
            [
                [
                    "Direct access to superglobal \$_ENV is forbidden — inject the value via `#[Autowire('%env(VAR)%')]` or a container parameter." . self::TIP,
                    11,
                ],
                [
                    "Direct access to superglobal \$_SERVER is forbidden — inject the value via `#[Autowire('%env(VAR)%')]`, or read request data from `Request`." . self::TIP,
                    16,
                ],
                [
                    "Direct access to superglobal \$_GET is forbidden — read query data from `Request::\$query` (RequestStack / controller argument)." . self::TIP,
                    21,
                ],
                [
                    'Call to getenv() is forbidden — inject the value via `#[Autowire(\'%env(VAR)%\')]` or a container parameter.' . self::TIP,
                    26,
                ],
                [
                    'Call to putenv() is forbidden — configure the environment outside the application (`.env`, Docker, CI).' . self::TIP,
                    31,
                ],
            ]
        );
    }
}
