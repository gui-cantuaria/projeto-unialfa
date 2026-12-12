<?php
declare(strict_types=1);
namespace App\Http;
use App\Exception\HttpException;

final class Router
{
    private array $rotas = [];

    public function adicionar(string $metodo, string $padrao, callable $handler): void
    {
        $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '([0-9]+)', $padrao) . '$#';
        $this->rotas[] = [$metodo, $padrao, $regex, $handler];
    }

    public function despachar(Request $request): Response
    {
        $caminhoExiste = false;
        foreach ($this->rotas as [$metodo, $padrao, $regex, $handler]) {
            if (preg_match($regex, $request->caminho, $m) === 1) {
                $caminhoExiste = true;
                if ($metodo === $request->metodo) {
                    array_shift($m);
                    return $handler($request, ...array_map('intval', $m));
                }
            }
        }
        if ($caminhoExiste) {
            throw new HttpException(405, 'method_not_allowed', 'Metodo nao permitido para esta rota.');
        }
        throw new HttpException(404, 'not_found', 'Rota nao encontrada.');
    }
}
