
<?php
declare(strict_types=1);

/**
 * Class credits granted per membership plan slug.
 *
 * SCHEMA GAP (docs/AUDIT-AND-MIGRATION-PLAN.md, conflict S1): `membership_plans` has no credits column,
 * so this mapping is carried over unchanged from the original application. It is configuration, not
 * invented database structure. Plans created by an admin that are not listed here receive `default`.
 */
return [
    'by_slug' => ['basic' => 4, 'premium' => 8, 'elite' => 12],
    'default' => 8,
];
