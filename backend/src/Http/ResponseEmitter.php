<?php
declare(strict_types=1);
namespace App\Http;

final class ResponseEmitter
{
    public static function emitir(Response $response): void
    {
        http_response_code($response->status);
        foreach ($response->cabecalhos as $nome => $valor) {
            header("{$nome}: {$valor}");
        }
        if ($response->texto !== null) {
            header('Content-Type: ' . ($response->tipoConteudo ?? 'text/plain; charset=utf-8'));
            echo $response->texto;
            return;
        }
        if ($response->status === 204 || $response->corpo === null) {
            return;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response->corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
