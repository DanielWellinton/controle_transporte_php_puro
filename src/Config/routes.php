<?php

declare(strict_types=1);

use Controllers\AuthController;
use Controllers\LeitorQrController;
use Controllers\MotoristaController;
use Controllers\PassageiroController;
use Controllers\PontoDeParadaController;
use Controllers\PortalMotoristaController;
use Controllers\RotaController;
use Controllers\UsuarioController;
use Controllers\VeiculoController;
use Controllers\ViagemController;
use Config\Router;
use Middleware\RoleMiddleware;

/** @var Router $router */

// Redirecionamento inicial
$router->get('/', static function (): void {
    header('Location: /login');
    exit;
});

// --- ROTAS DE AUTH (Públicas) ---
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->any('/logout', [AuthController::class, 'logout']);

// --- PERFIL DO USUÁRIO ---
$router->group([static fn() => RoleMiddleware::check(['Passageiro', 'Motorista', 'Admin'])], static function (Router $r): void {
    $r->any('/usuarios/profile', [UsuarioController::class, 'profile']);
    $r->any('/usuarios/atualizar-perfil', [UsuarioController::class, 'atualizarPerfil']);
    $r->any('/usuarios/atualizar-senha', [UsuarioController::class, 'atualizarSenha']);
});

// --- PORTAL DO MOTORISTA (Motorista e Admin) ---
$router->group([static fn() => RoleMiddleware::check(['Motorista', 'Admin'])], static function (Router $r): void {
    $r->any('/portal-motorista', [PortalMotoristaController::class, 'index']);
    $r->any('/portal-motorista/historico', [PortalMotoristaController::class, 'historico']);
    $r->any('/portal-motorista/show', [PortalMotoristaController::class, 'show']);
    $r->any('/portal-motorista/iniciar', [PortalMotoristaController::class, 'iniciar']);
    $r->any('/portal-motorista/finalizar', [PortalMotoristaController::class, 'finalizar']);
    $r->any('/portal-motorista/imprimir', [PortalMotoristaController::class, 'imprimir']);
});

// --- DASHBOARD / PORTAL DO PASSAGEIRO (Passageiro e Admin) ---
$router->group([static fn() => RoleMiddleware::check(['Passageiro', 'Admin'])], static function (Router $r): void {
    $r->any('/dashboard', [PassageiroController::class, 'index']);
    $r->get('/passageiros/selecionar-pontos', [PassageiroController::class, 'selecionarPontos']);
    $r->post('/passageiros/selecionar-pontos', [PassageiroController::class, 'salvarPontos']);
    $r->any('/passageiros/cancelar', [PassageiroController::class, 'cancelar']);
    $r->any('/passageiros/historico', [PassageiroController::class, 'historico']);
    $r->any('/passageiros/scanner', [LeitorQrController::class, 'exibirScanner']);
    $r->any('/passageiros/scanner/validar', [LeitorQrController::class, 'validarQrCode']);
});

// --- DEMAIS ROTAS DO SISTEMA (Exclusivo para Admin) ---
$router->group([static fn() => RoleMiddleware::check('Admin')], static function (Router $r): void {
    // Usuários
    $r->any('/usuarios', [UsuarioController::class, 'index']);
    $r->any('/usuarios/create', [UsuarioController::class, 'create']);
    $r->any('/usuarios/store', [UsuarioController::class, 'store']);
    $r->any('/usuarios/edit', [UsuarioController::class, 'edit']);
    $r->any('/usuarios/update', [UsuarioController::class, 'update']);
    $r->any('/usuarios/delete', [UsuarioController::class, 'destroy']);
    $r->any('/usuarios/autocomplete', [UsuarioController::class, 'autocomplete']);

    // Motoristas
    $r->any('/motoristas', [MotoristaController::class, 'index']);
    $r->any('/motoristas/create', [MotoristaController::class, 'create']);
    $r->any('/motoristas/store', [MotoristaController::class, 'store']);
    $r->any('/motoristas/show', [MotoristaController::class, 'show']);
    $r->any('/motoristas/edit', [MotoristaController::class, 'edit']);
    $r->any('/motoristas/update', [MotoristaController::class, 'update']);
    $r->any('/motoristas/delete', [MotoristaController::class, 'destroy']);
    $r->any('/motoristas/autocomplete', [MotoristaController::class, 'autocomplete']);

    // Veículos
    $r->any('/veiculos', [VeiculoController::class, 'index']);
    $r->any('/veiculos/create', [VeiculoController::class, 'create']);
    $r->any('/veiculos/store', [VeiculoController::class, 'store']);
    $r->any('/veiculos/show', [VeiculoController::class, 'show']);
    $r->any('/veiculos/edit', [VeiculoController::class, 'edit']);
    $r->any('/veiculos/update', [VeiculoController::class, 'update']);
    $r->any('/veiculos/delete', [VeiculoController::class, 'destroy']);
    $r->any('/veiculos/autocomplete', [VeiculoController::class, 'autocomplete']);

    // Pontos de parada
    $r->any('/ponto_de_paradas', [PontoDeParadaController::class, 'index']);
    $r->any('/ponto_de_paradas/create', [PontoDeParadaController::class, 'create']);
    $r->any('/ponto_de_paradas/store', [PontoDeParadaController::class, 'store']);
    $r->any('/ponto_de_paradas/show', [PontoDeParadaController::class, 'show']);
    $r->any('/ponto_de_paradas/edit', [PontoDeParadaController::class, 'edit']);
    $r->any('/ponto_de_paradas/update', [PontoDeParadaController::class, 'update']);
    $r->any('/ponto_de_paradas/delete', [PontoDeParadaController::class, 'destroy']);
    $r->any('/ponto_de_paradas/autocomplete', [PontoDeParadaController::class, 'autocomplete']);

    // Rotas
    $r->any('/rotas', [RotaController::class, 'index']);
    $r->any('/rotas/create', [RotaController::class, 'create']);
    $r->any('/rotas/store', [RotaController::class, 'store']);
    $r->any('/rotas/show', [RotaController::class, 'show']);
    $r->any('/rotas/edit', [RotaController::class, 'edit']);
    $r->any('/rotas/update', [RotaController::class, 'update']);
    $r->any('/rotas/delete', [RotaController::class, 'destroy']);
    $r->any('/rotas/vincular-ponto', [RotaController::class, 'vincularPonto']);
    $r->any('/rotas/desvincular-ponto', [RotaController::class, 'desvincularPonto']);
    $r->any('/rotas/atualizar-pontos', [RotaController::class, 'atualizarPontos']);
    $r->any('/rotas/autocomplete', [RotaController::class, 'autocomplete']);

    // Viagens
    $r->any('/viagens', [ViagemController::class, 'index']);
    $r->any('/viagens/create', [ViagemController::class, 'create']);
    $r->any('/viagens/store', [ViagemController::class, 'store']);
    $r->any('/viagens/show', [ViagemController::class, 'show']);
    $r->any('/viagens/edit', [ViagemController::class, 'edit']);
    $r->any('/viagens/update', [ViagemController::class, 'update']);
    $r->any('/viagens/delete', [ViagemController::class, 'destroy']);
    $r->any('/viagens/duplicate', [ViagemController::class, 'duplicate']);
});

// --- 404 ---
$router->setNotFound(static function (): void {
    http_response_code(404);
    view('errors/404', [], 'layouts/auth');
});
