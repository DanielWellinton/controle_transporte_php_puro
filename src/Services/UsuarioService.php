<?php

namespace Services;

class UsuarioService
{
    private \UsuarioRepository $usuarioRepository;

    public function __construct(\UsuarioRepository $usuarioRepository)
    {
        $this->usuarioRepository = $usuarioRepository;
    }

    public function listarPaginado(?string $search, ?string $papelId, int $pagina = 1, int $limite = 10): array
    {
        return $this->usuarioRepository->paginate($limite, $pagina, $search, $papelId);
    }

    public function listarPapeisAtivos(): array
    {
        return $this->usuarioRepository->getAllPapeisAtivos();
    }

    public function buscarPorId(int $id): ?array
    {
        return $this->usuarioRepository->findById($id);
    }

    public function cadastrar(array $dados, array $papeisIds = []): void
    {
        $nome = trim($dados['nome'] ?? '');
        $email = trim($dados['email'] ?? '');
        $senha = $dados['senha'] ?? '';
        $senhaConfirmacao = $dados['senha_confirmation'] ?? '';

        if (empty($nome) || empty($email) || empty($senha)) {
            throw new \InvalidArgumentException('Preencha todos os campos obrigatórios.');
        }

        $this->validacaoSenha($senha, $senhaConfirmacao);
        $this->validacaoEmailUnico($email);

        $dadosCriacao = [
            'nome' => $nome,
            'email' => $email,
            'senha' => $senha,
            'telefone' => $dados['telefone'] ?? null,
            'data_nascimento' => $dados['data_nascimento'] ?? null
        ];

        $this->usuarioRepository->create($dadosCriacao, $papeisIds);
    }

    public function atualizar(int $id, array $dados, array $papeisIds = []): void
    {
        $usuario = $this->buscarPorId($id);
        $nome = trim($dados['nome'] ?? '');
        $email = trim($dados['email'] ?? '');
        $senha = $dados['senha'] ?? '';
        $senhaConfirmacao = $dados['senha_confirmation'] ?? '';

        if ($id <= 0 || empty($nome) || empty($email)) {
            throw new \InvalidArgumentException('Dados inválidos para atualização.');
        }

        $this->validacaoSenha($senha, $senhaConfirmacao);
        $this->validacaoEmailUnico($email, $id);

        $dadosAtualizacao = [
            'nome' => $nome,
            'email' => $email,
            'senha' => $senha,
            'telefone' => $dados['telefone'] ?? null,
            'data_nascimento' => $dados['data_nascimento'] ?? null
        ];

        $this->usuarioRepository->update($id, $dadosAtualizacao, $papeisIds);
    }

    public function excluir(int $id, int $usuarioLogadoId): void
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException('ID de usuário inválido.');
        }

        if ($id === $usuarioLogadoId) {
            throw new \InvalidArgumentException('Você não pode excluir sua própria conta.');
        }

        $this->usuarioRepository->delete($id);
    }

    public function autocompleteMotoristas(string $term, ?int $currentUsuarioId = null): array
    {
        if (empty($term)) {
            return [];
        }

        return $this->usuarioRepository->autocompleteMotoristas($term, $currentUsuarioId);
    }

    private function validacaoSenha(string $senha, string $senhaConfirmacao): void
    {
        if (empty($senha)){
            throw new \InvalidArgumentException('Preencha todos os campos obrigatórios.');            
        }
        if ($senha !== $senhaConfirmacao) {
            throw new \InvalidArgumentException('As senhas não coincidem.');
        }
    }

    private function validacaoEmailUnico(string $email, ?int $id = null): void
    {
        $usuarioExistente = $this->usuarioRepository->findByEmail($email);
        if ($usuarioExistente) {
            if (is_null($id)) {
                throw new \InvalidArgumentException('Este e-mail já está cadastrado.');
            } elseif ($id !== $usuarioExistente['id']) {
                throw new \InvalidArgumentException('Este e-mail já está em uso por outro usuário.');
            }
        }
    }

    public function atualizarSenha(string $email, string $senhaAtual, string $senha, string $senhaConfirmacao): void
    {
        $usuarioVerificado = $this->verificarCredenciais($email, $senhaAtual);
        if (is_null($usuarioVerificado))
        {
            throw new \InvalidArgumentException('Senha incorreta para atualização.');
        }
        $this->validacaoSenha($senha, $senhaConfirmacao);
        $usuarioVerificado['senha'] = $senha;
        $usuarioVerificado['senha_confirmation'] = $senha;
        $papeis = $this->usuarioRepository->getPapeisPorUsuarioId($usuarioVerificado['id']);
        $papeisIds = array_column($papeis, 'id');
        $this->atualizar($usuarioVerificado['id'], $usuarioVerificado, $papeisIds);
    }

    public function verificarCredenciais(string $email, string $senha): ?array
    {
        $usuario = $this->usuarioRepository->findByEmail($email);
        if (!$usuario) {
            return null;
        }

        // Valida combinando a senha inserida com o salt guardado na base de dados
        if (password_verify($senha . $usuario['salt'], $usuario['senha'])) {
            return $usuario;
        }

        return null;
    }
}