<?php

declare(strict_types=1);

namespace App;

use App\Controller\EnderecoController;
use App\Controller\PessoaController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/**
 * Tabela de rotas da API.
 *
 * Os controllers entram como fábricas (callable): só são construídos quando uma
 * rota deles casa. /health e caminhos inexistentes não abrem conexão com o banco.
 */
final class Routes
{
    /**
     * @param callable(): PessoaController   $pessoas
     * @param callable(): EnderecoController $enderecos
     */
    public static function register(Router $router, callable $pessoas, callable $enderecos): void
    {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        $router->get('/pessoas', static fn (): Response => $pessoas()->index());
        $router->post('/pessoas', static fn (Request $request): Response => $pessoas()->store($request));
        $router->get('/pessoas/{id:int}', static fn (Request $r, array $p): Response => $pessoas()->show((int) $p['id']));
        $router->put('/pessoas/{id:int}', static fn (Request $r, array $p): Response => $pessoas()->update($r, (int) $p['id']));
        $router->delete('/pessoas/{id:int}', static fn (Request $r, array $p): Response => $pessoas()->destroy((int) $p['id']));

        $router->get('/enderecos', static fn (): Response => $enderecos()->index());
        $router->post('/enderecos', static fn (Request $request): Response => $enderecos()->store($request));
        $router->get('/enderecos/{id:int}', static fn (Request $r, array $p): Response => $enderecos()->show((int) $p['id']));
        $router->put('/enderecos/{id:int}', static fn (Request $r, array $p): Response => $enderecos()->update($r, (int) $p['id']));
        $router->delete('/enderecos/{id:int}', static fn (Request $r, array $p): Response => $enderecos()->destroy((int) $p['id']));
    }
}
