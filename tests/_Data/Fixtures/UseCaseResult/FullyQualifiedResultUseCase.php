<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

/**
 * Valid: fully qualified Result.
 */
final readonly class FullyQualifiedResultUseCase
{
    public function __invoke(): \TeamMatePro\Contracts\Collection\Result
    {
        return new \TeamMatePro\Contracts\Collection\Result();
    }
}
