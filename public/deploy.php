<?php
header('Content-Type: text/plain');

// Security key protection
if (!isset($_GET['key']) || $_GET['key'] !== 'smartclean') {
    http_response_code(403);
    echo "Access denied. Invalid deployment key.";
    exit;
}

echo "=== DEPLOYING LATEST API CHANGES ===\n\n";

// Execute git pull and laravel cache commands
$commands = [
    'git pull origin main 2>&1',
    'php artisan route:clear 2>&1',
    'php artisan config:clear 2>&1',
    'php artisan cache:clear 2>&1',
];

foreach ($commands as $cmd) {
    echo "Running: $cmd\n";
    $output = shell_exec($cmd);
    echo $output . "\n";
    echo str_repeat('-', 40) . "\n";
}

echo "=== DEPLOYMENT FINISHED ===\n";
