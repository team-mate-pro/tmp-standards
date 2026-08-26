<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase;

/**
 * A UseCase used as a dependency by the other fixtures.
 */
final readonly class PublishArticleUseCase
{
    public function __invoke(ArticleDtoInterface $dto): void
    {
    }
}
