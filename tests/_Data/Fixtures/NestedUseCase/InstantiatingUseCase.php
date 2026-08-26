<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase;

/**
 * Violation: instantiates another UseCase instead of injecting a service.
 */
final readonly class InstantiatingUseCase
{
    public function __invoke(ArticleDtoInterface $dto): void
    {
        $useCase = new PublishArticleUseCase();
        $useCase($dto);

        $other = new \stdClass();
        $dynamic = 'X';
        $ignored = new $dynamic();
    }
}
