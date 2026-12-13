<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Mailer;
use GymFlow\Core\Model;


final class NotificationModel extends Model
{
    public function add(int $userId, string $type, string $body, string $channel = 'in_app'): void
    {
        $type = in_array($type, ['ok', 'info', 'warn'], true) ? $type : 'info';
        $this->run('INSERT INTO notifications (user_id, type, channel, body) VALUES (?, ?, ?, ?)', [$userId, $type, $channel, mb_substr($body, 0, 500)]);
    }

    
    public function notify(int $userId, string $type, string $body): void
    {
        $this->add($userId, $type, $body);
        $email = $this->value('SELECT email FROM users WHERE id = ?', [$userId]);
        if ($email !== null) {
            Mailer::send((string) $email, 'GymFlow notification', $body);
        }
    }

    public function forUser(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $rows = $this->all("SELECT id, type, channel, body, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT {$limit}", [$userId]);
        return array_map(static fn(array $r): array => [
            'id' => (int) $r['id'], 'type' => $r['type'], 'channel' => $r['channel'], 'text' => $r['body'],
            'is_read' => (bool) $r['is_read'], 'created_at' => $r['created_at'], 'when' => format_relative_time((string) $r['created_at']),
        ], $rows);
    }

    public function markAllRead(int $userId): void
    {
        $this->run('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
    }
}