<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\NestedUseCase;

/**
 * Not a UseCase: neither the name nor the namespace matches, so composition is allowed.
 */
final readonly class RegularService
{
    public function __construct(
        private PublishArticleUseCase $publishArticleUseCase,
    ) {
    }
}
