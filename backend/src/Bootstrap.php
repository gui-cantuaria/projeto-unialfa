<?php
declare(strict_types=1);
namespace App;
use App\Config\Config;
use App\Controller\EmprestimoController;
use App\Controller\EstatisticasController;
use App\Controller\LeitorController;
use App\Database\Connection;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseEmitter;
use App\Http\Router;
use App\Repository\EstatisticasRepository;
use App\Repository\PdoEmprestimoRepository;
use App\Repository\PdoLeitorRepository;
use App\Service\EmprestimoService;
use App\Service\LeitorService;
use Throwable;

final class Bootstrap
{
    public static function executar(): void
    {
        $config = Config::fromEnv();
        $cors = new Cors($config->corsOrigins);
        try {
            $request = Request::daGlobal();
            $cors->aplicar($request->origem);
            if ($request->metodo === 'OPTIONS') {
                ResponseEmitter::emitir(new Response(204));
                return;
            }
            $pdo = Connection::create($config);
            $leitorRepo = new PdoLeitorRepository($pdo);
            $emprestimoRepo = new PdoEmprestimoRepository($pdo);
            $router = new Router();
            Routes::registrar(
                $router,
                new LeitorController(new LeitorService($leitorRepo)),
                new EmprestimoController(new EmprestimoService($emprestimoRepo, $leitorRepo)),
                new EstatisticasController(new EstatisticasRepository($pdo)),
            );
            ResponseEmitter::emitir($router->despachar($request));
        } catch (Throwable $e) {
            $cors->aplicar($_SERVER['HTTP_ORIGIN'] ?? null);
            ResponseEmitter::emitir(ErrorHandler::tratar($e));
        }
    }
}
