<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

use TeamMatePro\Contracts\Collection\Result;

/**
 * Invalid: "not found" must be a Result, not null.
 */
final readonly class NullableResultUseCase
{
    public function __invoke(): ?Result
    {
        return null;
    }
}
