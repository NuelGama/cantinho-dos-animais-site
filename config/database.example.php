<?php
return [
    'host' => getenv('CANTINHO_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('CANTINHO_DB_PORT') ?: '3306',
    'database' => getenv('CANTINHO_DB_NAME') ?: 'cantinho_animais',
    'username' => getenv('CANTINHO_DB_USER') ?: '',
    'password' => getenv('CANTINHO_DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
];
