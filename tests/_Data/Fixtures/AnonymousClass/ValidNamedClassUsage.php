<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\AnonymousClass;

final class ValidNamedClassUsage
{
    public function clock(): ClockInterface
    {
        return new FrozenClock(new \DateTimeImmutable('2026-01-01 08:00:00'));
    }

    /**
     * TEST-004.5: no constructor, no state, one single-statement method.
     */
    public function throwawayStub(): object
    {
        return new class () {
            public function boot(): bool
            {
                return true;
            }
        };
    }
}
