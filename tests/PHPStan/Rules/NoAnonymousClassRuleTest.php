<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\PHPStan\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use TeamMatePro\TmpStandards\PHPStan\Rules\NoAnonymousClassRule;

/**
 * @extends RuleTestCase<NoAnonymousClassRule>
 */
#[CoversClass(NoAnonymousClassRule::class)]
final class NoAnonymousClassRuleTest extends RuleTestCase
{
    private const TIP = "\n    💡 See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/tests/TEST-004-no-anonymous-classes.md";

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
        return new NoAnonymousClassRule();
    }

    public function testNamedClassesAndTrivialThrowawayStubAreAllowed(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/AnonymousClass/ValidNamedClassUsage.php'],
            []
        );
    }

    public function testAnonymousClassesAreReported(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/AnonymousClass/InvalidAnonymousClassUsage.php'],
            [
                [
                    'Anonymous class implementing TeamMatePro\TmpStandards\Tests\_Data\Fixtures\AnonymousClass\ClockInterface is forbidden — create a named class in its own file.' . self::TIP,
                    11,
                ],
                [
                    'Anonymous class with a constructor, state or logic is forbidden — create a named class in its own file.' . self::TIP,
                    21,
                ],
                [
                    'Anonymous class with a constructor, state or logic is forbidden — create a named class in its own file.' . self::TIP,
                    35,
                ],
                [
                    'Anonymous class with a constructor, state or logic is forbidden — create a named class in its own file.' . self::TIP,
                    43,
                ],
                [
                    'Anonymous class with a constructor, state or logic is forbidden — create a named class in its own file.' . self::TIP,
                    55,
                ],
            ]
        );
    }
}
