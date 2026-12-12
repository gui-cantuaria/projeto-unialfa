<?php
declare(strict_types=1);
namespace App\Http;
use App\Exception\HttpException;

final class Request
{
    public function __construct(
        public readonly string $metodo,
        public readonly string $caminho,
        public readonly array $query,
        public readonly array $corpo,
        public readonly ?string $origem,
    ) {}

    public static function daGlobal(): self
    {
        $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $caminho = '/' . trim($uri, '/');
        $corpo = [];
        if (in_array($metodo, ['POST', 'PUT'], true)) {
            $tipo = $_SERVER['CONTENT_TYPE'] ?? '';
            if (!str_contains(strtolower($tipo), 'application/json')) {
                throw new HttpException(415, 'unsupported_media_type', 'Envie o corpo como application/json.');
            }
            $bruto = file_get_contents('php://input') ?: '';
            $decodificado = json_decode($bruto, true);
            if (!is_array($decodificado)) {
                throw new HttpException(400, 'invalid_json', 'O corpo da requisição não é um JSON válido.');
            }
            $corpo = $decodificado;
        }
        return new self($metodo, $caminho === '' ? '/' : $caminho, $_GET, $corpo, $_SERVER['HTTP_ORIGIN'] ?? null);
    }
}
