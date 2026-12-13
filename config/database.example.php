<?php
return [
    'host' => getenv('PET_VIDA_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('PET_VIDA_DB_PORT') ?: '3306',
    'database' => getenv('PET_VIDA_DB_NAME') ?: 'pet_vida',
    'username' => getenv('PET_VIDA_DB_USER') ?: '',
    'password' => getenv('PET_VIDA_DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
];
