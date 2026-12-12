<?php
declare(strict_types=1);
use App\Domain\Paginacao;
use App\Repository\EmprestimoRepository;
use App\Repository\LeitorRepository;

final class LeitoresEmMemoria implements LeitorRepository
{
    public array $itens = [];
    private int $proximoId = 1;
    public function listar(Paginacao $p): array
    {
        $filtrados = array_values(array_filter($this->itens, static fn (array $i): bool =>
            $p->busca === '' || str_contains(mb_strtolower($i['nome']), mb_strtolower($p->busca)) || str_contains($i['cpf'], preg_replace('/\D+/', '', $p->busca))));
        return [array_slice($filtrados, $p->deslocamento(), $p->porPagina), count($filtrados)];
    }
    public function buscarPorId(int $id): ?array { return $this->itens[$id] ?? null; }
    public function buscarPorCpf(string $cpf): ?array
    {
        foreach ($this->itens as $item) {
            if ($item['cpf'] === $cpf) return $item;
        }
        return null;
    }
    public function criar(array $dados): array
    {
        $item = [...$dados, 'id' => $this->proximoId++, 'criado_em' => '2026-01-01', 'atualizado_em' => '2026-01-01'];
        $this->itens[$item['id']] = $item;
        return $item;
    }
    public function atualizar(int $id, array $dados): array
    {
        $this->itens[$id] = [...$this->itens[$id], ...$dados];
        return $this->itens[$id];
    }
    public function excluir(int $id): void { unset($this->itens[$id]); }
    public function contarEmprestimos(int $leitorId): int { return $GLOBALS['emprestimosDoLeitor'][$leitorId] ?? 0; }
    public function buscarPorEmail(string $email): ?array
    {
        foreach ($this->itens as $item) {
            if (($item['email'] ?? null) === $email) return $item;
        }
        return null;
    }
    public function exportar(string $busca): array { return $this->listar(new Paginacao(1, 100, $busca))[0]; }
}

final class EmprestimosEmMemoria implements EmprestimoRepository
{
    public array $itens = [];
    private int $proximoId = 1;
    public function listar(Paginacao $p, ?int $leitorId, ?string $status): array
    {
        $filtrados = array_values(array_filter($this->itens, static fn (array $i): bool =>
            ($leitorId === null || $i['leitor_id'] === $leitorId)
            && ($status === null || $i['status'] === $status)
            && ($p->busca === '' || str_contains(mb_strtolower($i['titulo']), mb_strtolower($p->busca)))));
        return [array_slice($filtrados, $p->deslocamento(), $p->porPagina), count($filtrados)];
    }
    public function buscarPorId(int $id): ?array { return $this->itens[$id] ?? null; }
    public function criar(array $dados): array
    {
        $item = [...$dados, 'id' => $this->proximoId++, 'leitor_nome' => 'Leitor Teste', 'criado_em' => '2026-01-01', 'atualizado_em' => '2026-01-01'];
        $this->itens[$item['id']] = $item;
        $GLOBALS['emprestimosDoLeitor'][$dados['leitor_id']] = ($GLOBALS['emprestimosDoLeitor'][$dados['leitor_id']] ?? 0) + 1;
        return $item;
    }
    public function atualizar(int $id, array $dados): array
    {
        $this->itens[$id] = [...$this->itens[$id], ...$dados];
        return $this->itens[$id];
    }
    public function excluir(int $id): void { unset($this->itens[$id]); }
    public function exportar(string $busca, ?int $leitorId, ?string $status): array
    {
        return $this->listar(new Paginacao(1, 100, $busca), $leitorId, $status)[0];
    }
    public function existeAtivoDoTitulo(int $leitorId, string $titulo, ?int $ignorarId): bool
    {
        foreach ($this->itens as $item) {
            if ($item['leitor_id'] === $leitorId && $item['status'] === 'emprestado'
                && mb_strtolower($item['titulo']) === mb_strtolower($titulo) && $item['id'] !== $ignorarId) {
                return true;
            }
        }
        return false;
    }
}
