<?php
declare(strict_types=1);
namespace App\Config;

final class Config
{
    public function __construct(
        public readonly string $dbHost,
        public readonly string $dbPort,
        public readonly string $dbName,
        public readonly string $dbUser,
        public readonly string $dbPassword,
        public readonly array $corsOrigins,
    ) {}

    public static function fromEnv(): self
    {
        $origins = getenv('CORS_ALLOWED_ORIGINS') ?: 'http://localhost:8080,http://127.0.0.1:8080';
        return new self(
            getenv('DB_HOST') ?: 'db',
            getenv('DB_PORT') ?: '5432',
            getenv('DB_NAME') ?: 'biblioteca',
            getenv('DB_USER') ?: 'biblioteca',
            getenv('DB_PASSWORD') ?: 'biblioteca',
            array_values(array_filter(array_map('trim', explode(',', $origins)))),
        );
    }
}
