<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\AnonymousClass;

final class InvalidAnonymousClassUsage
{
    public function implementsInterface(): ClockInterface
    {
        return new class () implements ClockInterface {
            public function now(): \DateTimeImmutable
            {
                return new \DateTimeImmutable('2026-01-01 08:00:00');
            }
        };
    }

    public function hasConstructor(): object
    {
        return new class ('order-1') {
            public function __construct(private readonly string $orderId)
            {
            }

            public function getOrderId(): string
            {
                return $this->orderId;
            }
        };
    }

    public function hasState(): object
    {
        return new class () {
            /** @var list<string> */
            public array $records = [];
        };
    }

    public function hasLogic(): object
    {
        return new class () {
            public function calculate(int $amount): int
            {
                $doubled = $amount * 2;

                return $doubled + 1;
            }
        };
    }

    public function hasTwoMethods(): object
    {
        return new class () {
            public function first(): bool
            {
                return true;
            }

            public function second(): bool
            {
                return false;
            }
        };
    }
}
