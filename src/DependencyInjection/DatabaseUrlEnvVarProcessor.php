<?php

namespace App\DependencyInjection;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;

final class DatabaseUrlEnvVarProcessor implements EnvVarProcessorInterface
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function getEnv(string $prefix, string $name, \Closure $getEnv): string
    {
        $url = $getEnv($name);

        // Only SQLite needs the project path; encoded credentials must stay untouched.
        return str_starts_with($url, 'sqlite:')
            ? str_replace('%kernel.project_dir%', $this->projectDir, $url)
            : $url;
    }

    public static function getProvidedTypes(): array
    {
        return ['database_url' => 'string'];
    }
}
