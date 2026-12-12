<?php
declare(strict_types=1);
namespace App\Repository;
use App\Domain\Paginacao;

interface LeitorRepository
{
    /** @return array{0: array, 1: int} itens e total */
    public function listar(Paginacao $paginacao): array;
    public function buscarPorId(int $id): ?array;
    public function buscarPorCpf(string $cpf): ?array;
    public function buscarPorEmail(string $email): ?array;
    public function exportar(string $busca): array;
    public function criar(array $dados): array;
    public function atualizar(int $id, array $dados): array;
    public function excluir(int $id): void;
    public function contarEmprestimos(int $leitorId): int;
}
