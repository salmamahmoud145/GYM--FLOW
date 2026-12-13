<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Model;


final class PasswordResetModel extends Model
{
    /** @return string raw token (never stored) */
    public function issue(int $userId, int $ttlMinutes): string
    {
        $raw = bin2hex(random_bytes(32));
        $this->run(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))',
            [$userId, hash('sha256', $raw), $ttlMinutes]
        );
        return $raw;
    }

    public function findValid(string $rawToken): ?array
    {
        return $this->one(
            'SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1',
            [hash('sha256', $rawToken)]
        );
    }

    public function markUsed(int $id): void
    {
        $this->run('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [$id]);
    }
}
