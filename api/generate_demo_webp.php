<?php
// Simple generator: writes small demo WebP files to images/ directory.
// Run on your host: php api/generate_demo_webp.php

$images = [
    'engine.webp' => 'UklGRiIAAABXRUJQVlA4TAYAAAAvAAAAAAfQ//73v/+BiOh/AAA=',
    'brake.webp'  => 'UklGRiIAAABXRUJQVlA4TAYAAAAvAAAAAAfQ//73v/+BiOh/AAA=',
    'battery.webp'=> 'UklGRiIAAABXRUJQVlA4TAYAAAAvAAAAAAfQ//73v/+BiOh/AAA=',
    'service.webp'=> 'UklGRiIAAABXRUJQVlA4TAYAAAAvAAAAAAfQ//73v/+BiOh/AAA=',
];

$dir = __DIR__ . '/../images';
if (!is_dir($dir)) {
    if (!mkdir($dir, 0755, true)) {
        echo "Failed to create images directory: $dir\n";
        exit(1);
    }
}

foreach ($images as $name => $b64) {
    $path = $dir . '/' . $name;
    $data = base64_decode($b64);
    if ($data === false) {
        echo "Failed to decode base64 for $name\n";
        continue;
    }
    if (file_put_contents($path, $data) === false) {
        echo "Failed to write $path\n";
    } else {
        echo "Wrote $path (" . strlen($data) . " bytes)\n";
    }
}

echo "Done.\n";
