<?php
declare(strict_types=1);
namespace App\Domain;

final class ValidationResult
{
    public function __construct(
        public readonly array $dados,
        public readonly array $erros,
    ) {}

    public function valido(): bool
    {
        return $this->erros === [];
    }
}
