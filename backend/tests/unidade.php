<?php
declare(strict_types=1);
require __DIR__ . '/../src/autoload.php';
require __DIR__ . '/assertivas.php';
require __DIR__ . '/repositoriosEmMemoria.php';

use App\Domain\Cpf;
use App\Domain\EmprestimoValidator;
use App\Domain\LeitorValidator;
use App\Domain\Paginacao;
use App\Exception\ConflictException;
use App\Exception\HttpException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Service\EmprestimoService;
use App\Service\LeitorService;

// CPF
afirmar(Cpf::valido('529.982.247-25'), 'cpf valido com mascara');
afirmar(Cpf::valido('52998224725'), 'cpf valido sem mascara');
afirmar(!Cpf::valido('111.111.111-11'), 'cpf repetido rejeitado');
afirmar(!Cpf::valido('529.982.247-24'), 'cpf com digito errado rejeitado');
afirmar(!Cpf::valido('123'), 'cpf curto rejeitado');

// Validador de leitor
$validador = new LeitorValidator();
$leitorValido = ['nome' => 'Maria da Silva', 'cpf' => '529.982.247-25', 'data_nascimento' => '1990-05-10',
    'telefone' => '(62) 99999-0000', 'email' => 'MARIA@exemplo.com', 'cidade' => 'Goiania'];
$resultado = $validador->validar($leitorValido);
afirmar($resultado->valido(), 'leitor valido passa');
afirmarIgual('52998224725', $resultado->dados['cpf'], 'cpf normalizado para digitos');
afirmarIgual('62999990000', $resultado->dados['telefone'], 'telefone normalizado para digitos');
afirmarIgual('maria@exemplo.com', $resultado->dados['email'], 'email normalizado');
foreach ([
    ['nome' => 'Maria', 'campo' => 'nome'],
    ['nome' => 'Maria123 Silva', 'campo' => 'nome'],
    ['cpf' => '11111111111', 'campo' => 'cpf'],
    ['data_nascimento' => '2999-01-01', 'campo' => 'data_nascimento'],
    ['data_nascimento' => '10/05/1990', 'campo' => 'data_nascimento'],
    ['telefone' => '(62) 89999-0000', 'campo' => 'telefone'],
    ['telefone' => '(00) 99999-0000', 'campo' => 'telefone'],
    ['email' => 'sem-arroba', 'campo' => 'email'],
    ['cidade' => '', 'campo' => 'cidade'],
] as $caso) {
    $campo = $caso['campo'];
    unset($caso['campo']);
    $r = $validador->validar([...$leitorValido, ...$caso]);
    afirmar(isset($r->erros[$campo]), "leitor invalido aponta {$campo}");
}

// Validador de emprestimo
$validadorE = new EmprestimoValidator();
$hoje = date('Y-m-d');
$emprestimoValido = ['leitor_id' => 1, 'titulo' => 'Dom Casmurro', 'autor' => 'Machado de Assis',
    'data_retirada' => $hoje, 'data_devolucao_prevista' => date('Y-m-d', strtotime('+14 days')),
    'status' => 'emprestado', 'observacoes' => ''];
afirmar($validadorE->validar($emprestimoValido)->valido(), 'emprestimo valido passa');
foreach ([
    ['leitor_id' => 0, 'campo' => 'leitor_id'],
    ['titulo' => '', 'campo' => 'titulo'],
    ['autor' => '', 'campo' => 'autor'],
    ['data_devolucao_prevista' => date('Y-m-d', strtotime('-1 day')), 'campo' => 'data_devolucao_prevista'],
    ['data_devolucao_prevista' => date('Y-m-d', strtotime('+31 days')), 'campo' => 'data_devolucao_prevista'],
    ['status' => 'perdido', 'campo' => 'status'],
    ['observacoes' => str_repeat('a', 501), 'campo' => 'observacoes'],
] as $caso) {
    $campo = $caso['campo'];
    unset($caso['campo']);
    $r = $validadorE->validar([...$emprestimoValido, ...$caso]);
    afirmar(isset($r->erros[$campo]), "emprestimo invalido aponta {$campo}");
}

// Paginacao
$p = Paginacao::daQuery(['pagina' => '2', 'por_pagina' => '5', 'busca' => 'maria']);
afirmarIgual(5, $p->deslocamento(), 'paginacao calcula deslocamento');
afirmarIgual(3, $p->meta(12)['total_paginas'], 'paginacao calcula total de paginas');
afirmar(capturar(static fn () => Paginacao::daQuery(['por_pagina' => '101'])) instanceof HttpException, 'por_pagina acima de 100 rejeitado');
afirmar(capturar(static fn () => Paginacao::daQuery(['pagina' => '0'])) instanceof HttpException, 'pagina zero rejeitada');

// Servicos com repositorios em memoria
$GLOBALS['emprestimosDoLeitor'] = [];
$leitores = new LeitoresEmMemoria();
$emprestimos = new EmprestimosEmMemoria();
$servicoLeitor = new LeitorService($leitores);
$servicoEmprestimo = new EmprestimoService($emprestimos, $leitores);

$criado = $servicoLeitor->criar($leitorValido);
afirmarIgual(1, $criado['id'], 'servico cria leitor');
afirmar(capturar(static fn () => $servicoLeitor->criar($leitorValido)) instanceof ConflictException, 'cpf duplicado gera conflito');
afirmar(capturar(static fn () => $servicoLeitor->criar([...$leitorValido, 'cpf' => '11111111111'])) instanceof ValidationException, 'cpf invalido gera erro de validacao');
afirmar(capturar(static fn () => $servicoLeitor->buscar(999)) instanceof NotFoundException, 'leitor inexistente gera 404');

$emp = $servicoEmprestimo->criar($emprestimoValido);
afirmarIgual(1, $emp['id'], 'servico cria emprestimo');
afirmar(capturar(static fn () => $servicoEmprestimo->criar($emprestimoValido)) instanceof ConflictException, 'mesmo titulo ativo para o leitor gera conflito');
afirmar(capturar(static fn () => $servicoEmprestimo->criar([...$emprestimoValido, 'leitor_id' => 999, 'titulo' => 'Outro'])) instanceof ValidationException, 'emprestimo sem leitor gera erro de validacao');
afirmar(capturar(static fn () => $servicoLeitor->excluir(1)) instanceof ConflictException, 'leitor com emprestimo nao pode ser excluido');
$servicoEmprestimo->atualizar(1, [...$emprestimoValido, 'status' => 'devolvido']);
$segundo = $servicoEmprestimo->criar($emprestimoValido);
afirmarIgual(2, $segundo['id'], 'depois de devolver, pode emprestar o mesmo titulo de novo');

// Roteador
$router = new Router();
$router->adicionar('GET', '/leitores/{id}', static fn (Request $r, int $id): Response => Response::dados(['id' => $id]));
$resposta = $router->despachar(new Request('GET', '/leitores/7', [], [], null));
afirmarIgual(7, $resposta->corpo['data']['id'], 'roteador extrai id da rota');
$e = capturar(static fn () => $router->despachar(new Request('DELETE', '/leitores/7', [], [], null)));
afirmar($e instanceof HttpException && $e->status === 405, 'metodo errado gera 405');
$e = capturar(static fn () => $router->despachar(new Request('GET', '/nada', [], [], null)));
afirmar($e instanceof HttpException && $e->status === 404, 'rota inexistente gera 404');

resumo();
