<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;

final class EstatisticasRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function resumo(): array
    {
        $sql = <<<'SQL'
            SELECT
                (SELECT COUNT(*) FROM leitores) AS total_leitores,
                (SELECT COUNT(*) FROM emprestimos) AS total_emprestimos,
                (SELECT COUNT(*) FROM emprestimos WHERE status = 'emprestado') AS emprestimos_ativos,
                (SELECT COUNT(*) FROM emprestimos WHERE status = 'devolvido') AS emprestimos_devolvidos,
                (SELECT COUNT(*) FROM emprestimos WHERE status = 'cancelado') AS emprestimos_cancelados,
                (SELECT COUNT(*) FROM emprestimos
                  WHERE status = 'emprestado' AND data_devolucao_prevista < CURRENT_DATE) AS emprestimos_atrasados,
                (SELECT COUNT(*) FROM emprestimos
                  WHERE status = 'emprestado'
                    AND data_devolucao_prevista BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '7 days') AS vencendo_em_7_dias,
                (SELECT COUNT(DISTINCT leitor_id) FROM emprestimos WHERE status = 'emprestado') AS leitores_com_emprestimo_ativo
            SQL;
        $linha = $this->pdo->query($sql)->fetch();
        return array_map('intval', $linha);
    }
}
