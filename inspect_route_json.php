<?php
$routes = json_decode(file_get_contents('storage/app/routes.json'), true);
$api = array_filter($routes, fn($r) => str_starts_with($r['uri'], 'api/'));
echo "Keys: " . implode(', ', array_keys($api[0] ?? [])) . "\n";
echo "\nFirst 5 routes:\n";
foreach (array_slice($api, 0, 5) as $r) {
    echo $r['method'] . " | " . $r['uri'] . " | action: " . ($r['action'] ?? 'N/A') . " | middleware: " . json_encode($r['middleware'] ?? []) . "\n";
}
