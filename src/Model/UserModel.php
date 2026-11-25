<?php

declare(strict_types=1);

namespace Model;

use PDO;

class UserModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
            return;
        }

        $host = getenv('PIEPHP_DB_HOST') ?: '127.0.0.1';
        $database = getenv('PIEPHP_DB_NAME') ?: 'piephp';
        $username = getenv('PIEPHP_DB_USER') ?: 'root';
        $password = getenv('PIEPHP_DB_PASSWORD') ?: '';
        $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

        $this->pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public function create(string $email, string $passwordHash): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (email, password) VALUES (:email, :password)'
        );
        $statement->execute([
            'email' => $email,
            'password' => $passwordHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function read(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, password FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function update(int $id, array $fields): bool
    {
        $allowedFields = ['email', 'password'];
        $updates = [];
        $values = ['id' => $id];

        foreach ($fields as $field => $value) {
            if (in_array($field, $allowedFields, true)) {
                $updates[] = "{$field} = :{$field}";
                $values[$field] = $value;
            }
        }

        if ($updates === []) {
            return false;
        }

        $sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $statement = $this->pdo->prepare($sql);

        return $statement->execute($values);
    }

    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM users WHERE id = :id');

        return $statement->execute(['id' => $id]);
    }

    public function readAll(): array
    {
        $statement = $this->pdo->query('SELECT id, email FROM users ORDER BY id');

        return $statement->fetchAll();
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, password FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }
}
