<?php

$slug = $_GET['user'] ?? '';

if ($slug === '') {
    header('Location: /profile', true, 302);
    exit;
}

if (!is_string($slug) || !preg_match('/\A[\p{L}\p{N}_-]{1,255}\z/u', $slug)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Profil nicht gefunden.');
}

// Craft löst dieselbe Detailseite auch über /profile/{slug} auf.
$_GET['p'] = 'profile/' . $slug;
require __DIR__ . '/index.php';
