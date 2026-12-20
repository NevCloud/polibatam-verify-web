<?php

// Aplikasi lab Minggu 11: memakai framework Laravel dari vendor proyek, terpisah dari aplikasi utama.
use Illuminate\Foundation\Application;

$vendor = dirname(__DIR__, 5).'/vendor';
$loader = require $vendor.'/autoload.php';
$loader->addPsr4('Lab\\', dirname(__DIR__).'/app');
require_once dirname(__DIR__).'/app/LabController.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php')
    ->withMiddleware(function ($middleware) {})
    ->withExceptions(function ($exceptions) {})
    ->create();
