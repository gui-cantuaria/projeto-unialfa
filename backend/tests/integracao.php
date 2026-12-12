<?php
declare(strict_types=1);
require __DIR__ . '/assertivas.php';

$base = rtrim(getenv('API_BASE_URL') ?: 'http://localhost:8081', '/');

function chamar(string $base, string $metodo, string $caminho, ?array $corpo = null): array
{
    $opcoes = ['http' => ['method' => $metodo, 'ignore_errors' => true, 'header' => "Content-Type: application/json\r\n"]];
    if ($corpo !== null) {
        $opcoes['http']['content'] = json_encode($corpo);
    }
    $resposta = file_get_contents($base . $caminho, false, stream_context_create($opcoes));
    $status = 0;
    foreach ($http_response_header ?? [] as $cabecalho) {
        if (preg_match('#^HTTP/\S+ (\d+)#', $cabecalho, $m) === 1) {
            $status = (int) $m[1];
        }
    }
    return [$status, $resposta === false || $resposta === '' ? null : json_decode($resposta, true)];
}

// CPF valido e unico por execucao
function gerarCpf(): string
{
    $base = str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT);
    foreach ([9, 10] as $posicao) {
        $soma = 0;
        for ($i = 0; $i < $posicao; $i++) {
            $soma += (int) $base[$i] * ($posicao + 1 - $i);
        }
        $base .= (string) (((10 * $soma) % 11) % 10);
    }
    return $base;
}

[$status, $saude] = chamar($base, 'GET', '/health');
afirmarIgual(200, $status, 'health responde 200');

[$status, $stats] = chamar($base, 'GET', '/estatisticas');
afirmar($status === 200 && isset($stats['data']['total_leitores']), 'estatisticas responde com indicadores');

[$status] = chamar($base, 'GET', '/leitores/exportar');
afirmarIgual(200, $status, 'exportacao de leitores em CSV responde 200');

$leitor = ['nome' => 'Leitor Integracao', 'cpf' => gerarCpf(), 'data_nascimento' => '2000-01-15',
    'telefone' => '62999990000', 'email' => 'integracao@exemplo.com', 'cidade' => 'Goiania'];
[$status, $criado] = chamar($base, 'POST', '/leitores', $leitor);
afirmarIgual(201, $status, 'cria leitor com 201');
$id = $criado['data']['id'] ?? 0;

[$status] = chamar($base, 'POST', '/leitores', $leitor);
afirmarIgual(409, $status, 'cpf duplicado responde 409');

[$status, $lista] = chamar($base, 'GET', '/leitores?busca=integracao&pagina=1&por_pagina=5');
afirmar($status === 200 && ($lista['meta']['total'] ?? 0) >= 1, 'lista paginada encontra o leitor');

$emprestimo = ['leitor_id' => $id, 'titulo' => 'Livro de Integracao ' . random_int(1, 999999),
    'autor' => 'Autora Teste', 'data_retirada' => date('Y-m-d'),
    'data_devolucao_prevista' => date('Y-m-d', strtotime('+7 days')), 'status' => 'emprestado', 'observacoes' => ''];
[$status, $empCriado] = chamar($base, 'POST', '/emprestimos', $emprestimo);
afirmarIgual(201, $status, 'cria emprestimo com 201');
$empId = $empCriado['data']['id'] ?? 0;

[$status] = chamar($base, 'DELETE', "/leitores/{$id}");
afirmarIgual(409, $status, 'leitor com emprestimo nao e excluido');

[$status] = chamar($base, 'PUT', "/emprestimos/{$empId}", [...$emprestimo, 'status' => 'devolvido']);
afirmarIgual(200, $status, 'atualiza emprestimo para devolvido');

[$status] = chamar($base, 'DELETE', "/emprestimos/{$empId}");
afirmarIgual(204, $status, 'exclui emprestimo com 204');

[$status] = chamar($base, 'DELETE', "/leitores/{$id}");
afirmarIgual(204, $status, 'exclui leitor com 204');

[$status] = chamar($base, 'GET', "/leitores/{$id}");
afirmarIgual(404, $status, 'leitor excluido responde 404');

resumo();
