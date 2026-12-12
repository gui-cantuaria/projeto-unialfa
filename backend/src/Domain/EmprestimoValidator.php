<?php
declare(strict_types=1);
namespace App\Domain;
use DateTimeImmutable;

final class EmprestimoValidator
{
    public const STATUS = ['emprestado', 'devolvido', 'cancelado'];

    public function validar(array $entrada): ValidationResult
    {
        $erros = [];
        $leitorId = filter_var($entrada['leitor_id'] ?? null, FILTER_VALIDATE_INT);
        $titulo = trim((string) ($entrada['titulo'] ?? ''));
        $autor = trim((string) ($entrada['autor'] ?? ''));
        $retirada = trim((string) ($entrada['data_retirada'] ?? ''));
        $devolucao = trim((string) ($entrada['data_devolucao_prevista'] ?? ''));
        $status = trim((string) ($entrada['status'] ?? 'emprestado'));
        $observacoes = trim((string) ($entrada['observacoes'] ?? ''));
        $devolucaoReal = trim((string) ($entrada['data_devolucao_real'] ?? ''));

        if ($leitorId === false || $leitorId < 1) {
            $erros['leitor_id'] = 'Selecione o leitor.';
        }
        if (mb_strlen($titulo) < 2 || mb_strlen($titulo) > 160) {
            $erros['titulo'] = 'Informe o titulo do livro (ate 160 caracteres).';
        }
        if (mb_strlen($autor) < 2 || mb_strlen($autor) > 120) {
            $erros['autor'] = 'Informe o autor do livro (ate 120 caracteres).';
        }
        $dRetirada = DateTimeImmutable::createFromFormat('!Y-m-d', $retirada);
        $dDevolucao = DateTimeImmutable::createFromFormat('!Y-m-d', $devolucao);
        if ($dRetirada === false || $dRetirada->format('Y-m-d') !== $retirada) {
            $erros['data_retirada'] = 'Informe a data de retirada no formato AAAA-MM-DD.';
        } elseif ($status === 'emprestado' && $dRetirada > new DateTimeImmutable('today')) {
            $erros['data_retirada'] = 'Um emprestimo ativo nao pode comecar no futuro.';
        }
        if ($dDevolucao === false || $dDevolucao->format('Y-m-d') !== $devolucao) {
            $erros['data_devolucao_prevista'] = 'Informe a devolucao prevista no formato AAAA-MM-DD.';
        } elseif ($dRetirada !== false && $dDevolucao < $dRetirada) {
            $erros['data_devolucao_prevista'] = 'A devolucao nao pode ser antes da retirada.';
        } elseif ($dRetirada !== false && $dDevolucao > $dRetirada->modify('+30 days')) {
            $erros['data_devolucao_prevista'] = 'O prazo maximo do emprestimo e de 30 dias.';
        }
        if (!in_array($status, self::STATUS, true)) {
            $erros['status'] = 'Status invalido.';
        }
        if ($devolucaoReal !== '') {
            $dReal = DateTimeImmutable::createFromFormat('!Y-m-d', $devolucaoReal);
            if ($dReal === false || $dReal->format('Y-m-d') !== $devolucaoReal) {
                $erros['data_devolucao_real'] = 'Informe a devolucao real no formato AAAA-MM-DD.';
            } elseif ($dRetirada !== false && $dReal < $dRetirada) {
                $erros['data_devolucao_real'] = 'A devolucao real nao pode ser antes da retirada.';
            } elseif ($dReal > new DateTimeImmutable('today')) {
                $erros['data_devolucao_real'] = 'A devolucao real nao pode estar no futuro.';
            }
        }
        if (mb_strlen($observacoes) > 500) {
            $erros['observacoes'] = 'Observacoes devem ter ate 500 caracteres.';
        }

        return new ValidationResult([
            'leitor_id' => $leitorId === false ? 0 : $leitorId,
            'titulo' => $titulo,
            'autor' => $autor,
            'data_retirada' => $retirada,
            'data_devolucao_prevista' => $devolucao,
            'status' => $status,
            'observacoes' => $observacoes === '' ? null : $observacoes,
            'data_devolucao_real' => $devolucaoReal === '' ? null : $devolucaoReal,
        ], $erros);
    }
}
