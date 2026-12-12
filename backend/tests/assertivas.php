<?php
declare(strict_types=1);
$GLOBALS['casos'] = 0;
$GLOBALS['falhas'] = 0;
function afirmar(bool $condicao, string $nome): void
{
    $GLOBALS['casos']++;
    if ($condicao) {
        echo "ok    {$nome}\n";
    } else {
        $GLOBALS['falhas']++;
        echo "FALHA {$nome}\n";
    }
}
function afirmarIgual(mixed $esperado, mixed $obtido, string $nome): void
{
    afirmar($esperado === $obtido, $nome . ($esperado === $obtido ? '' : ' (esperado ' . var_export($esperado, true) . ', obtido ' . var_export($obtido, true) . ')'));
}
function capturar(callable $fn): ?Throwable
{
    try {
        $fn();
        return null;
    } catch (Throwable $e) {
        return $e;
    }
}
function resumo(): never
{
    echo "\n{$GLOBALS['casos']} casos, {$GLOBALS['falhas']} falha(s)\n";
    exit($GLOBALS['falhas'] === 0 ? 0 : 1);
}
