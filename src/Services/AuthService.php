<?php

namespace Services;

use Traits\Papel;
use Services\UsuarioService;
use Repositories\UsuarioRepository;
use PDO;
class AuthService
{
    private UsuarioRepository $usuarioRepository;
    private UsuarioService $usuarioService;
    private PDO $pdo;

    public function __construct(UsuarioRepository $usuarioRepository, PDO $pdo)
    {
        $this->usuarioRepository = $usuarioRepository;
        $usuarioService = new UsuarioService($usuarioRepository);
        $this->usuarioService = $usuarioService;
        $this->pdo = $pdo;
    }

    public function autenticar(string $email, string $senha): array
    {
        $email = trim($email);

        if (empty($email) || empty($senha)) {
            throw new \InvalidArgumentException('E-mail e senha são obrigatórios.');
        }

        $usuario = $this->usuarioService->verificarCredenciais($email, $senha);

        if (!$usuario) {
            throw new \InvalidArgumentException('E-mail ou senha incorretos.');
        }

        // Busca os papéis ativos do utilizador
        // $stmtPapeis = $this->usuarioRepository->getPapeisPorUsuarioId($usuario->getId());
        // $papeis = $stmtPapeis;

        // Dados para o payload do JWT
        $dadosPayload = [
            'id' => $usuario->getId(),
            'nome' => $usuario->getNome(),
            'email' => $usuario->getEmail(),
            'papeis' => $usuario->getPapeisAtivos()
        ];

        $jwtToken = JwtService::gerarToken($dadosPayload);

        return [
            'usuario' => $dadosPayload,
            'token' => $jwtToken
        ];
    }

    public function registar(array $dados): void
    {
        $nome = trim($dados['nome'] ?? '');
        $email = trim($dados['email'] ?? '');
        $senha = $dados['password'] ?? '';
        $senhaConfirmation = $dados['password_confirmation'] ?? '';
        $telefone = $dados['telefone'] ?? null;
        $dataNascimento = $dados['data_nascimento'] ?? null;

        $dadosCriacao = [
            'nome' => $nome,
            'email' => $email,
            'senha' => $senha,
            'senha_confirmation' => $senhaConfirmation,
            'telefone' => $telefone,
            'data_nascimento' => $dataNascimento
        ];

        $this->usuarioService->cadastrar($dadosCriacao, [Papel::PASSAGEIRO]);
    }
}
