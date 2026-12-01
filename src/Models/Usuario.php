<?php

namespace Models;
use DateTime;
use Models\UsuarioPapeis;
class Usuario extends Model
{
    private int $id;
    private string $nome;
    private string $senha;
    private string $salt;
    private string $email;
    private string $telefone;
    private DateTime $dataNascimento;
    /** @var UsuarioPapeis[] */
    private array $usuarioPapeis;

    /** @var callable|null */
    private $loaderUsuarioPapeis;

    /**
     * @param UsuarioPapeis[] $usuarioPapeis
     */
    public function __construct(
        ?int $id = null,
        string $nome = '',
        string $email = '',
        ?string $telefone = null,
        ?\DateTime $dataNascimento = null,
        string $senha = '',
        string $salt = '',
        array $usuarioPapeis = []
    ) {
        $this->id = $id;
        $this->nome = $nome;
        $this->email = $email;
        $this->telefone = $telefone;
        $this->dataNascimento = $dataNascimento;
        $this->senha = $senha;
        $this->salt = $salt;
        $this->usuarioPapeis = $usuarioPapeis;
        $this->loaderUsuarioPapeis = null;
    }

    public static function fromArray(array $dados): self
    {
        $dataNascimento = null;
        if (!empty($dados['data_nascimento'])) {
            $dataNascimento = $dados['data_nascimento'] instanceof \DateTime
                ? $dados['data_nascimento']
                : new \DateTime((string) $dados['data_nascimento']);
        }

        $usuarioPapeis = [];
        if (!empty($dados['usuario_papeis']) && is_array($dados['usuario_papeis'])) {
            foreach ($dados['usuario_papeis'] as $item) {
                $usuarioPapeis[] = $item instanceof UsuarioPapeis
                    ? $item
                    : UsuarioPapeis::fromArray($item);
            }
        }

        return new self(
            id: isset($dados['id']) ? (int) $dados['id'] : null,
            nome: (string) ($dados['nome'] ?? ''),
            email: (string) ($dados['email'] ?? ''),
            telefone: isset($dados['telefone']) ? (string) $dados['telefone'] : null,
            dataNascimento: $dataNascimento,
            senha: (string) ($dados['senha'] ?? ''),
            salt: (string) ($dados['salt'] ?? ''),
            usuarioPapeis: $usuarioPapeis
        );
    }

    public function toArray(bool $incluirSenha = false): array
    {
        $dados = [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'data_nascimento' => $this->dataNascimento?->format('Y-m-d'),
        ];

        if ($incluirSenha) {
            $dados['senha'] = $this->senha;
        }

        return $dados;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function setNome(string $nome): void
    {
        $this->nome = $nome;
    }

    public function getSenha(): string
    {
        return $this->senha;
    }

    public function setSenha(string $senha): void
    {
        $this->senha = $senha;
    }

    public function getSalt(): string
    {
        return $this->salt;
    }

    public function setSalt(string $salt): void
    {
        $this->salt = $salt;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getTelefone(): string
    {
        return $this->telefone;
    }

    public function setTelefone(string $telefone): void
    {
        $this->telefone = $telefone;
    }

    public function getDataNascimento(): DateTime
    {
        return $this->dataNascimento;
    }

    public function setDataNascimento(DateTime $dataNascimento): void
    {
        $this->dataNascimento = $dataNascimento;
    }

    /**
     * @return UsuarioPapeis[]
     */
    public function getUsuarioPapeis(): array
    {
        if (empty($this->usuarioPapeis) && $this->loaderUsuarioPapeis !== null && $this->id !== null) {
            $this->usuarioPapeis = ($this->loaderUsuarioPapeis)($this->id);
            $this->loaderUsuarioPapeis = null;
        }

        return $this->usuarioPapeis;
    }

    /**
     * @param UsuarioPapeis[] $usuarioPapeis
     */
    public function setUsuarioPapeis(array $usuarioPapeis): void
    {
        $this->usuarioPapeis = $usuarioPapeis;
    }

    /**
     * @return Papel[]
     */
    public function getPapeisAtivos(): array
    {
        $papeis = [];

        foreach ($this->getUsuarioPapeis() as $vinculo) {
            if ($vinculo->getAtivo() && $vinculo->getPapel() !== null) {
                $papeis[] = $vinculo->getPapel();
            }
        }

        return $papeis;
    }
}
