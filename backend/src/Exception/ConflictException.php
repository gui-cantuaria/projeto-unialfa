<?php
declare(strict_types=1);
namespace App\Exception;
final class ConflictException extends HttpException
{
    public function __construct(string $mensagem, array $campos = [])
    {
        parent::__construct(409, 'conflict', $mensagem, $campos);
    }
}
