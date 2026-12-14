<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Config;
use GymFlow\Core\Database;
use GymFlow\Core\Model;


final class PlanModel extends Model
{
    /** @return array[] public shape consumed by plans pages/JS */
    public function listForDisplay(bool $includeInactive = false): array
    {
        $sql = 'SELECT id, slug, name, price, duration_days, tagline, perks, is_popular, is_active FROM membership_plans'
            . ($includeInactive ? '' : ' WHERE is_active = 1') . ' ORDER BY id ASC';
        return array_map(function (array $r): array {
            $perks = str_replace(["\r\n", '\\n'], "\n", (string) ($r['perks'] ?? ''));
            $days = (int) $r['duration_days'];
            return [
                'id' => (int) $r['id'], 'slug' => $r['slug'], 'name' => $r['name'],
                'price' => number_format((float) $r['price'], 2, '.', ''),   // display only; the DB value stays DECIMAL
                'duration_days' => $days, 'period' => $days === 30 ? 'month' : ($days . ' days'),
                'tagline' => $r['tagline'] ?? '', 'perks' => array_values(array_filter(array_map('trim', explode("\n", $perks)))),
                'popular' => (bool) $r['is_popular'], 'is_active' => (bool) $r['is_active'],
            ];
        }, $this->all($sql));
    }

    
    public function find(string|int $identifier, bool $onlyActive = true): ?array
    {
        $identifier = (string) $identifier;
        return $this->one(
            'SELECT id, slug, name, price, duration_days FROM membership_plans
             WHERE (id = ? OR LOWER(slug) = LOWER(?) OR LOWER(name) = LOWER(?))' . ($onlyActive ? ' AND is_active = 1' : '') . ' LIMIT 1',
            [ctype_digit($identifier) ? (int) $identifier : 0, $identifier, $identifier]
        );
    }

    public function firstActive(): ?array
    {
        return $this->one('SELECT id, slug, name, price, duration_days FROM membership_plans WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
    }

    public function creditsFor(string $slug): int
    {
        return (int) (Config::get('plans.by_slug')[strtolower($slug)] ?? Config::get('plans.default', 8));
    }

    public function save(int $id, string $name, string $price, int $durationDays, ?string $tagline, string $perksText, bool $popular): int
    {
        return (int) Database::transaction(function () use ($id, $name, $price, $durationDays, $tagline, $perksText, $popular): int {
            if ($popular) {
                $this->pdo()->exec('UPDATE membership_plans SET is_popular = 0');
            }
            if ($id > 0) {
                $this->run('UPDATE membership_plans SET name = ?, price = ?, duration_days = ?, tagline = ?, perks = ?, is_popular = ? WHERE id = ?', [$name, $price, $durationDays, $tagline, $perksText, (int) $popular, $id]);
                return $id;
            }
            $slug = trim(strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $name)), '-') ?: 'plan';
            if ($this->value('SELECT id FROM membership_plans WHERE slug = ?', [$slug]) !== null) {
                $slug .= '-' . substr((string) time(), -4);
            }
            $this->run('INSERT INTO membership_plans (slug, name, price, duration_days, tagline, perks, is_popular, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)', [$slug, $name, $price, $durationDays, $tagline, $perksText, (int) $popular]);
            return $this->insertId();
        });
    }

    public function setActive(int $id, bool $active): bool
    {
        return $this->run('UPDATE membership_plans SET is_active = ? WHERE id = ?', [(int) $active, $id])->rowCount() > 0
            || $this->value('SELECT id FROM membership_plans WHERE id = ?', [$id]) !== null;
    }
}
