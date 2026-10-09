<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

use TeamMatePro\Contracts\Collection\Result;

/**
 * Invalid: Result mixed with another shape.
 */
final readonly class UnionResultUseCase
{
    public function __invoke(): Result|ExportResult
    {
        return new Result();
    }
}
