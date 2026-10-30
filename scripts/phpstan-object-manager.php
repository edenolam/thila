<?php

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// Analysis always uses isolated test settings, never production credentials.
putenv('APP_ENV=test');
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
putenv('DATABASE_URL=sqlite:///%kernel.project_dir%/var/test.db');
$_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///%kernel.project_dir%/var/test.db';
(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

$kernel = new Kernel('test', true);
$kernel->boot();

return $kernel->getContainer()->get('doctrine')->getManager();
