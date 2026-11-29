<?php
$routes = json_decode(file_get_contents('storage/app/routes.json'), true);
$api = array_filter($routes, fn($r) => str_starts_with($r['uri'], 'api/'));
echo "Total routes: " . count($routes) . PHP_EOL;
echo "API routes: " . count($api) . PHP_EOL;
foreach ($api as $r) {
    echo $r['method'] . " " . $r['uri'] . PHP_EOL;
}
