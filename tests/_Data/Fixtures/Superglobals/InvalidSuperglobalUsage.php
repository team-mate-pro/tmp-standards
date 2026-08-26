<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\Superglobals;

final class InvalidSuperglobalUsage
{
    public function readEnv(): string
    {
        return (string) $_ENV['APP_SECRET'];
    }

    public function readServer(): string
    {
        return (string) $_SERVER['REMOTE_ADDR'];
    }

    public function readQuery(): string
    {
        return (string) $_GET['orderId'];
    }

    public function readViaGetenv(): string
    {
        return (string) getenv('APP_SECRET');
    }

    public function writeEnv(): void
    {
        putenv('APP_SECRET=changed');
    }
}
