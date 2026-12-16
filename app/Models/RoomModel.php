<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\DomainError;
use GymFlow\Core\Model;

/** Student C — `rooms`. */
final class RoomModel extends Model
{
    public function listAll(): array
    {
        return array_map(static fn(array $r): array => ['id' => (int) $r['id'], 'name' => $r['name'], 'capacity' => (int) $r['capacity']], $this->all('SELECT id, name, capacity FROM rooms ORDER BY id ASC'));
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT id, name, capacity FROM rooms WHERE id = ?', [$id]);
    }

    public function count(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM rooms');
    }

    public function save(int $id, string $name, int $capacity): int
    {
        if ($id > 0) {
            if (!$this->find($id)) {
                throw new DomainError('Room not found.', 404);
            }
            $this->run('UPDATE rooms SET name = ?, capacity = ? WHERE id = ?', [$name, $capacity, $id]);
            return $id;
        }
        $this->run('INSERT INTO rooms (name, capacity) VALUES (?, ?)', [$name, $capacity]);
        return $this->insertId();
    }

    /** Only rooms never used by a class template can be removed (foreign key would refuse otherwise). */
    public function delete(int $id): void
    {
        if ($this->value('SELECT id FROM class_templates WHERE room_id = ? LIMIT 1', [$id]) !== null) {
            throw new DomainError('This room is used by scheduled classes and cannot be deleted.', 409);
        }
        $this->run('DELETE FROM rooms WHERE id = ?', [$id]);
    }
}
