<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$controller = new App\Http\Controllers\RecommendationController();
$result = $controller->getRecommendations('ekonomi');

echo json_encode($result, JSON_PRETTY_PRINT);
