<?php

namespace App\Asset;

use Symfony\Component\Asset\VersionStrategy\VersionStrategyInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class ContentVersionStrategy implements VersionStrategyInterface
{
    public function __construct(
        #[Autowire(env: 'resolve:PUBLIC_DIR')]
        private readonly string $publicDir,
    ) {
    }

    public function getVersion(string $path): string
    {
        $filePath = parse_url($path, PHP_URL_PATH);
        if (!is_string($filePath) || !preg_match('/\.(css|js)$/i', $filePath)) {
            return '';
        }

        $file = $this->publicDir.'/'.ltrim($filePath, '/');

        return is_file($file) ? (hash_file('sha256', $file) ?: '') : '';
    }

    public function applyVersion(string $path): string
    {
        $version = $this->getVersion($path);
        if ('' === $version) {
            return $path;
        }

        [$url, $fragment] = array_pad(explode('#', $path, 2), 2, null);

        return $url.(str_contains($url, '?') ? '&' : '?').'v='.$version.(null !== $fragment ? '#'.$fragment : '');
    }
}
