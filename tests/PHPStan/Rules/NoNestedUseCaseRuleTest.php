<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\PHPStan\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use TeamMatePro\TmpStandards\PHPStan\Rules\NoNestedUseCaseRule;

/**
 * @extends RuleTestCase<NoNestedUseCaseRule>
 */
#[CoversClass(NoNestedUseCaseRule::class)]
final class NoNestedUseCaseRuleTest extends RuleTestCase
{
    private const TIP = 'See: https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/use-case-bundle/UCB-007-no-nested-use-case.md';

    protected function getRule(): Rule
    {
        return new NoNestedUseCaseRule();
    }

    public function testUseCaseWithoutUseCaseDependenciesIsValid(): void
    {
        $this->analyse([__DIR__ . '/../../_Data/Fixtures/NestedUseCase/ValidUseCase.php'], []);
    }

    public function testUseCaseInjectingAnotherUseCase(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/NestedUseCase/NestedUseCase.php'],
            [
                [
                    'UseCase "NestedUseCase" must not depend on another UseCase "TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\PublishArticleUseCase". Extract the shared logic into a service or orchestrate both UseCases from the caller (Controller/Command/Handler).',
                    13,
                    self::TIP,
                ],
            ]
        );
    }

    public function testUseCaseInjectingUseCaseInterfaceNullableAndUnion(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/NestedUseCase/NestedInterfaceUseCase.php'],
            [
                [
                    'UseCase "NestedInterfaceUseCase" must not depend on another UseCase "TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\NotifyAuthorUseCaseInterface". Extract the shared logic into a service or orchestrate both UseCases from the caller (Controller/Command/Handler).',
                    13,
                    self::TIP,
                ],
                [
                    'UseCase "NestedInterfaceUseCase" must not depend on another UseCase "TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\PublishArticleUseCase". Extract the shared logic into a service or orchestrate both UseCases from the caller (Controller/Command/Handler).',
                    14,
                    self::TIP,
                ],
                [
                    'UseCase "NestedInterfaceUseCase" must not depend on another UseCase "TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\NotifyAuthorUseCaseInterface". Extract the shared logic into a service or orchestrate both UseCases from the caller (Controller/Command/Handler).',
                    14,
                    self::TIP,
                ],
            ]
        );
    }

    public function testUseCaseHoldingAnotherUseCaseInProperty(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/NestedUseCase/PropertyNestedUseCase.php'],
            [
                [
                    'UseCase "PropertyNestedUseCase" must not depend on another UseCase "TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\PublishArticleUseCase". Extract the shared logic into a service or orchestrate both UseCases from the caller (Controller/Command/Handler).',
                    12,
                    self::TIP,
                ],
            ]
        );
    }

    public function testUseCaseDetectedByNamespace(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/NestedUseCase/Sub/UseCase/CreateArticleHandler.php'],
            [
                [
                    'UseCase "CreateArticleHandler" must not depend on another UseCase "TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\PublishArticleUseCase". Extract the shared logic into a service or orchestrate both UseCases from the caller (Controller/Command/Handler).',
                    15,
                    self::TIP,
                ],
            ]
        );
    }

    public function testUseCaseInstantiatingAnotherUseCase(): void
    {
        $this->analyse(
            [__DIR__ . '/../../_Data/Fixtures/NestedUseCase/InstantiatingUseCase.php'],
            [
                [
                    'UseCase "InstantiatingUseCase" must not depend on another UseCase "TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\PublishArticleUseCase". Extract the shared logic into a service or orchestrate both UseCases from the caller (Controller/Command/Handler).',
                    14,
                    self::TIP,
                ],
            ]
        );
    }

    public function testRegularServiceMayComposeUseCases(): void
    {
        $this->analyse([__DIR__ . '/../../_Data/Fixtures/NestedUseCase/RegularService.php'], []);
    }
}
