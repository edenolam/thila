<?php

$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__.'/src', __DIR__.'/tests', __DIR__.'/config', __DIR__.'/public', __DIR__.'/scripts'])
    ->append([__FILE__, __DIR__.'/bin/console'])
    ->notPath('reference.php')
;

return (new PhpCsFixer\Config())
    ->setCacheFile(__DIR__.'/var/php-cs-fixer.cache')
    ->setRules([
        '@Symfony' => true,
    ])
    ->setFinder($finder)
;
