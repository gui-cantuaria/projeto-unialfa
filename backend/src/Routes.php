<?php
declare(strict_types=1);
namespace App;
use App\Controller\EmprestimoController;
use App\Controller\EstatisticasController;
use App\Controller\LeitorController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

final class Routes
{
    public static function registrar(Router $router, LeitorController $leitores, EmprestimoController $emprestimos, EstatisticasController $estatisticas): void
    {
        $router->adicionar('GET', '/health', static fn (Request $r): Response =>
            Response::dados(['status' => 'ok', 'servico' => 'biblioteca-api']));
        $router->adicionar('GET', '/estatisticas', $estatisticas->resumo(...));
        $router->adicionar('GET', '/leitores', $leitores->listar(...));
        $router->adicionar('GET', '/leitores/exportar', $leitores->exportar(...));
        $router->adicionar('POST', '/leitores', $leitores->criar(...));
        $router->adicionar('GET', '/leitores/{id}', $leitores->buscar(...));
        $router->adicionar('PUT', '/leitores/{id}', $leitores->atualizar(...));
        $router->adicionar('DELETE', '/leitores/{id}', $leitores->excluir(...));
        $router->adicionar('GET', '/emprestimos', $emprestimos->listar(...));
        $router->adicionar('GET', '/emprestimos/opcoes', $emprestimos->opcoes(...));
        $router->adicionar('GET', '/emprestimos/exportar', $emprestimos->exportar(...));
        $router->adicionar('POST', '/emprestimos', $emprestimos->criar(...));
        $router->adicionar('GET', '/emprestimos/{id}', $emprestimos->buscar(...));
        $router->adicionar('PUT', '/emprestimos/{id}', $emprestimos->atualizar(...));
        $router->adicionar('DELETE', '/emprestimos/{id}', $emprestimos->excluir(...));
    }
}
