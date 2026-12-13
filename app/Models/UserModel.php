<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Model;


final class UserModel extends Model
{
    public function findByEmail(string $email): ?array
    {
        return $this->one(
            'SELECT id, email, password_hash, role, failed_logins, locked_until FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1',
            [$email]
        );
    }

    public function findById(int $id): ?array
    {
        return $this->one('SELECT id, email, role, created_at FROM users WHERE id = ? LIMIT 1', [$id]);
    }

    public function emailTaken(string $email, int $exceptId = 0): bool
    {
        return $this->value('SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1', [$email, $exceptId]) !== null;
    }

    public function create(string $email, string $passwordHash, string $role): int
    {
        $this->run('INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)', [$email, $passwordHash, $role]);
        return $this->insertId();
    }

    public function updateEmail(int $id, string $email): void
    {
        $this->run('UPDATE users SET email = ? WHERE id = ?', [$email, $id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->run('UPDATE users SET password_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?', [$hash, $id]);
    }

    public function recordFailedLogin(int $id, int $fails, ?int $lockSeconds): void
    {
        if ($lockSeconds !== null) {
            $this->run('UPDATE users SET failed_logins = ?, locked_until = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE id = ?', [$fails, $lockSeconds, $id]);
        } else {
            $this->run('UPDATE users SET failed_logins = ?, locked_until = NULL WHERE id = ?', [$fails, $id]);
        }
    }

    public function clearFailedLogins(int $id): void
    {
        $this->run('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?', [$id]);
    }

    /** Seconds remaining on an active lock, 0 when not locked. Uses the DB clock so PHP/MySQL timezones cannot disagree. */
    public function lockRemainingSeconds(int $id): int
    {
        return max(0, (int) $this->value('SELECT TIMESTAMPDIFF(SECOND, NOW(), locked_until) FROM users WHERE id = ? AND locked_until IS NOT NULL', [$id]));
    }

    
    public function sessionProfile(int $userId): ?array
    {
        $user = $this->findById($userId);
        if (!$user) {
            return null;
        }
        $p = [
            'id' => (int) $user['id'], 'email' => $user['email'], 'role' => $user['role'],
            'name' => ucfirst($user['role']) . ' User', 'credits' => 0, 'plan' => null, 'status' => 'active',
            'phone' => '', 'emergency' => '', 'joined' => substr((string) $user['created_at'], 0, 10),
            'startDate' => null, 'endDate' => null, 'pendingPlan' => null,
        ];
        if ($user['role'] === 'admin') {
            $p['name'] = 'Admin User';
        } elseif ($user['role'] === 'reception') {
            $p['name'] = 'Reception Staff';
        } elseif ($user['role'] === 'trainer') {
            if ($t = (new TrainerModel())->summary($userId)) {
                $p['name'] = $t['full_name'];
                $p['specialty'] = $t['specialty'];
                $p['status'] = $t['status'];
            }
        } elseif ($user['role'] === 'member') {
            if ($m = (new MemberModel())->summary($userId)) {
                $p['name'] = $m['full_name'];
                $p['phone'] = $m['phone'] ?? '';
                $p['emergency'] = $m['emergency_contact'] ?? '';
                $p['credits'] = (int) $m['credits'];
                $p['status'] = $m['status'];
                $p['joined'] = $m['joined_at'];
            }
            if ($s = (new SubscriptionModel())->latestForMember($userId)) {
                $p['subscriptionId'] = (int) $s['id'];
                $p['planId'] = (int) $s['plan_id'];
                $p['planSlug'] = $s['plan_slug'];
                $p['plan'] = $s['plan_name'];
                $p['startDate'] = $s['start_date'];
                $p['endDate'] = $s['end_date'];
                if (in_array($s['status'], ['active', 'frozen', 'expiring'], true)) {
                    $p['status'] = $s['status'];
                }
            }
            $p['pendingPlan'] = (new PaymentModel())->pendingPlanName($userId);
        }
        return $p;
    }
}
