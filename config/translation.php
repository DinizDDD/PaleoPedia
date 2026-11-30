<?php
$key = trim((string) getenv('PALEOPEDIA_DEEPL_KEY'));
$host = getenv('PALEOPEDIA_DEEPL_HOST');
if (!in_array($host, ['api-free.deepl.com', 'api.deepl.com'], true)) {
    $host = str_ends_with($key, ':fx') ? 'api-free.deepl.com' : 'api.deepl.com';
}
return [
    'key' => $key,
    'host' => $host,
    'target' => 'EN-US',
    'max_seconds' => 12,
    'max_batches' => 4,
];
