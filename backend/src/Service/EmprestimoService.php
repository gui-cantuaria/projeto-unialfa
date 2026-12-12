<?php
declare(strict_types=1);
namespace App\Service;
use App\Domain\EmprestimoValidator;
use App\Domain\Paginacao;
use App\Exception\ConflictException;
use App\Exception\HttpException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\EmprestimoRepository;
use App\Repository\LeitorRepository;

final class EmprestimoService
{
    public function __construct(
        private readonly EmprestimoRepository $emprestimos,
        private readonly LeitorRepository $leitores,
        private readonly EmprestimoValidator $validador = new EmprestimoValidator(),
    ) {}

    public function listar(Paginacao $p, array $query): array
    {
        $leitorId = null;
        if (isset($query['leitor_id']) && $query['leitor_id'] !== '') {
            $leitorId = filter_var($query['leitor_id'], FILTER_VALIDATE_INT);
            if ($leitorId === false || $leitorId < 1) {
                throw new HttpException(400, 'invalid_query', 'leitor_id invalido.');
            }
        }
        $status = isset($query['status']) && $query['status'] !== '' ? (string) $query['status'] : null;
        if ($status !== null && !in_array($status, EmprestimoValidator::STATUS, true)) {
            throw new HttpException(400, 'invalid_query', 'status invalido.');
        }
        return $this->emprestimos->listar($p, $leitorId, $status);
    }

    public function buscar(int $id): array
    {
        return $this->emprestimos->buscarPorId($id) ?? throw new NotFoundException('Emprestimo');
    }

    public function criar(array $entrada): array
    {
        $dados = $this->validar($entrada, null);
        return $this->emprestimos->criar($dados);
    }

    public function atualizar(int $id, array $entrada): array
    {
        $this->buscar($id);
        $dados = $this->validar($entrada, $id);
        return $this->emprestimos->atualizar($id, $dados);
    }

    public function excluir(int $id): void
    {
        $this->buscar($id);
        $this->emprestimos->excluir($id);
    }

    private function validar(array $entrada, ?int $ignorarId): array
    {
        $resultado = $this->validador->validar($entrada);
        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros);
        }
        $dados = $resultado->dados;
        if ($this->leitores->buscarPorId($dados['leitor_id']) === null) {
            throw new ValidationException(['leitor_id' => 'Leitor nao encontrado.']);
        }
        if ($dados['status'] === 'emprestado'
            && $this->emprestimos->existeAtivoDoTitulo($dados['leitor_id'], $dados['titulo'], $ignorarId)) {
            throw new ConflictException(
                'Este leitor ja esta com um emprestimo ativo deste titulo.',
                ['titulo' => 'Titulo ja emprestado para este leitor.']
            );
        }
        if ($dados['status'] === 'devolvido' && $dados['data_devolucao_real'] === null) {
            $dados['data_devolucao_real'] = date('Y-m-d');
        }
        if ($dados['status'] !== 'devolvido') {
            $dados['data_devolucao_real'] = null;
        }
        return $dados;
    }

    public function exportar(array $query): array
    {
        $paginacao = Paginacao::daQuery($query);
        $leitorId = null;
        if (isset($query['leitor_id']) && $query['leitor_id'] !== '') {
            $leitorId = filter_var($query['leitor_id'], FILTER_VALIDATE_INT);
            if ($leitorId === false || $leitorId < 1) {
                throw new HttpException(400, 'invalid_query', 'leitor_id invalido.');
            }
        }
        $status = isset($query['status']) && $query['status'] !== '' ? (string) $query['status'] : null;
        if ($status !== null && !in_array($status, EmprestimoValidator::STATUS, true)) {
            throw new HttpException(400, 'invalid_query', 'status invalido.');
        }
        return $this->emprestimos->exportar($paginacao->busca, $leitorId, $status);
    }
}
