<?php
declare(strict_types=1);
namespace App\Domain;
use App\Exception\HttpException;

final class Paginacao
{
    public function __construct(
        public readonly int $pagina,
        public readonly int $porPagina,
        public readonly string $busca,
        public readonly string $ordenar = '',
        public readonly string $direcao = 'asc',
    ) {}

    public static function daQuery(array $query): self
    {
        $pagina = filter_var($query['pagina'] ?? 1, FILTER_VALIDATE_INT);
        $porPagina = filter_var($query['por_pagina'] ?? 10, FILTER_VALIDATE_INT);
        $busca = trim((string) ($query['busca'] ?? ''));
        if ($pagina === false || $pagina < 1 || $porPagina === false || $porPagina < 1 || $porPagina > 100 || mb_strlen($busca) > 60) {
            throw new HttpException(400, 'invalid_query', 'Parâmetros de listagem inválidos. pagina >= 1, por_pagina entre 1 e 100 e busca com até 60 caracteres.');
        }
        $ordenar = trim((string) ($query['ordenar'] ?? ''));
        $direcao = strtolower(trim((string) ($query['direcao'] ?? 'asc')));
        if (!in_array($direcao, ['asc', 'desc'], true) || preg_match('/^[a-z_]*$/', $ordenar) !== 1) {
            throw new HttpException(400, 'invalid_query', 'Parâmetros de ordenação inválidos.');
        }
        return new self($pagina, $porPagina, $busca, $ordenar, $direcao);
    }

    public function deslocamento(): int
    {
        return ($this->pagina - 1) * $this->porPagina;
    }

    public function meta(int $total): array
    {
        return [
            'total' => $total,
            'pagina' => $this->pagina,
            'por_pagina' => $this->porPagina,
            'total_paginas' => max(1, (int) ceil($total / $this->porPagina)),
        ];
    }
}
