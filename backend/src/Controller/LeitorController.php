<?php
declare(strict_types=1);
namespace App\Controller;
use App\Domain\Paginacao;
use App\Http\Presenters;
use App\Http\Request;
use App\Http\Response;
use App\Service\LeitorService;

final class LeitorController
{
    public function __construct(private readonly LeitorService $service) {}

    public function listar(Request $request): Response
    {
        $paginacao = Paginacao::daQuery($request->query);
        [$itens, $total] = $this->service->listar($paginacao);
        return Response::dados(array_map(Presenters::leitor(...), $itens), 200, $paginacao->meta($total));
    }

    public function exportar(Request $request): Response
    {
        $busca = trim((string) ($request->query['busca'] ?? ''));
        $linhas = [['id', 'nome', 'cpf', 'data_nascimento', 'telefone', 'email', 'cidade']];
        foreach ($this->service->exportar($busca) as $leitor) {
            $linhas[] = [$leitor['id'], $leitor['nome'], $leitor['cpf'], substr((string) $leitor['data_nascimento'], 0, 10),
                $leitor['telefone'], $leitor['email'] ?? '', $leitor['cidade']];
        }
        return Response::csv(self::csv($linhas), 'leitores.csv');
    }

    private static function csv(array $linhas): string
    {
        $fluxo = fopen('php://temp', 'r+');
        fwrite($fluxo, "\xEF\xBB\xBF");
        foreach ($linhas as $linha) {
            fputcsv($fluxo, $linha, ';');
        }
        rewind($fluxo);
        $conteudo = stream_get_contents($fluxo);
        fclose($fluxo);
        return $conteudo === false ? '' : $conteudo;
    }

    public function buscar(Request $request, int $id): Response
    {
        return Response::dados(Presenters::leitor($this->service->buscar($id)));
    }

    public function criar(Request $request): Response
    {
        return Response::dados(Presenters::leitor($this->service->criar($request->corpo)), 201);
    }

    public function atualizar(Request $request, int $id): Response
    {
        return Response::dados(Presenters::leitor($this->service->atualizar($id, $request->corpo)));
    }

    public function excluir(Request $request, int $id): Response
    {
        $this->service->excluir($id);
        return new Response(204);
    }
}
