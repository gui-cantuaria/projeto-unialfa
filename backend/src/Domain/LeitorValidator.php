<?php
declare(strict_types=1);
namespace App\Domain;
use DateTimeImmutable;

final class LeitorValidator
{
    private const DDDS = [11,12,13,14,15,16,17,18,19,21,22,24,27,28,31,32,33,34,35,37,38,41,42,43,44,45,46,47,48,49,51,53,54,55,61,62,63,64,65,66,67,68,69,71,73,74,75,77,79,81,82,83,84,85,86,87,88,89,91,92,93,94,95,96,97,98,99];

    public function validar(array $entrada): ValidationResult
    {
        $erros = [];
        $nome = trim((string) ($entrada['nome'] ?? ''));
        $cpfBruto = (string) ($entrada['cpf'] ?? '');
        $nascimento = trim((string) ($entrada['data_nascimento'] ?? ''));
        $telefone = preg_replace('/\D+/', '', (string) ($entrada['telefone'] ?? '')) ?? '';
        $email = trim((string) ($entrada['email'] ?? ''));
        $cidade = trim((string) ($entrada['cidade'] ?? ''));

        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120 || preg_match("/^[\p{L}][\p{L} .'-]*$/u", $nome) !== 1 || !str_contains($nome, ' ')) {
            $erros['nome'] = 'Informe nome e sobrenome, somente com letras.';
        }
        $cpf = Cpf::de($cpfBruto);
        if ($cpf === null) {
            $erros['cpf'] = 'Informe um CPF válido.';
        }
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $nascimento);
        if ($data === false || $data->format('Y-m-d') !== $nascimento) {
            $erros['data_nascimento'] = 'Informe a data no formato AAAA-MM-DD.';
        } elseif ($data > new DateTimeImmutable('today')) {
            $erros['data_nascimento'] = 'A data de nascimento não pode estar no futuro.';
        } elseif ($data < new DateTimeImmutable('-120 years')) {
            $erros['data_nascimento'] = 'A data de nascimento indica mais de 120 anos.';
        }
        $ddd = (int) substr($telefone, 0, 2);
        if (!in_array($ddd, self::DDDS, true) || strlen($telefone) !== 11 || $telefone[2] !== '9') {
            $erros['telefone'] = 'Informe um celular válido com DDD, começando com 9.';
        }
        if ($email !== '' && (mb_strlen($email) > 160 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            $erros['email'] = 'Informe um e-mail válido ou deixe em branco.';
        }
        if (mb_strlen($cidade) < 2 || mb_strlen($cidade) > 80 || preg_match("/^[\p{L}][\p{L} .'-]*$/u", $cidade) !== 1) {
            $erros['cidade'] = 'Informe a cidade.';
        }

        return new ValidationResult([
            'nome' => $nome,
            'cpf' => $cpf?->digitos ?? Cpf::somenteDigitos($cpfBruto),
            'data_nascimento' => $nascimento,
            'telefone' => $telefone,
            'email' => $email === '' ? null : mb_strtolower($email),
            'cidade' => $cidade,
        ], $erros);
    }
}
