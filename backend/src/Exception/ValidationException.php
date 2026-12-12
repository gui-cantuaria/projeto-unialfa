<?php
declare(strict_types=1);
namespace App\Exception;
final class ValidationException extends HttpException
{
    public function __construct(array $campos)
    {
        parent::__construct(422, 'validation_error', 'Verifique os campos destacados.', $campos);
    }
}
