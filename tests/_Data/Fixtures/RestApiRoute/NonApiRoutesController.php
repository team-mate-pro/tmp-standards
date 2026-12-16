<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\RestApiRoute;

use Symfony\Component\Routing\Annotation\Route;

#[\AllowDynamicProperties]
final class NonApiRoutesController
{
    #[Route('/Admin/Dashboard/', name: 'admin_dashboard')]
    public function dashboardAction(): void
    {
    }

    #[Route(name: 'no_path')]
    public function noPathAction(): void
    {
    }

    #[Route(self::PATH)]
    public function constantPathAction(): void
    {
    }

    private const PATH = '/api/Constant';
}
