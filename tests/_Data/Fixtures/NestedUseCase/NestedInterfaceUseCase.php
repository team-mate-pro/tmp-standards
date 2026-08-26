<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase;

/**
 * Violation: injects another UseCase via its interface, nullable and in a union type.
 */
final readonly class NestedInterfaceUseCase
{
    public function __construct(
        private ?NotifyAuthorUseCaseInterface $notifyAuthorUseCase,
        private PublishArticleUseCase|NotifyAuthorUseCaseInterface $fallbackUseCase,
    ) {
    }

    public function __invoke(ArticleDtoInterface&\ArrayAccess $dto): void
    {
    }
}
