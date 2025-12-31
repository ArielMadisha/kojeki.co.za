<?php
// Minimal autoloader for the included lightweight PHPMailer shim.
spl_autoload_register(function($class){
    $prefix = 'PHPMailer\\PHPMailer\\';
    if (strpos($class, $prefix) !== 0) return;
    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/phpmailer/phpmailer/src/' . $relative . '.php';
    if (file_exists($path)) require $path;
});

// Return true to indicate autoload available
return true;
