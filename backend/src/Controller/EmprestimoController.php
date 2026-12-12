<?php
declare(strict_types=1);
namespace App\Controller;
use App\Domain\EmprestimoValidator;
use App\Domain\Paginacao;
use App\Http\Presenters;
use App\Http\Request;
use App\Http\Response;
use App\Service\EmprestimoService;

final class EmprestimoController
{
    public function __construct(private readonly EmprestimoService $service) {}

    public function listar(Request $request): Response
    {
        $paginacao = Paginacao::daQuery($request->query);
        [$itens, $total] = $this->service->listar($paginacao, $request->query);
        return Response::dados(array_map(Presenters::emprestimo(...), $itens), 200, $paginacao->meta($total));
    }

    public function exportar(Request $request): Response
    {
        $linhas = [['id', 'leitor', 'titulo', 'autor', 'retirada', 'devolucao_prevista', 'devolucao_real', 'status']];
        foreach ($this->service->exportar($request->query) as $e) {
            $linhas[] = [$e['id'], $e['leitor_nome'] ?? '', $e['titulo'], $e['autor'],
                substr((string) $e['data_retirada'], 0, 10), substr((string) $e['data_devolucao_prevista'], 0, 10),
                isset($e['data_devolucao_real']) && $e['data_devolucao_real'] !== null ? substr((string) $e['data_devolucao_real'], 0, 10) : '',
                $e['status']];
        }
        $fluxo = fopen('php://temp', 'r+');
        fwrite($fluxo, "\xEF\xBB\xBF");
        foreach ($linhas as $linha) {
            fputcsv($fluxo, $linha, ';');
        }
        rewind($fluxo);
        $conteudo = stream_get_contents($fluxo);
        fclose($fluxo);
        return Response::csv($conteudo === false ? '' : $conteudo, 'emprestimos.csv');
    }

    public function opcoes(Request $request): Response
    {
        return Response::dados(['status' => EmprestimoValidator::STATUS, 'prazo_maximo_dias' => 30]);
    }

    public function buscar(Request $request, int $id): Response
    {
        return Response::dados(Presenters::emprestimo($this->service->buscar($id)));
    }

    public function criar(Request $request): Response
    {
        return Response::dados(Presenters::emprestimo($this->service->criar($request->corpo)), 201);
    }

    public function atualizar(Request $request, int $id): Response
    {
        return Response::dados(Presenters::emprestimo($this->service->atualizar($id, $request->corpo)));
    }

    public function excluir(Request $request, int $id): Response
    {
        $this->service->excluir($id);
        return new Response(204);
    }
}
