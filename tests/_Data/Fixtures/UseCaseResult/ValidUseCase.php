<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

use TeamMatePro\Contracts\Collection\Result;

/**
 * Valid: __invoke() returns Result.
 */
final readonly class ValidUseCase
{
    public function __invoke(): Result
    {
        return new Result();
    }
}
