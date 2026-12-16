<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Database;
use GymFlow\Core\Model;

/** Student C — `trainers` (profile rows; the login account lives in `users`). */
final class TrainerModel extends Model
{
    public function summary(int $userId): ?array
    {
        return $this->one('SELECT full_name, specialty, bio, status FROM trainers WHERE user_id = ? LIMIT 1', [$userId]);
    }

    public function listAll(): array
    {
        $rows = $this->all('SELECT u.id, u.email, t.full_name AS name, t.specialty, t.bio, t.status FROM trainers t JOIN users u ON u.id = t.user_id ORDER BY u.id ASC');
        return array_map(static fn(array $r): array => [
            'id' => (int) $r['id'], 'email' => $r['email'], 'name' => $r['name'],
            'specialty' => $r['specialty'] ?? '', 'bio' => $r['bio'] ?? '', 'status' => $r['status'],
        ], $rows);
    }

    public function listActive(): array
    {
        $rows = $this->all("SELECT user_id AS id, full_name AS name, specialty FROM trainers WHERE status = 'active' ORDER BY full_name ASC");
        return array_map(static fn(array $r): array => ['id' => (int) $r['id'], 'name' => $r['name'], 'specialty' => $r['specialty']], $rows);
    }

    /** Creates the user account and trainer profile atomically. */
    public function createWithAccount(string $email, string $passwordHash, string $name, string $specialty, string $bio): int
    {
        return (int) Database::transaction(function () use ($email, $passwordHash, $name, $specialty, $bio): int {
            $id = (new UserModel())->create($email, $passwordHash, 'trainer');
            $this->run("INSERT INTO trainers (user_id, full_name, specialty, bio, status) VALUES (?, ?, ?, ?, 'active')", [$id, $name, $specialty !== '' ? $specialty : null, $bio !== '' ? $bio : null]);
            return $id;
        });
    }

    public function update(int $id, string $email, string $name, string $specialty, string $bio, string $status): void
    {
        Database::transaction(function () use ($id, $email, $name, $specialty, $bio, $status): void {
            (new UserModel())->updateEmail($id, $email);
            $this->run('UPDATE trainers SET full_name = ?, specialty = ?, bio = ?, status = ? WHERE user_id = ?', [$name, $specialty !== '' ? $specialty : null, $bio !== '' ? $bio : null, $status, $id]);
        });
    }

    public function exists(int $id): bool
    {
        return $this->value('SELECT user_id FROM trainers WHERE user_id = ?', [$id]) !== null;
    }
}
