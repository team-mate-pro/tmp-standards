<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\RestApiRoute;

use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/orders')]
final class InvokableWithMethodRouteController
{
    #[Route('/{id}/lineItems', methods: ['GET'])]
    public function __invoke(): void
    {
    }
}
