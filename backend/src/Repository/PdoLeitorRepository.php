<?php
declare(strict_types=1);
namespace App\Repository;
use App\Domain\Paginacao;
use PDO;

final class PdoLeitorRepository implements LeitorRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listar(Paginacao $p): array
    {
        $where = '';
        $params = [];
        if ($p->busca !== '') {
            $where = "WHERE unaccent(lower(nome)) LIKE unaccent(lower(:busca)) ESCAPE '\\'
                      OR cpf LIKE :cpf ESCAPE '\\'";
            $termo = '%' . addcslashes($p->busca, '%_\\') . '%';
            $params = ['busca' => $termo, 'cpf' => '%' . preg_replace('/\D+/', '', $p->busca) . '%'];
            if (preg_replace('/\D+/', '', $p->busca) === '') {
                $params['cpf'] = '%sem-digitos%';
            }
        }
        $totalStmt = $this->pdo->prepare("SELECT COUNT(*) FROM leitores {$where}");
        $totalStmt->execute($params);
        $total = (int) $totalStmt->fetchColumn();

        $ordenacao = ['nome' => 'nome', 'cidade' => 'cidade', 'criado_em' => 'criado_em'][$p->ordenar] ?? 'nome';
        $direcao = $p->direcao === 'desc' ? 'DESC' : 'ASC';
        $stmt = $this->pdo->prepare(
            "SELECT * FROM leitores {$where} ORDER BY {$ordenacao} {$direcao}, id LIMIT :limite OFFSET :deslocamento"
        );
        foreach ($params as $chave => $valor) {
            $stmt->bindValue(':' . $chave, $valor);
        }
        $stmt->bindValue(':limite', $p->porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':deslocamento', $p->deslocamento(), PDO::PARAM_INT);
        $stmt->execute();
        return [$stmt->fetchAll(), $total];
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM leitores WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $linha = $stmt->fetch();
        return $linha === false ? null : $linha;
    }

    public function buscarPorCpf(string $cpf): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM leitores WHERE cpf = :cpf');
        $stmt->execute(['cpf' => $cpf]);
        $linha = $stmt->fetch();
        return $linha === false ? null : $linha;
    }

    public function criar(array $d): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO leitores (nome, cpf, data_nascimento, telefone, email, cidade)
             VALUES (:nome, :cpf, :data_nascimento, :telefone, :email, :cidade) RETURNING *'
        );
        $stmt->execute($d);
        return $stmt->fetch();
    }

    public function atualizar(int $id, array $d): array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE leitores SET nome = :nome, cpf = :cpf, data_nascimento = :data_nascimento,
             telefone = :telefone, email = :email, cidade = :cidade, atualizado_em = now()
             WHERE id = :id RETURNING *'
        );
        $stmt->execute([...$d, 'id' => $id]);
        return $stmt->fetch();
    }

    public function excluir(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM leitores WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function contarEmprestimos(int $leitorId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE leitor_id = :id');
        $stmt->execute(['id' => $leitorId]);
        return (int) $stmt->fetchColumn();
    }

    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM leitores WHERE lower(email) = lower(:email)');
        $stmt->execute(['email' => $email]);
        $linha = $stmt->fetch();
        return $linha === false ? null : $linha;
    }

    public function exportar(string $busca): array
    {
        [$itens] = $this->listar(new Paginacao(1, 100, $busca));
        // Exportacao limitada a 1000 registros, em paginas de 100.
        $todos = $itens;
        for ($pagina = 2; count($todos) < 1000; $pagina++) {
            [$mais, $total] = $this->listar(new Paginacao($pagina, 100, $busca));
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
