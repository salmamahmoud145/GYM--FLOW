<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Auth;
use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Core\Validator;
use GymFlow\Models\PlanModel;


final class PlanController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('public/plans', ['pageTitle' => 'Plans & Pricing — GymFlow', 'pageScripts' => [asset('js/plans.js')]], 'public');
    }

    public function adminIndex(Request $r): void
    {
        $this->render('admin/plans', ['pageTitle' => 'Membership Plans — GymFlow Admin', 'pageScripts' => [asset('js/admin-plans.js')]]);
    }

    
    public function list(Request $r): void
    {
        $all = $r->query('all') !== null && (Auth::user()['role'] ?? '') === 'admin';
        $this->json(['plans' => (new PlanModel())->listForDisplay($all)]);
    }

    public function save(Request $r): void
    {
        $name = Validator::maxLength(Validator::required($r->str('name'), 'Plan name is required.'), 60, 'Plan name');
        $price = Validator::money($r->str('price'));
        $perks = $r->input('perks', []);
        $perks = is_string($perks) ? explode("\n", $perks) : (array) $perks;
        $perksText = implode("\n", array_values(array_filter(array_map(static fn($p) => trim((string) $p), $perks))));
        $days = max(1, $r->int('duration_days', 30));
        $tagline = Validator::maxLength($r->str('tagline'), 255, 'Tagline');

        $id = (new PlanModel())->save($r->int('id'), $name, $price, $days, $tagline !== '' ? $tagline : null, $perksText, !empty($r->input('popular')));
        $this->json(['id' => $id]);
    }

    
    public function toggle(Request $r): void
    {
        $id = $r->int('id');
        if ($id <= 0 || !(new PlanModel())->find($id, false)) {
            throw new DomainError('Plan not found.', 404);
        }
        (new PlanModel())->setActive($id, (bool) $r->input('active', false));
        $this->json(['plans' => (new PlanModel())->listForDisplay(true)]);
    }
}
