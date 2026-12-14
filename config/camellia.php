<?php

return [
    // Kunci induk 32 byte, ditulis base64 di .env.
    // Buat dengan: php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
    'key' => (string) base64_decode((string) env('CAMELLIA_KEY', ''), true),
];
