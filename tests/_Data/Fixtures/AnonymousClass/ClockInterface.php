<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\AnonymousClass;

interface ClockInterface
{
    public function now(): \DateTimeImmutable;
}
