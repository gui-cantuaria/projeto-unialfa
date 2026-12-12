<?php
declare(strict_types=1);
namespace App\Service;
use App\Domain\LeitorValidator;
use App\Domain\Paginacao;
use App\Exception\ConflictException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\LeitorRepository;

final class LeitorService
{
    public function __construct(
        private readonly LeitorRepository $leitores,
        private readonly LeitorValidator $validador = new LeitorValidator(),
    ) {}

    public function listar(Paginacao $p): array
    {
        return $this->leitores->listar($p);
    }

    public function buscar(int $id): array
    {
        return $this->leitores->buscarPorId($id) ?? throw new NotFoundException('Leitor');
    }

    public function criar(array $entrada): array
    {
        $resultado = $this->validador->validar($entrada);
        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros);
        }
        $this->garantirCpfLivre($resultado->dados['cpf'], null);
        $this->garantirEmailLivre($resultado->dados['email'], null);
        return $this->leitores->criar($resultado->dados);
    }

    public function atualizar(int $id, array $entrada): array
    {
        $this->buscar($id);
        $resultado = $this->validador->validar($entrada);
        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros);
        }
        $this->garantirCpfLivre($resultado->dados['cpf'], $id);
        $this->garantirEmailLivre($resultado->dados['email'], $id);
        return $this->leitores->atualizar($id, $resultado->dados);
    }

    public function excluir(int $id): void
    {
        $this->buscar($id);
        if ($this->leitores->contarEmprestimos($id) > 0) {
            throw new ConflictException('Este leitor possui empréstimos e não pode ser excluído.');
        }
        $this->leitores->excluir($id);
    }

    public function exportar(string $busca): array
    {
        return $this->leitores->exportar($busca);
    }

    private function garantirEmailLivre(?string $email, ?int $ignorarId): void
    {
        if ($email === null) {
            return;
        }
        $existente = $this->leitores->buscarPorEmail($email);
        if ($existente !== null && (int) $existente['id'] !== $ignorarId) {
            throw new ConflictException('Já existe um leitor com este e-mail.', ['email' => 'E-mail já cadastrado.']);
        }
    }

    private function garantirCpfLivre(string $cpf, ?int $ignorarId): void
    {
        $existente = $this->leitores->buscarPorCpf($cpf);
        if ($existente !== null && (int) $existente['id'] !== $ignorarId) {
            throw new ConflictException('Já existe um leitor com este CPF.', ['cpf' => 'CPF já cadastrado.']);
        }
    }
}
