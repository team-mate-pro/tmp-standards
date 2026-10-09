<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\PHPStan\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use TeamMatePro\TmpStandards\PHPStan\Rules\UseCaseMustReturnResultRule;

/**
 * @extends RuleTestCase<UseCaseMustReturnResultRule>
 */
#[CoversClass(UseCaseMustReturnResultRule::class)]
final class UseCaseMustReturnResultRuleTest extends RuleTestCase
{
    private const FIXTURES = __DIR__ . '/../../_Data/Fixtures/UseCaseResult/';
    private const TIP = 'See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/use-case-bundle/UCB-008-use-case-must-return-result.md';

    protected function getRule(): Rule
    {
        return new UseCaseMustReturnResultRule();
    }

    #[DataProvider('validFixtures')]
    public function testValid(string $fixture): void
    {
        $this->analyse([self::FIXTURES . $fixture . '.php'], []);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validFixtures(): iterable
    {
        yield 'returns Result' => ['ValidUseCase'];
        yield 'returns fully qualified Result' => ['FullyQualifiedResultUseCase'];
        yield 'not a UseCase' => ['RegularService'];
        yield 'UseCase without __invoke (UCB-002)' => ['WithoutInvokeUseCase'];
    }

    #[DataProvider('invalidFixtures')]
    public function testInvalid(string $fixture, int $line): void
    {
        $this->analyse(
            [self::FIXTURES . $fixture . '.php'],
            [
                [
                    sprintf(
                        'UseCase "%s" must declare TeamMatePro\Contracts\Collection\Result as the return type of __invoke(). Wrap the payload in Result instead of returning a custom shape.',
                        $fixture
                    ),
                    $line,
                    self::TIP,
                ],
            ]
        );
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function invalidFixtures(): iterable
    {
        yield 'custom shape with Result suffix' => ['CustomShapeUseCase', 12];
        yield 'Result from another package' => ['ForeignResultUseCase', 12];
        yield 'void' => ['VoidUseCase', 12];
        yield 'PHPDoc only' => ['UntypedUseCase', 17];
        yield 'nullable Result' => ['NullableResultUseCase', 14];
        yield 'union with Result' => ['UnionResultUseCase', 14];
    }
}
