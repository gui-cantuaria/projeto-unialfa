<?php
declare(strict_types=1);
namespace App\Http;

final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly ?array $corpo = null,
        public readonly ?string $texto = null,
        public readonly ?string $tipoConteudo = null,
        public readonly array $cabecalhos = [],
    ) {}

    public static function dados(array $dados, int $status = 200, ?array $meta = null): self
    {
        $corpo = ['data' => $dados];
        if ($meta !== null) {
            $corpo['meta'] = $meta;
        }
        return new self($status, $corpo);
    }

    public static function csv(string $conteudo, string $nomeArquivo): self
    {
        return new self(200, null, $conteudo, 'text/csv; charset=utf-8', [
            'Content-Disposition' => 'attachment; filename="' . $nomeArquivo . '"',
        ]);
    }
}
