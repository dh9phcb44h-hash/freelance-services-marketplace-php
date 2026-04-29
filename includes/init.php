<?php

// includes/init.php
// initialization session, config includes

// start session safely only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// mbstring fallback for older servers
if (!function_exists('mb_strlen')) {
    function mb_strlen($string, $encoding = null)
    {
        return strlen($string);
    }
}
if (!function_exists('mb_strimwidth')) {
    function mb_strimwidth($string, $start, $width, $trimmarker = '', $encoding = null)
    {
        $slice = substr($string, $start, $width);
        return (strlen($string) > $width) ? ($slice . $trimmarker) : $slice;
    }
}

// database connection (PDO)
require_once __DIR__ . '/../config/db.php.inc';
