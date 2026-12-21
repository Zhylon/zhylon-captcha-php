<?php

// Router for PHP's built-in server: answers with the request it received.
header('Content-Type: application/json');

echo json_encode([
    'method'       => $_SERVER['REQUEST_METHOD'],
    'uri'          => $_SERVER['REQUEST_URI'],
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? null,
    'origin'       => $_SERVER['HTTP_ORIGIN'] ?? null,
    'user_agent'   => $_SERVER['HTTP_USER_AGENT'] ?? null,
    'json'         => json_decode(file_get_contents('php://input'), true),
]);
