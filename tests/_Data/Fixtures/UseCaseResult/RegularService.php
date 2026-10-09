<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

/**
 * Not a UseCase — free to return anything.
 */
final readonly class RegularService
{
    public function __invoke(): ExportResult
    {
        return new ExportResult();
    }
}
