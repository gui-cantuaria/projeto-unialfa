<?php
declare(strict_types=1);
namespace App\Repository;
use App\Domain\Paginacao;

interface EmprestimoRepository
{
    /** @return array{0: array, 1: int} itens e total */
    public function listar(Paginacao $paginacao, ?int $leitorId, ?string $status): array;
    public function buscarPorId(int $id): ?array;
    public function criar(array $dados): array;
    public function atualizar(int $id, array $dados): array;
    public function excluir(int $id): void;
    public function existeAtivoDoTitulo(int $leitorId, string $titulo, ?int $ignorarId): bool;
    public function exportar(string $busca, ?int $leitorId, ?string $status): array;
}
