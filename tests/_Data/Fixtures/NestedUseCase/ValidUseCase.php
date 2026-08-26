<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase;

/**
 * Valid: depends on a repository interface only.
 */
final readonly class ValidUseCase
{
    public function __construct(
        private ArticleRepositoryInterface $repository,
    ) {
    }

    public function __invoke(ArticleDtoInterface $dto, string $reason, $untyped): void
    {
    }
}
