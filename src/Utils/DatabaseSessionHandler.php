<?php
declare(strict_types=1);

namespace App\Utils;

use App\Config\Database;
use PDO;
use PDOException;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private PDO $connection;
    private ?string $existingId = null;

    public function __construct(private readonly int $lifetime)
    {
    }

    public function open(string $path, string $name): bool
    {
        $this->connection = Database::getConnection();

        try {
            $this->connection->query('SELECT id FROM web_session LIMIT 0');
        } catch (PDOException $error) {
            if ($error->getCode() !== '42S02') {
                throw $error;
            }

            $this->connection->exec(
                'CREATE TABLE IF NOT EXISTS web_session (
                    id VARBINARY(128) PRIMARY KEY,
                    payload MEDIUMBLOB NOT NULL,
                    expires_at BIGINT NOT NULL,
                    INDEX (expires_at)
                )'
            );
        }

        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        $query = $this->connection->prepare(
            'SELECT payload FROM web_session WHERE id = ? AND expires_at > ?'
        );
        $query->execute([$id, time()]);
        $payload = $query->fetchColumn();
        $this->existingId = $payload === false ? null : $id;
        return $payload === false ? '' : (string) $payload;
    }

    public function validateId(string $id): bool
    {
        $query = $this->connection->prepare(
            'SELECT 1 FROM web_session WHERE id = ? AND expires_at > ?'
        );
        $query->execute([$id, time()]);
        return $query->fetchColumn() !== false;
    }

    public function write(string $id, string $data): bool
    {
        $sql = $this->existingId === $id
            ? 'UPDATE web_session SET payload = ?, expires_at = ? WHERE id = ?'
            : 'INSERT INTO web_session (payload, expires_at, id) VALUES (?, ?, ?)';

        return $this->connection->prepare($sql)->execute([$data, time() + $this->lifetime, $id]);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->connection->prepare('UPDATE web_session SET expires_at = ? WHERE id = ?')
            ->execute([time() + $this->lifetime, $id]);
    }

    public function destroy(string $id): bool
    {
        return $this->connection->prepare('DELETE FROM web_session WHERE id = ?')->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $query = $this->connection->prepare('DELETE FROM web_session WHERE expires_at <= ?');
        return $query->execute([time()]) ? $query->rowCount() : false;
    }
}
