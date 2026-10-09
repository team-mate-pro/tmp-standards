<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

use TeamMatePro\Contracts\Collection\Result;

/**
 * Invalid: Result only in PHPDoc, no native return type.
 */
final readonly class UntypedUseCase
{
    /**
     * @return Result
     */
    public function __invoke()
    {
        return new Result();
    }
}
