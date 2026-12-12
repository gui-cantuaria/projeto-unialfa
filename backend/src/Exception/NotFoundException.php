<?php
declare(strict_types=1);
namespace App\Exception;
final class NotFoundException extends HttpException
{
    public function __construct(string $recurso = 'Registro')
    {
        parent::__construct(404, 'not_found', "{$recurso} não encontrado.");
    }
}
