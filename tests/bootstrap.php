<?php

require __DIR__ . '/../vendor/autoload.php';

// Two classes of the framework print a notice when PHP 8.1 or newer loads them, because their methods
// have no return types. The notices come from the framework's files. They are loaded here once without
// these notices, as PHPUnit takes any output of a test in its own process for an error. Notices from
// this bundle and from everything else are reported as before.
set_error_handler(
    function ($level, $message, $file) {
        return strpos(str_replace('\\', '/', $file), '/Component/HttpFoundation/') !== false;
    },
    E_DEPRECATED
);
class_exists(Symfony\Component\HttpFoundation\HeaderBag::class);
class_exists(Symfony\Component\HttpFoundation\ResponseHeaderBag::class);
restore_error_handler();
