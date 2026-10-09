<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

/**
 * No __invoke() — reported by UCB-002, ignored here.
 */
final readonly class WithoutInvokeUseCase
{
    public function execute(): ExportResult
    {
        return new ExportResult();
    }
}
