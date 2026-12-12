<?php
declare(strict_types=1);
namespace App\Http;

final class Cors
{
    public function __construct(private readonly array $origensPermitidas) {}

    public function aplicar(?string $origem): void
    {
        if ($origem !== null && in_array($origem, $this->origensPermitidas, true)) {
            header("Access-Control-Allow-Origin: {$origem}");
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type');
        }
    }
}
