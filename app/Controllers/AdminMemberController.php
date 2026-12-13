<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Core\Validator;
use GymFlow\Models\MemberModel;
use GymFlow\Models\PlanModel;
use GymFlow\Models\SubscriptionModel;
use GymFlow\Models\UserModel;


final class AdminMemberController extends Controller
{
    private const STATUSES = ['active', 'expiring', 'expired', 'frozen', 'cancelled'];

    public function index(Request $r): void
    {
        $this->render('admin/members', ['pageTitle' => 'Members Management — GymFlow Admin', 'pageScripts' => [asset('js/admin-members.js')], 'plans' => (new PlanModel())->listForDisplay(true)]);
    }

    public function list(Request $r): void
    {
        $this->json(['members' => (new MemberModel())->listAll()]);
    }

    public function save(Request $r): void
    {
        try {
            $id = $r->int('id');
            $name = Validator::maxLength(Validator::required($r->str('name'), 'Valid member name and email are required.'), 120, 'Name');
            $email = Validator::email($r->str('email'), 'Valid member name and email are required.');
            $status = Validator::oneOf($r->str('status', 'active'), self::STATUSES, 'Unknown member status.');
        } catch (DomainError $e) {
            $this->fail($e->getMessage(), 422);
        }
        $users = new UserModel();
        $plans = new PlanModel();
        $plan = $plans->find($r->str('plan', 'Premium'), false) ?? $plans->firstActive();
        if ($users->emailTaken($email, $id)) {
            $this->fail('Another account already uses this email address.', 409);
        }
        $temporaryPassword = null;

        Database::transaction(function () use (&$id, &$temporaryPassword, $users, $plans, $plan, $name, $email, $status): void {
            $members = new MemberModel();
            $subs = new SubscriptionModel();
            if ($id > 0) {
                if (($u = $users->findById($id)) === null || $u['role'] !== 'member') {
                    throw new DomainError('Member not found.', 404);
                }
                $users->updateEmail($id, $email);
                $members->updateByAdmin($id, $name, $status);
                $subId = $subs->latestId($id);
                if ($subId && $plan) {
                    $subs->updatePlanAndStatus($subId, (int) $plan['id'], $status);
                } elseif ($plan) {
                    $subs->insert($id, (int) $plan['id'], (int) $plan['duration_days'], $status);
                }
                return;
            }
            
            $temporaryPassword = bin2hex(random_bytes(6)) . 'A1!';
            $id = $users->create($email, password_hash($temporaryPassword, PASSWORD_DEFAULT), 'member');
            $members->create($id, $name, null, $plan ? $plans->creditsFor((string) $plan['slug']) : 0, $status);
            if ($plan) {
                $subs->insert($id, (int) $plan['id'], (int) $plan['duration_days'], $status);
            }
        });

        $this->json(['members' => (new MemberModel())->listAll(), 'temporaryPassword' => $temporaryPassword]);
    }

    public function deactivate(Request $r): void
    {
        $id = $r->int('id');
        $target = $id > 0 ? (new UserModel())->findById($id) : null;
        if ($target === null || $target['role'] !== 'member') {
            $this->fail('Invalid member ID.', 422);
        }
        Database::transaction(function () use ($id): void {
            (new MemberModel())->setStatus($id, 'expired');
            (new SubscriptionModel())->expireAllLiveForMember($id);
        });
        $this->json(['members' => (new MemberModel())->listAll()]);
    }
}
