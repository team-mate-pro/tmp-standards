<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

/**
 * Invalid: a class named Result, but not the one from contracts.
 */
final readonly class ForeignResultUseCase
{
    public function __invoke(): Result
    {
        return new Result();
    }
}
