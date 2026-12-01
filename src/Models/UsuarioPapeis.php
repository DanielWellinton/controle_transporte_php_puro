<?php

namespace Models;
use DateTime;
class UsuarioPapeis extends Model
{
    private int $id;
    private DateTime $dataHoraInicio;
    private ?DateTime $dataHoraFim;
    private bool $ativo;
    private Usuario $usuario;
    private Papel $papel;

    public function __construct(
        ?int $id = null,
        ?\DateTime $dataHoraInicio = null,
        ?\DateTime $dataHoraFim = null,
        bool $ativo = true,
        ?Usuario $usuario = null,
        ?Papel $papel = null
    ) {
        $this->id = $id;
        $this->dataHoraInicio = $dataHoraInicio;
        $this->dataHoraFim = $dataHoraFim;
        $this->ativo = $ativo;
        $this->usuario = $usuario;
        $this->papel = $papel;
    }

    public static function fromArray(array $dados): self
    {
        $inicio = null;
        if (!empty($dados['data_hora_inicio'])) {
            $inicio = $dados['data_hora_inicio'] instanceof \DateTime
                ? $dados['data_hora_inicio']
                : new \DateTime((string) $dados['data_hora_inicio']);
        }

        $fim = null;
        if (!empty($dados['data_hora_fim'])) {
            $fim = $dados['data_hora_fim'] instanceof \DateTime
                ? $dados['data_hora_fim']
                : new \DateTime((string) $dados['data_hora_fim']);
        }

        $usuario = null;
        if (($dados['usuario'] ?? null) instanceof Usuario) {
            $usuario = $dados['usuario'];
        } elseif (isset($dados['usuario_id'])) {
            $usuario = new Usuario(id: (int) $dados['usuario_id']);
        }

        $papel = null;
        if (($dados['papel'] ?? null) instanceof Papel) {
            $papel = $dados['papel'];
        } elseif (isset($dados['papel_id'])) {
            $papel = Papel::fromArray([
                'id' => $dados['papel_id'],
                'descricao' => $dados['papel_descricao'] ?? $dados['descricao'] ?? '',
                'ativo' => $dados['papel_ativo'] ?? $dados['ativo'] ?? true,
            ]);
        }

        return new self(
            id: isset($dados['id']) ? (int) $dados['id'] : null,
            dataHoraInicio: $inicio,
            dataHoraFim: $fim,
            ativo: isset($dados['ativo']) ? (bool) $dados['ativo'] : true,
            usuario: $usuario,
            papel: $papel
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'usuario_id' => $this->usuario?->getId(),
            'papel_id' => $this->papel?->getId(),
            'data_hora_inicio' => $this->dataHoraInicio?->format('Y-m-d H:i:s'),
            'data_hora_fim' => $this->dataHoraFim?->format('Y-m-d H:i:s'),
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

    public function getDataHoraInicio(): DateTime
    {
        return $this->dataHoraInicio;
    }

    public function setDataHoraInicio(DateTime $dataHoraInicio): void
    {
        $this->dataHoraInicio = $dataHoraInicio;
    }

    public function getDataHoraFim(): ?DateTime
    {
        return $this->dataHoraFim;
    }

    public function setDataHoraFim(?DateTime $dataHoraFim = null): void
    {
        $this->dataHoraFim = $dataHoraFim;
    }

    public function getAtivo(): bool
    {
        return $this->ativo;
    }

    public function setAtivo(bool $ativo): void
    {
        $this->ativo = $ativo;
    }

    public function getUsuario(): Usuario
    {
        return $this->usuario;
    }

    public function setUsuario(Usuario $usuario): void
    {
        $this->usuario = $usuario;
    }

    public function getPapel(): Papel
    {
        return $this->papel;
    }

    public function setPapel(Papel $papel): void
    {
        $this->papel = $papel;
    }
}