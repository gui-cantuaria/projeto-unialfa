<?php
declare(strict_types=1);
namespace App\Repository;
use App\Domain\Paginacao;
use PDO;

final class PdoEmprestimoRepository implements EmprestimoRepository
{
    private const SELECT = 'SELECT e.*, l.nome AS leitor_nome FROM emprestimos e
                            JOIN leitores l ON l.id = e.leitor_id';

    public function __construct(private readonly PDO $pdo) {}

    public function listar(Paginacao $p, ?int $leitorId, ?string $status): array
    {
        $condicoes = [];
        $params = [];
        if ($leitorId !== null) {
            $condicoes[] = 'e.leitor_id = :leitor_id';
            $params['leitor_id'] = $leitorId;
        }
        if ($status !== null) {
            $condicoes[] = 'e.status = :status';
            $params['status'] = $status;
        }
        if ($p->busca !== '') {
            $condicoes[] = "(unaccent(lower(e.titulo)) LIKE unaccent(lower(:busca1)) ESCAPE '\\'
                             OR unaccent(lower(e.autor)) LIKE unaccent(lower(:busca2)) ESCAPE '\\'
                             OR unaccent(lower(l.nome)) LIKE unaccent(lower(:busca3)) ESCAPE '\\')";
            $termo = '%' . addcslashes($p->busca, '%_\\') . '%';
            $params['busca1'] = $termo;
            $params['busca2'] = $termo;
            $params['busca3'] = $termo;
        }
        $where = $condicoes === [] ? '' : 'WHERE ' . implode(' AND ', $condicoes);

        $totalStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM emprestimos e JOIN leitores l ON l.id = e.leitor_id {$where}"
        );
        $totalStmt->execute($params);
        $total = (int) $totalStmt->fetchColumn();

        $ordenacao = [
            'devolucao' => 'e.data_devolucao_prevista',
            'retirada' => 'e.data_retirada',
            'titulo' => 'e.titulo',
            'criado_em' => 'e.criado_em',
        ][$p->ordenar] ?? 'e.data_devolucao_prevista';
        $direcao = $p->direcao === 'desc' ? 'DESC' : 'ASC';
        $stmt = $this->pdo->prepare(
            self::SELECT . " {$where} ORDER BY {$ordenacao} {$direcao}, e.id LIMIT :limite OFFSET :deslocamento"
        );
        foreach ($params as $chave => $valor) {
            $stmt->bindValue(':' . $chave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limite', $p->porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':deslocamento', $p->deslocamento(), PDO::PARAM_INT);
        $stmt->execute();
        return [$stmt->fetchAll(), $total];
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE e.id = :id');
        $stmt->execute(['id' => $id]);
        $linha = $stmt->fetch();
        return $linha === false ? null : $linha;
    }

    public function criar(array $d): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO emprestimos (leitor_id, titulo, autor, data_retirada, data_devolucao_prevista, status, observacoes, data_devolucao_real)
             VALUES (:leitor_id, :titulo, :autor, :data_retirada, :data_devolucao_prevista, :status, :observacoes, :data_devolucao_real)
             RETURNING id'
        );
        $stmt->execute($d);
        return $this->buscarPorId((int) $stmt->fetchColumn());
    }

    public function atualizar(int $id, array $d): array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE emprestimos SET leitor_id = :leitor_id, titulo = :titulo, autor = :autor,
             data_retirada = :data_retirada, data_devolucao_prevista = :data_devolucao_prevista,
             status = :status, observacoes = :observacoes, data_devolucao_real = :data_devolucao_real, atualizado_em = now() WHERE id = :id'
        );
        $stmt->execute([...$d, 'id' => $id]);
        return $this->buscarPorId($id);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM emprestimos WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function existeAtivoDoTitulo(int $leitorId, string $titulo, ?int $ignorarId): bool
    {
        $sql = "SELECT COUNT(*) FROM emprestimos
                WHERE leitor_id = :leitor_id AND status = 'emprestado'
                  AND unaccent(lower(titulo)) = unaccent(lower(:titulo))";
        if ($ignorarId !== null) {
            $sql .= ' AND id <> :ignorar_id';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':leitor_id', $leitorId, PDO::PARAM_INT);
        $stmt->bindValue(':titulo', $titulo);
        if ($ignorarId !== null) {
            $stmt->bindValue(':ignorar_id', $ignorarId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn() > 0;
    }

    public function exportar(string $busca, ?int $leitorId, ?string $status): array
    {
        $todos = [];
        for ($pagina = 1; count($todos) < 1000; $pagina++) {
            [$mais, $total] = $this->listar(new Paginacao($pagina, 100, $busca), $leitorId, $status);
            if ($mais === []) {
                break;
            }
            $todos = [...$todos, ...$mais];
            if (count($todos) >= $total) {
                break;
            }
        }
        return array_slice($todos, 0, 1000);
    }
}
