<?php
// Decode all .b64 files in images/ into .webp files.
// Run: php api/write_images_from_b64.php
$dir = __DIR__ . '/../images';
$files = glob($dir . '/*.b64');
if (!$files) {
    echo "No .b64 files found in $dir\n";
    exit(0);
}
foreach ($files as $f) {
    $b64 = file_get_contents($f);
    if ($b64 === false) { echo "Failed reading $f\n"; continue; }
    $data = base64_decode($b64);
    if ($data === false) { echo "Failed decoding $f\n"; continue; }
    $out = preg_replace('/\.b64$/', '', $f);
    if (file_put_contents($out, $data) === false) {
        echo "Failed writing $out\n";
    } else {
        echo "Wrote $out (" . strlen($data) . " bytes)\n";
    }
}
echo "Done.\n";
