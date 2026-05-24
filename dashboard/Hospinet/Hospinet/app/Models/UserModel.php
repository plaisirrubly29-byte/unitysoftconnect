<?php
namespace App\Models;

class UserModel extends BaseModel {
    protected string $table = 'utilisateur';

    public function countAll(): int {
        $stmt = $this->pdo->query("SELECT COUNT(*) as c FROM `{$this->table}`");
        $row = $stmt->fetch();
        return (int) ($row['c'] ?? 0);
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id_utilisateur = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM `{$this->table}`");
        return $stmt->fetchAll();
    }

    public function create(array $data): bool {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO `{$this->table}` ($columns) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool {
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "`$key` = :$key";
        }
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $set) . " WHERE id_utilisateur = :id_utilisateur";
        $data['id_utilisateur'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id_utilisateur = :id");
        return $stmt->execute(['id' => $id]);
    }
}
