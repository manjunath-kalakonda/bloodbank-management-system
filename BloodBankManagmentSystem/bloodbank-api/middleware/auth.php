<?php
require_once __DIR__ . '/../config/jwt.php';
require_once __DIR__ . '/../utils/Response.php';

function requireAuth(): array {
    $headers = getallheaders();
    
    if (!isset($headers['Authorization'])) {
        Response::unauthorized();
    }

    $token = str_replace('Bearer ', '', $headers['Authorization']);

    $decoded = JWT::decode($token);

    if (!$decoded) {
        Response::unauthorized();
    }

    return $decoded;
}

function requireRole(string $role): array {
    $user = requireAuth();

    if ($user['role'] !== $role) {
        Response::json(['status' => 'error', 'message' => 'Access denied'], 403);
    }

    return $user;
}