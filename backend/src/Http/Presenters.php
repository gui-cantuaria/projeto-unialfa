<?php
declare(strict_types=1);
namespace App\Http;

final class Presenters
{
    public static function leitor(array $linha): array
    {
        return [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'cpf' => $linha['cpf'],
            'data_nascimento' => substr((string) $linha['data_nascimento'], 0, 10),
            'telefone' => $linha['telefone'],
            'email' => $linha['email'],
            'cidade' => $linha['cidade'],
            'criado_em' => $linha['criado_em'] ?? null,
            'atualizado_em' => $linha['atualizado_em'] ?? null,
        ];
    }

    public static function emprestimo(array $linha): array
    {
        return [
            'id' => (int) $linha['id'],
            'leitor_id' => (int) $linha['leitor_id'],
            'leitor_nome' => $linha['leitor_nome'] ?? null,
            'titulo' => $linha['titulo'],
            'autor' => $linha['autor'],
            'data_retirada' => substr((string) $linha['data_retirada'], 0, 10),
            'data_devolucao_prevista' => substr((string) $linha['data_devolucao_prevista'], 0, 10),
            'status' => $linha['status'],
            'observacoes' => $linha['observacoes'],
            'data_devolucao_real' => isset($linha['data_devolucao_real']) && $linha['data_devolucao_real'] !== null
                ? substr((string) $linha['data_devolucao_real'], 0, 10) : null,
            'atrasado' => $linha['status'] === 'emprestado'
                && substr((string) $linha['data_devolucao_prevista'], 0, 10) < date('Y-m-d'),
            'criado_em' => $linha['criado_em'] ?? null,
            'atualizado_em' => $linha['atualizado_em'] ?? null,
        ];
    }
}
