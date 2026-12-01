<?php

namespace Models;

class Papel extends Model
{
    private int $id;
    private string $descricao;
    private bool $ativo;

    public function __construct(
        ?int $id = null,
        string $descricao = '',
        bool $ativo = true
    ) {
        $this->id = $id;
        $this->descricao = $descricao;
        $this->ativo = $ativo;
    }

    public static function fromArray(array $dados): self
    {
        return new self(
            id: isset($dados['id']) ? (int) $dados['id'] : null,
            descricao: (string) ($dados['descricao'] ?? ''),
            ativo: isset($dados['ativo']) ? (bool) $dados['ativo'] : true
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'descricao' => $this->descricao,
            'ativo' => $this->ativo,
        ];
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function setDescricao(string $descricao): void
    {
        $this->descricao = $descricao;
    }

    public function getAtivo(): bool
    {
        return $this->ativo;
    }

    public function setAtivo(bool $ativo): void
    {
        $this->ativo = $ativo;
    }
}