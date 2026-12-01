<?php

namespace Repositories;

use PDO;
use Exception;
use Models\{Usuario, UsuarioPapeis, Papel};

class UsuarioRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function paginate(int $limite = 10, int $pagina = 1, ?string $search = null, ?string $papelId = null): array
    {
        $offset = ($pagina - 1) * $limite;
        $whereClauses = [];
        $params = [];

        if (!empty($search)) {
            $whereClauses[] = "(u.nome LIKE :search OR u.email LIKE :search)";
            $params['search'] = "%{$search}%";
        }

        if (!empty($papelId)) {
            $whereClauses[] = "EXISTS (SELECT 1 FROM usuario_papeis up WHERE up.usuario_id = u.id AND up.papel_id = :papel_id AND up.ativo = 1)";
            $params['papel_id'] = (int)$papelId;
        }

        $whereSql = count($whereClauses) > 0 ? "WHERE " . implode(" AND ", $whereClauses) : "";

        $sqlCount = "SELECT COUNT(*) FROM usuario u {$whereSql}";
        $stmtCount = $this->pdo->prepare($sqlCount);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $sql = "SELECT u.* FROM usuario u {$whereSql} ORDER BY u.id DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(":{$key}", $val);
        }
        $stmt->bindValue(':limit', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($usuarios as &$usuario) {
            $usuario['papeis'] = $this->getPapeisPorUsuarioId($usuario['id']);
        }

        return [
            'data' => $usuarios,
            'total' => $total,
            'pagina' => $pagina,
            'limite' => $limite
        ];
    }

    public function findById(int $id): ?Usuario
    {
        $sql = "SELECT * FROM usuario WHERE id = :id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $usuario = Usuario::fromArray($row);
        $usuario->setUsuarioPapeis($this->getUsuarioPapeisPorUsuarioId((int) $row['id'], true, $usuario));

        return $usuario;
    }

    /**
     * @return Papel[]
     */
    public function getPapeisPorUsuarioId(int $usuarioId): array
    {
        $sql = "SELECT p.id, p.descricao, p.ativo
                FROM papel p
                JOIN usuario_papeis up ON p.id = up.papel_id
                WHERE up.usuario_id = :usuario_id AND up.ativo = 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['usuario_id' => $usuarioId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $row): Papel => Papel::fromArray($row),
            $rows
        );
    }

    public function findByEmail(string $email): ?Usuario
    {
        $sql = "SELECT * FROM usuario WHERE email = :email LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $usuario = Usuario::fromArray($row);
        $usuario->setUsuarioPapeis($this->getUsuarioPapeisPorUsuarioId((int) $row['id'], true, $usuario));

        return $usuario;
    }

    // public function getPapeisPorUsuarioId(int $usuarioId): array
    // {
    //     $sql = "SELECT p.* FROM papel p 
    //             JOIN usuario_papeis up ON p.id = up.papel_id 
    //             WHERE up.usuario_id = :usuario_id AND up.ativo = 1";
    //     $stmt = $this->pdo->prepare($sql);
    //     $stmt->execute(['usuario_id' => $usuarioId]);
    //     return $stmt->fetchAll(PDO::FETCH_ASSOC);
    // }

    /**
     * @return UsuarioPapeis[]
     */
    public function getUsuarioPapeisPorUsuarioId(int $usuarioId, bool $apenasAtivos = true, ?Usuario $usuario = null): array
    {
        $sql = "SELECT
                up.id,
                up.usuario_id,
                up.papel_id,
                up.data_hora_inicio,
                up.data_hora_fim,
                up.ativo,
                p.descricao AS papel_descricao,
                p.ativo AS papel_ativo
            FROM usuario_papeis up
            INNER JOIN papel p ON p.id = up.papel_id
            WHERE up.usuario_id = :usuario_id";

        if ($apenasAtivos) {
            $sql .= " AND up.ativo = 1";
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['usuario_id' => $usuarioId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $vinculos = [];
        foreach ($rows as $row) {
            $papel = Papel::fromArray([
                'id' => $row['papel_id'] ?? null,
                'descricao' => $row['papel_descricao'] ?? '',
                'ativo' => $row['papel_ativo'] ?? true,
            ]);

            $vinculos[] = UsuarioPapeis::fromArray([
                'id'               => $row['id'] ?? null,
                'usuario_id'       => $row['usuario_id'] ?? $usuarioId,
                'usuario'          => $usuario,
                'data_hora_inicio' => $row['data_hora_inicio'] ?? null,
                'data_hora_fim'    => $row['data_hora_fim'] ?? null,
                'ativo'            => $row['ativo'] ?? true,
                'papel'            => $papel,
            ]);
        }

        return $vinculos;
    }

    public function create(array $dados, array $papeisIds = []): bool
    {
        try {
            $this->pdo->beginTransaction();

            // Gera um salt seguro único para o usuário
            $salt = bin2hex(random_bytes(16));
            // Combina a senha com o salt e cria o hash seguro do PHP
            $senhaHash = password_hash($dados['senha'] . $salt, PASSWORD_DEFAULT);

            $sql = "INSERT INTO usuario (nome, email, senha, salt, telefone, data_nascimento, criado_at, atualizado_at) 
                    VALUES (:nome, :email, :senha, :salt, :telefone, :data_nascimento, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'nome' => $dados['nome'],
                'email' => $dados['email'],
                'senha' => $senhaHash,
                'salt' => $salt,
                'telefone' => $dados['telefone'] ?? null,
                'data_nascimento' => $dados['data_nascimento'] ?? null
            ]);

            $usuarioId = (int)$this->pdo->lastInsertId();

            if (!empty($papeisIds)) {
                $sqlPivot = "INSERT INTO usuario_papeis (usuario_id, papel_id, data_hora_inicio, ativo) VALUES (:usuario_id, :papel_id, NOW(), 1)";
                $stmtPivot = $this->pdo->prepare($sqlPivot);
                foreach ($papeisIds as $papelId) {
                    $stmtPivot->execute([
                        'usuario_id' => $usuarioId,
                        'papel_id' => $papelId
                    ]);
                }
            }

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $dados, array $papeisIds = []): bool
    {
        try {
            $this->pdo->beginTransaction();

            $fields = [
                "nome = :nome",
                "email = :email",
                "telefone = :telefone",
                "data_nascimento = :data_nascimento",
                "atualizado_at = CURRENT_TIMESTAMP"
            ];
            $params = [
                'id' => $id,
                'nome' => $dados['nome'],
                'email' => $dados['email'],
                'telefone' => $dados['telefone'] ?? null,
                'data_nascimento' => $dados['data_nascimento'] ?? null
            ];

            // Se uma nova senha foi informada, atualiza o salt e a senha com hash
            if (!empty($dados['senha'])) {
                $salt = bin2hex(random_bytes(16));
                $senhaHash = password_hash($dados['senha'] . $salt, PASSWORD_DEFAULT);

                $fields[] = "senha = :senha";
                $fields[] = "salt = :salt";
                $params['senha'] = $senhaHash;
                $params['salt'] = $salt;
            }

            $sql = "UPDATE usuario SET " . implode(", ", $fields) . " WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            $papeisAtuais = $this->getPapeisPorUsuarioId($id);

            $papeisAtuaisIds = array_values(array_filter(array_map(
                static function ($item): ?int {
                    if (is_object($item)) {
                        // Se for UsuarioPapeis com getPapel():
                        if (method_exists($item, 'getPapel') && $item->getPapel() !== null) {
                            return $item->getPapel()->getId();
                        }
                        // Se já for Papel direto:
                        if (method_exists($item, 'getId')) {
                            return $item->getId();
                        }
                    }
                    return null;
                },
                $papeisAtuais
            ), static fn(?int $v): bool => $v !== null));

            $papeisIds = array_values(array_unique(array_map('intval', $papeisIds)));

            $removerIds = array_diff($papeisAtuaisIds, $papeisIds);
            if (!empty($removerIds)) {
                $sqlDesativar = "UPDATE usuario_papeis SET ativo = 0, data_hora_fim = NOW() WHERE usuario_id = :usuario_id AND papel_id = :papel_id";
                $stmtDesativar = $this->pdo->prepare($sqlDesativar);
                foreach ($removerIds as $papelId) {
                    $stmtDesativar->execute(['usuario_id' => $id, 'papel_id' => $papelId]);
                }
            }

            foreach ($papeisIds as $papelId) {
                if (!in_array($papelId, $papeisAtuaisIds)) {
                    $sqlCheck = "SELECT id FROM usuario_papeis WHERE usuario_id = :usuario_id AND papel_id = :papel_id LIMIT 1";
                    $stmtCheck = $this->pdo->prepare($sqlCheck);
                    $stmtCheck->execute(['usuario_id' => $id, 'papel_id' => $papelId]);
                    if ($stmtCheck->fetch()) {
                        $sqlReativar = "UPDATE usuario_papeis SET ativo = 1, data_hora_inicio = NOW(), data_hora_fim = NULL WHERE usuario_id = :usuario_id AND papel_id = :papel_id";
                        $stmtReativar = $this->pdo->prepare($sqlReativar);
                        $stmtReativar->execute(['usuario_id' => $id, 'papel_id' => $papelId]);
                    } else {
                        $sqlAttach = "INSERT INTO usuario_papeis (usuario_id, papel_id, data_hora_inicio, ativo) VALUES (:usuario_id, :papel_id, NOW(), 1)";
                        $stmtAttach = $this->pdo->prepare($sqlAttach);
                        $stmtAttach->execute(['usuario_id' => $id, 'papel_id' => $papelId]);
                    }
                }
            }

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM usuario WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    public function autocompleteMotoristas(string $term, ?int $currentUsuarioId = null): array
    {
        $sql = "SELECT u.id, u.nome, u.email FROM usuario u
                JOIN usuario_papeis up ON u.id = up.usuario_id
                JOIN papel p ON up.papel_id = p.id
                WHERE p.descricao = 'Motorista'
                  AND p.ativo = 1
                  AND up.ativo = 1
                  AND (up.data_hora_fim IS NULL OR up.data_hora_fim > NOW())
                  AND (NOT EXISTS (SELECT 1 FROM motorista m WHERE m.usuario_id = u.id) " . ($currentUsuarioId ? "OR u.id = :current_id" : "") . ")
                  AND (u.nome LIKE :term OR u.email LIKE :term)
                LIMIT 8";

        $stmt = $this->pdo->prepare($sql);
        if ($currentUsuarioId) {
            $stmt->bindValue(':current_id', $currentUsuarioId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':term', "%{$term}%");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
