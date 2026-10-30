<?php

namespace App\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class EditorialExtension extends AbstractExtension
{
    public function __construct(#[Autowire(service: 'html_sanitizer.sanitizer.app.article_sanitizer')] private HtmlSanitizerInterface $sanitizer)
    {
    }

    public function getFilters(): array
    {
        return [new TwigFilter('editorial_html', $this->render(...), ['is_safe' => ['html']])];
    }

    public function render(string $html, int $minimumHeading = 2): string
    {
        $safe = $this->sanitizer->sanitize($html);

        // Le titre de page conserve son niveau, même si l’éditeur produit un h1.
        return preg_replace_callback('~<(/?)h([1-6])(\s[^>]*)?>~i', static fn (array $match) => '<'.$match[1].'h'.max((int) $match[2], min(6, max(2, $minimumHeading))).($match[3] ?? '').'>', $safe);
    }
}
