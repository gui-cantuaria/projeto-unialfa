<?php
declare(strict_types=1);
namespace App\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Repository\EstatisticasRepository;

final class EstatisticasController
{
    public function __construct(private readonly EstatisticasRepository $estatisticas) {}

    public function resumo(Request $request): Response
    {
        return Response::dados($this->estatisticas->resumo());
    }
}
