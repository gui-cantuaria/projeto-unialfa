<?php
declare(strict_types=1);
namespace App\Domain;

final class Cpf
{
    private function __construct(public readonly string $digitos) {}

    public static function somenteDigitos(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    public static function valido(string $valor): bool
    {
        $d = self::somenteDigitos($valor);
        if (strlen($d) !== 11 || preg_match('/^(\d)\1{10}$/', $d) === 1) {
            return false;
        }
        foreach ([9, 10] as $posicao) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $d[$i] * ($posicao + 1 - $i);
            }
            $digito = ((10 * $soma) % 11) % 10;
            if ((int) $d[$posicao] !== $digito) {
                return false;
            }
        }
        return true;
    }

    public static function de(string $valor): ?self
    {
        return self::valido($valor) ? new self(self::somenteDigitos($valor)) : null;
    }
}
