<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Beneficiaries: " . \App\Models\Beneficiary::count() . PHP_EOL;
echo "AssistanceLogs: " . \App\Models\AssistanceLog::count() . PHP_EOL;
echo "Total Amount: " . \App\Models\AssistanceLog::sum('amount') . PHP_EOL;
