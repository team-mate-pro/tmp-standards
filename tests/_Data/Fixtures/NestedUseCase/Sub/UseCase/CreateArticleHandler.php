<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\Sub\UseCase;

use TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase\PublishArticleUseCase;

/**
 * Violation: detected by namespace (`\UseCase\`), not by the class-name suffix.
 */
final readonly class CreateArticleHandler
{
    public function __construct(
        private PublishArticleUseCase $publishArticleUseCase,
    ) {
    }
}
