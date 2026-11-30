<?php

class Usuario extends Model
{
    private int $id;
    private string $nome;
    private string $senha;
    private string $email;
    private string $telefone;
    private DateTime $dataNascimento;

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

    public function __construct(
        ?int $id = null,
        string $nome = '',
        string $email = '',
        ?string $telefone = null,
        ?\DateTime $dataNascimento = null,
        string $senha = ''
    ) {
        $this->id = $id;
        $this->nome = $nome;
        $this->email = $email;
        $this->telefone = $telefone;
        $this->dataNascimento = $dataNascimento;
        $this->senha = $senha;
    }

    public static function fromArray(array $dados): self
    {
        $dataNascimento = null;
        if (!empty($dados['data_nascimento'])) {
            $dataNascimento = $dados['data_nascimento'] instanceof \DateTime
                ? $dados['data_nascimento']
                : new \DateTime((string) $dados['data_nascimento']);
        }

        return new self(
            id: isset($dados['id']) ? (int) $dados['id'] : null,
            nome: (string) ($dados['nome'] ?? ''),
            email: (string) ($dados['email'] ?? ''),
            telefone: isset($dados['telefone']) ? (string) $dados['telefone'] : null,
            dataNascimento: $dataNascimento,
            senha: (string) ($dados['senha'] ?? ''),
        );
    }
}
