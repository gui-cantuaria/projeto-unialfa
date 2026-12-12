<?php
declare(strict_types=1);
spl_autoload_register(static function (string $classe): void {
    if (!str_starts_with($classe, 'App\\')) {
        return;
    }
    $relativo = str_replace('\\', '/', substr($classe, 4)) . '.php';
    $arquivo = __DIR__ . '/' . $relativo;
    if (is_file($arquivo)) {
        require $arquivo;
    }
});
