<?php

declare(strict_types=1);

namespace TeamMatePro\TmpStandards\Tests\_Data\Fixtures\RestApiRoute;

use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/clubs')]
final class ValidRoutesController
{
    #[Route('', methods: ['GET'])]
    public function listAction(): void
    {
    }

    #[Route('/{id}', methods: ['GET'])]
    public function getAction(): void
    {
    }

    #[Route(path: '/{clubId}/teams/{teamId}', methods: ['GET'])]
    public function teamAction(): void
    {
    }

    #[Route('/{id}/training-sessions', methods: ['GET'])]
    public function trainingSessionsAction(): void
    {
    }

    #[Route(['en' => '/{id}/members', 'pl' => '/{id}/czlonkowie'], methods: ['GET'])]
    public function membersAction(): void
    {
    }

    #[Route('/{id}/players/{playerId<\d+>}', methods: ['GET'])]
    public function playerAction(): void
    {
    }

    public function notARouteAction(): void
    {
    }
}
