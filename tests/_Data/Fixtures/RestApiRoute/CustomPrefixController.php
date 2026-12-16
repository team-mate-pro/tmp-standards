<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\RestApiRoute;

use Symfony\Component\Routing\Attribute\Route;

final class CustomPrefixController
{
    #[Route('/v1/Items', methods: ['GET'])]
    public function itemsAction(): void
    {
    }

    #[Route('/api/Ignored', methods: ['GET'])]
    public function ignoredAction(): void
    {
    }

    #[Route('/v1', methods: ['GET'])]
    public function rootAction(): void
    {
    }
}
