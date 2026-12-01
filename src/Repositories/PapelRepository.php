<?php

namespace Repositories;

use Models\Papel;
use PDO;

class PapelRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * @return Papel[]
     */
    public function findAllAtivos(): array
    {
        $sql = "SELECT * FROM papel WHERE ativo = 1 ORDER BY descricao ASC";
        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $row): Papel => Papel::fromArray($row),
            $rows
        );
    }
}