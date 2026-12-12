<?php
declare(strict_types=1);
require __DIR__ . '/../src/autoload.php';
use App\Config\Config;
use App\Database\Connection;

$config = Config::fromEnv();
$schema = file_get_contents(__DIR__ . '/../database/schema.sql');
for ($tentativa = 1; $tentativa <= 30; $tentativa++) {
    try {
        $pdo = Connection::create($config);
        $pdo->exec($schema);
        fwrite(STDOUT, "[init-db] Banco pronto\n");
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, "[init-db] Aguardando banco ({$tentativa}/30): {$e->getMessage()}\n");
        sleep(2);
    }
}
fwrite(STDERR, "[init-db] Nao foi possivel conectar ao banco.\n");
exit(1);
