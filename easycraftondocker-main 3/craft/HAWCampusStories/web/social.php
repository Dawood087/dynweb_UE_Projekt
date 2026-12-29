<?php

$filters = [];
foreach (['user', 'tag', 'q', 'ort'] as $name) {
    $value = $_GET[$name] ?? null;
    if (is_string($value) && $value !== '') {
        $filters[$name] = $value;
    }
}

$target = '/feed';
if ($filters !== []) {
    $target .= '?' . http_build_query($filters, '', '&', PHP_QUERY_RFC3986);
}

header('Location: ' . $target, true, 302);
exit;
