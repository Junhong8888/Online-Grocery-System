<?php
session_start();

// Load Gregwar Captcha library files (Interfaces first, then classes)
$captchaDir = __DIR__ . '/libs/Captcha/src/Gregwar/Captcha';
foreach (glob($captchaDir . '/*Interface.php') as $file) {
    require_once $file;
}
foreach (glob($captchaDir . '/*.php') as $file) {
    require_once $file;
}

use Gregwar\Captcha\CaptchaBuilder;

$builder = new CaptchaBuilder();
$builder->build(150, 45);

$_SESSION['captcha_phrase'] = $builder->getPhrase();

header('Content-type: image/jpeg');
$builder->output();