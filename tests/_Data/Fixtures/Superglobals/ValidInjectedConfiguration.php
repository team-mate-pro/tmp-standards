<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\Superglobals;

final readonly class ValidInjectedConfiguration
{
    public function __construct(private string $appSecret)
    {
    }

    public function readSecret(): string
    {
        return $this->appSecret;
    }

    public function localVariablesAreFine(): string
    {
        $env = 'local';

        return $env;
    }

    public function dynamicVariableIsIgnored(string $name): mixed
    {
        return $$name;
    }
}
