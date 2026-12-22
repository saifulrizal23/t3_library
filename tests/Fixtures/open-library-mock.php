<?php

/**
 * Server tiruan Open Library untuk menguji gangguan yang tidak pantas dipicu di layanan asli.
 *
 * Jalankan: php -S 127.0.0.1:8099 tests/Fixtures/open-library-mock.php
 * Kata kunci: uji-429 (selalu 429), uji-pulih (429 dua kali lalu berhasil), uji-500, uji-timeout.
 */
$keyword = $_GET['q'] ?? '';
$counterFile = sys_get_temp_dir().'/open-library-mock-counter';
header('Content-Type: application/json');

if ($keyword === 'uji-timeout') {
    sleep(5);
}

if ($keyword === 'uji-500') {
    http_response_code(500);
    exit('{"error":"Internal Server Error"}');
}

$hits = is_file($counterFile) ? (int) file_get_contents($counterFile) : 0;

if ($keyword === 'uji-429' || ($keyword === 'uji-pulih' && $hits < 2)) {
    file_put_contents($counterFile, $keyword === 'uji-pulih' ? $hits + 1 : $hits);
    http_response_code(429);
    header('Retry-After: 1');
    exit('{"error":"Too Many Requests"}');
}

@unlink($counterFile);
echo json_encode(['docs' => [
    ['key' => '/works/OL999999901W', 'title' => 'Buku Tiruan', 'author_name' => ['Penulis Uji'], 'first_publish_year' => 2020],
]]);
