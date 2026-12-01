<?php

namespace Controllers;
use Config\Database;
use Repositories\PapelRepository;
use Services\UsuarioService;
use Repositories\UsuarioRepository;

class UsuarioController
{
    private UsuarioService $usuarioService;
    private UsuarioRepository $usuarioRepository;
    private PapelRepository $papelRepository;

    public function __construct()
    {
        $pdo = Database::conectar();
        $this->usuarioRepository = new UsuarioRepository($pdo);
        $this->papelRepository = new PapelRepository($pdo);
        $this->usuarioService = new UsuarioService($this->usuarioRepository);
    }

    public function index(): void
    {
        $search = $_GET['search'] ?? null;
        $papelId = $_GET['papel_id'] ?? null;
        $pagina = isset($_GET['page']) ? (int) $_GET['page'] : 1;

        $resultado = $this->usuarioService->listarPaginado($search, $papelId, $pagina, 10);
        $papeis = $this->papelRepository->findAllAtivos();

        view('usuarios.index', [
            'usuarios' => $resultado,
            'papeis' => $papeis
        ]);
    }

    public function create(): void
    {
        $papeis = $this->papelRepository->findAllAtivos();
        view('usuarios.create', ['papeis' => $papeis]);
    }

    public function store(): void
    {
        try {
            $this->usuarioService->cadastrar($_POST, $_POST['papeis'] ?? []);
            $_SESSION['success'] = 'Usuário cadastrado com sucesso!';
            header('Location: /usuarios');
            exit;
        } catch (\InvalidArgumentException $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: /usuarios/create');
            exit;
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Erro ao cadastrar usuário.';
            header('Location: /usuarios/create');
            exit;
        }
    }

    public function edit(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $usuario = $this->usuarioService->buscarPorId($id);

        if (!$usuario) {
            $_SESSION['error'] = 'Usuário não encontrado.';
            header('Location: /usuarios');
            exit;
        }

        $papeis = $this->papelRepository->findAllAtivos();
        $papeisUsuarioIds = array_map(
            static fn($item) => is_object($item) ? $item->getId() : ($item['id'] ?? null),
            $usuario->getPapeisAtivos()
        );
        view('usuarios.edit', [
            'usuario' => $usuario,
            'papeis' => $papeis,
            'papeisUsuario' => $papeisUsuarioIds
        ]);
    }

    public function update(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        try {
            $this->usuarioService->atualizar($id, $_POST, $_POST['papeis'] ?? []);
            $_SESSION['success'] = 'Usuário atualizado com sucesso!';
            header('Location: /usuarios');
            exit;
        } catch (\InvalidArgumentException $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: /usuarios/edit?id=' . $id);
            exit;
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Erro ao atualizar usuário.';
            header('Location: /usuarios/edit?id=' . $id);
            exit;
        }
    }

    public function destroy(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $usuarioLogadoId = $_SESSION['usuario']['id'] ?? 0;

        try {
            $this->usuarioService->excluir($id, $usuarioLogadoId);
            $_SESSION['success'] = 'Usuário removido com sucesso!';
        } catch (\InvalidArgumentException $e) {
            $_SESSION['error'] = $e->getMessage();
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Erro ao remover usuário.';
        }

        header('Location: /usuarios');
        exit;
    }

    public function autocomplete(): void
    {
        header('Content-Type: application/json');

        $term = $_GET['q'] ?? '';
        $currentUsuarioId = isset($_GET['current_usuario_id']) ? (int) $_GET['current_usuario_id'] : null;

        $usuarios = $this->usuarioService->autocompleteMotoristas($term, $currentUsuarioId);
        echo json_encode($usuarios);
        exit;
    }

    public function profile(): void
    {
        $id = isset($_SESSION['usuario']['id']) ? (int) $_SESSION['usuario']['id'] : 0;
        $usuario = $this->usuarioService->buscarPorId($id);

        if (!$usuario) {
            $_SESSION['error'] = 'Usuário não encontrado.';
            header('Location: /errors/403');
            exit;
        }

        view('usuarios.profile', [
            'usuario' => $usuario,
        ]);
        if (isset($_SESSION['profile-updated'])) unset($_SESSION['profile-updated']);
        if (isset($_SESSION['password-updated'])) unset($_SESSION['password-updated']);
    }

    public function atualizarPerfil()
    {
        $id = $_SESSION['usuario']['id'];
        $papeis = $this->usuarioRepository->getPapeisPorUsuarioId($id);
        $papeisUsuario = array_column($papeis, 'id');

        try {
            $this->usuarioService->atualizar($id, $_POST, $papeisUsuario);
            $_SESSION['success'] = 'Perfil atualizado com sucesso!';
            $_SESSION['profile-updated'] = true;
        } catch (\InvalidArgumentException $e) {
            $_SESSION['error'] = $e->getMessage();
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Erro ao atualizar perfil.';
        }
        header('Location: /usuarios/profile');
    }

    public function atualizarSenha()
    {
        $email = $_SESSION['usuario']['email'];
        $senhaAtual = $_POST['senha_atual'];
        $senha = $_POST['senha'];
        $senhaConfirmacao = $_POST['senha_confirmation'];
        
        try {
            $this->usuarioService->atualizarSenha($email, $senhaAtual, $senha, $senhaConfirmacao);
            $_SESSION['success'] = 'Senha atualizada com sucesso!';
            $_SESSION['password-updated'] = true;
        } catch (\Exception $e) {
            unset($_SESSION['password-updated']);
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: /usuarios/profile');
    }
}