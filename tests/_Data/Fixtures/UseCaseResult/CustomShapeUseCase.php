<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

/**
 * Invalid: returns a custom shape instead of Result.
 */
final readonly class CustomShapeUseCase
{
    public function __invoke(): ExportResult
    {
        return new ExportResult();
    }
}
