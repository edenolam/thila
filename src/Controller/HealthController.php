<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController
{
    #[Route('/health', name: 'app_health', methods: ['GET'])]
    public function __invoke(Connection $connection, #[Autowire('%kernel.project_dir%')] string $projectDir): JsonResponse
    {
        $headers = ['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow'];
        try {
            $connection->executeQuery('SELECT 1')->fetchOne();
        } catch (\Throwable) {
            return new JsonResponse(['status' => 'unavailable'], 503, $headers);
        }
        $file = $projectDir.'/var/deployed-release';

        return new JsonResponse(['status' => 'ok', 'release' => is_file($file) ? trim(file_get_contents($file)) : null], headers: $headers);
    }
}
