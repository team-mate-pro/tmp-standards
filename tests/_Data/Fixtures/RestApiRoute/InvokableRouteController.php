<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\RestApiRoute;

use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/Invoices/{id}', methods: ['GET'])]
final class InvokableRouteController
{
    public function __invoke(): void
    {
    }
}
