<?php
/**
 * Analyse controllers to map (controller method -> FormRequest class).
 * Output: storage/app/request_map.json
 */
$root = __DIR__;
$controllers = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator("$root/app/Http/Controllers", RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
);

$map = [];
foreach ($controllers as $file) {
    if ($file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    $content = file_get_contents($path);
    // Extract imports: use App\Http\Requests\X\YRequest;
    preg_match_all("/use App\\\\Http\\\\Requests\\\\([^;]+);/", $content, $imports);
    $imports = array_unique($imports[1]);
    $shortToFull = [];
    foreach ($imports as $imp) {
        $parts = explode('\\', $imp);
        $short = end($parts);
        $shortToFull[$short] = 'App\\Http\\Requests\\' . $imp;
    }
    // Extract class name
    if (!preg_match("/class\\s+(\\w+)/", $content, $mClass)) continue;
    $className = $mClass[1];
    // Tokenize to find method signatures with Request type hints
    $tokens = token_get_all($content);
    $currentMethod = null;
    for ($i = 0; $i < count($tokens); $i++) {
        $t = $tokens[$i];
        if (!is_array($t)) continue;
        if ($t[0] === T_FUNCTION && isset($tokens[$i+2]) && is_array($tokens[$i+2]) && $tokens[$i+2][0] === T_STRING) {
            $currentMethod = $tokens[$i+2][1];
        }
        if ($currentMethod && $t[0] === T_STRING) {
            $fqcn = $t[1];
            if (isset($shortToFull[$fqcn])) {
                $key = "$className@$currentMethod";
                $map[$key] = $shortToFull[$fqcn];
                $currentMethod = null; // one request per method typically
            }
        }
    }
}
ksort($map);
file_put_contents("$root/storage/app/request_map.json", json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Mapped " . count($map) . " controller methods to FormRequests.\n";
