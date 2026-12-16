<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\RestApiRoute;

use Symfony\Component\Routing\Attribute\Route;

final class InvalidRoutesController
{
    #[Route('/api/trainingSessions', methods: ['GET'])]
    public function camelCaseAction(): void
    {
    }

    #[Route('/api/user_settings', methods: ['GET'])]
    public function snakeCaseAction(): void
    {
    }

    #[Route('/api/players/', methods: ['GET'])]
    public function trailingSlashAction(): void
    {
    }

    #[Route('/api/reports/{id}.{_format}', methods: ['GET'])]
    public function extensionAction(): void
    {
    }

    #[Route('/api/invoices/{id}/download-pdf', methods: ['GET'])]
    public function formatAction(): void
    {
    }

    #[Route('/api/clubs/{clubId}/teams/{teamId}/players/{playerId}', methods: ['GET'])]
    public function nestingAction(): void
    {
    }

    #[Route('/api/files/{name}_Copy', methods: ['GET'])]
    public function mixedSegmentAction(): void
    {
    }
}
