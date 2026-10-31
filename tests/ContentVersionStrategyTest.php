<?php

namespace App\Tests;

use App\Asset\ContentVersionStrategy;
use PHPUnit\Framework\TestCase;

final class ContentVersionStrategyTest extends TestCase
{
    public function testAssetUrlChangesWhenFileContentChanges(): void
    {
        $directory = sys_get_temp_dir().'/thila-assets-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $file = $directory.'/site.js';

        try {
            $strategy = new ContentVersionStrategy($directory);
            file_put_contents($file, 'const version = 1;');
            $first = $strategy->applyVersion('/site.js');
            self::assertSame('/site.js?v='.hash('sha256', 'const version = 1;'), $first);
            self::assertSame($first, $strategy->applyVersion('/site.js'));

            file_put_contents($file, 'const version = 2;');
            self::assertNotSame($first, $strategy->applyVersion('/site.js'));
            self::assertSame('/site.js?existing=1&v='.hash('sha256', 'const version = 2;').'#section', $strategy->applyVersion('/site.js?existing=1#section'));
            self::assertSame('/missing.css', $strategy->applyVersion('/missing.css'));
            self::assertSame('/portrait.jpg', $strategy->applyVersion('/portrait.jpg'));
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
