<?php

if (!function_exists('h')) {
    function h($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

function redirect($location, $statusCode = 302) {
    header('Location: ' . $location, true, $statusCode);
    exit;
}
