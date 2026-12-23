<?php

use Symfony\Component\Process\Process;

it('registers CSV import commands when the application boots for a web request', function () {
    $script = <<<'PHP'
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();
    echo json_encode([
        'console' => $app->runningInConsole(),
        'commands' => array_keys(Illuminate\Support\Facades\Artisan::all()),
    ]);
    PHP;

    $process = new Process([PHP_BINARY, '-r', $script], base_path(), [
        'APP_RUNNING_IN_CONSOLE' => 'false',
        'APP_ENV' => 'testing',
    ]);
    $process->mustRun();
    $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

    expect($result['console'])->toBeFalse()
        ->and($result['commands'])->toContain(
            'vehicles:import', 'properties:import', 'households:import', 'occupancy:import', 'hoa-rules:import',
        );
});
