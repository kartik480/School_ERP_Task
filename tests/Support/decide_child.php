<?php

// Test helper: runs one decision in its own process (own DB connection). Usage: <principalId> <requestId> <APPROVED|REJECTED>
use App\Enums\CorrectionStatus;
use App\Models\User;
use App\Services\CorrectionDecisionService;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $app->make(CorrectionDecisionService::class)->decide(User::findOrFail($argv[1]), (int) $argv[2], CorrectionStatus::from($argv[3]));
    echo 'DECIDED';
} catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
    echo $e->getStatusCode().' '.$e->getMessage();
} catch (Throwable $e) {
    echo 'ERROR '.get_class($e).': '.$e->getMessage();
}
