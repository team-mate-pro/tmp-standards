<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase;

/**
 * Violation: injects another UseCase.
 */
final readonly class NestedUseCase
{
    public function __construct(
        private PublishArticleUseCase $publishArticleUseCase,
    ) {
    }

    public function __invoke(ArticleDtoInterface $dto): void
    {
    }
}
