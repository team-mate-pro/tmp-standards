<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\UseCaseResult;

/**
 * Invalid: returns nothing.
 */
final readonly class VoidUseCase
{
    public function __invoke(): void
    {
    }
}
