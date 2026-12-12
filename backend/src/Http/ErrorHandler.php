<?php
declare(strict_types=1);
namespace App\Http;
use App\Exception\HttpException;
use PDOException;
use Throwable;

final class ErrorHandler
{
    public static function tratar(Throwable $e): Response
    {
        if ($e instanceof HttpException) {
            return new Response($e->status, ['error' => [
                'code' => $e->codigo,
                'message' => $e->getMessage(),
                'fields' => (object) $e->campos,
            ]]);
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23505') {
            return new Response(409, ['error' => [
                'code' => 'conflict',
                'message' => 'Já existe um registro com esses dados únicos.',
                'fields' => (object) [],
            ]]);
        }
        error_log((string) $e);
        return new Response(500, ['error' => [
            'code' => 'internal_error',
            'message' => 'Erro interno do servidor.',
            'fields' => (object) [],
        ]]);
    }
}
