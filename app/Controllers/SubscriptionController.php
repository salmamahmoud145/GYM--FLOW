<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Auth;
use GymFlow\Core\Controller;
use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Core\Validator;
use GymFlow\Models\FreezeModel;
use GymFlow\Models\MemberModel;
use GymFlow\Models\PaymentModel;
use GymFlow\Models\PlanModel;
use GymFlow\Models\SubscriptionModel;


final class SubscriptionController extends Controller
{
  
    public function subscriptionPage(Request $r): void
    {
        $this->render('member/subscription', ['pageTitle' => 'My Subscription — GymFlow', 'pageScripts' => [asset('js/subscription.js')]]);
    }

    public function paymentPage(Request $r): void
    {
        $this->render('member/payment', ['pageTitle' => 'Pay / Renew — GymFlow', 'pageScripts' => [asset('js/payment.js')]]);
    }

    public function receiptsPage(Request $r): void
    {
        $this->render('member/receipts', ['pageTitle' => 'Receipts — GymFlow', 'pageScripts' => [asset('js/receipts.js')]]);
    }

    public function freezePage(Request $r): void
    {
        $this->render('member/freeze', ['pageTitle' => 'Freeze Request — GymFlow', 'pageScripts' => [asset('js/freeze.js')]]);
    }

    
    public function subscription(Request $r): void
    {
        $u = $this->user();
        $this->json([
            'membership' => [
                'hasActive' => in_array($u['status'], ['active', 'frozen', 'expiring'], true),
                'plan' => $u['plan'] ?? 'None', 'status' => $u['status'], 'startDate' => $u['startDate'] ?? '-', 'endDate' => $u['endDate'] ?? '-',
                'pendingPlan' => $u['pendingPlan'] ?? null, 'credits' => $u['credits'],
            ],
            'pendingPayments' => (new PaymentModel())->pending($this->userId()),
            'freezes' => (new FreezeModel())->list($this->userId()),
        ]);
    }

    public function receipts(Request $r): void
    {
        $this->json(['receipts' => (new PaymentModel())->receiptsForMember($this->userId())]);
    }

    public function freezes(Request $r): void
    {
        $this->json(['freezes' => (new FreezeModel())->list($this->userId())]);
    }

    public function checkout(Request $r): void
    {
        $uid = $this->userId();
        $planInput = $r->str('plan_id', $r->str('plan'));
        $method = in_array(strtolower($r->str('method', 'card')), ['card', 'credit card'], true) ? 'card' : 'reception';

        $result = Database::transaction(function () use ($uid, $planInput, $method): array {
            $members = new MemberModel();
            $subs = new SubscriptionModel();
            $row = $members->lockForUpdate($uid);
            $live = $subs->liveForUpdate($uid);
            if ($live || ($row && in_array($row['status'], ['active', 'frozen', 'expiring'], true))) {
                $name = $live['name'] ?? ($this->user()['plan'] ?? 'Current');
                $status = $live['status'] ?? $row['status'];
                throw new DomainError("Active membership detected ({$name} — Status: {$status}). To prevent duplicate billing, you must cancel your current active plan before enrolling in a new plan.", 409);
            }
            if ((new PaymentModel())->pendingPlanName($uid) !== null) {
                throw new DomainError('You already have a reception payment waiting for confirmation. Pay it at the desk or cancel it from your subscription page first.', 409);
            }
            $plan = (new PlanModel())->find($planInput) ?? throw new DomainError('Selected membership plan was not found.', 404);
            $res = $subs->subscribe($uid, $plan, $method, $method === 'card' ? 'Online Card Gateway' : 'Awaiting Reception Payment');
            return $res + ['plan' => $plan];
        });
        Auth::refresh();
        $this->json([
            'status' => $result['paid'] ? 'Paid' : 'Pending Payment',
            'payment' => ['id' => 'txn_' . $result['paymentId'], 'receiptId' => $result['receiptNo'], 'plan' => $result['plan']['name'], 'amount' => money($result['plan']['price'])],
            'user' => Auth::user(),
        ]);
    }

    public function renew(Request $r): void
    {
        $method = in_array(strtolower($r->str('method', 'card')), ['card', 'credit card'], true) ? 'card' : 'reception';
        $res = (new SubscriptionModel())->renew($this->userId(), $method);
        Auth::refresh();
        $this->json([
            'status' => $res['paid'] ? 'Paid' : 'Pending Payment',
            'payment' => ['id' => 'txn_' . $res['paymentId'], 'receiptId' => $res['receiptNo'], 'plan' => $res['plan']['name'], 'amount' => money($res['plan']['price'])],
            'user' => Auth::user(),
        ]);
    }

    public function cancel(Request $r): void
    {
        (new SubscriptionModel())->cancelForMember($this->userId(), (string) ($this->user()['plan'] ?? 'Current'));
        Auth::refresh();
        $this->json(['user' => Auth::user()]);
    }

    public function requestFreeze(Request $r): void
    {
        $uid = $this->userId();
        $start = Validator::date($r->str('startDate', $r->str('start')), 'start date');
        $end = Validator::date($r->str('endDate', $r->str('end')), 'end date');
        $reason = Validator::maxLength($r->str('reason'), 500, 'Reason');
        if ($end <= $start) {
            throw new DomainError('End date must be after the start date.', 422);
        }
        if ($start < date('Y-m-d')) {
            throw new DomainError('The freeze cannot start in the past.', 422);
        }
        if (mb_strlen($reason) < 5) {
            throw new DomainError('Please provide a clear reason for the freeze request.', 422);
        }
        $subs = new SubscriptionModel();
        $subId = $subs->liveId($uid);
        if ($subId === null || !in_array($this->user()['status'], ['active', 'expiring'], true)) {
            throw new DomainError('A freeze can only be requested for an active membership.', 409);
        }
        (new FreezeModel())->create($uid, $subId, $start, $end, $reason);
        $this->json(['freezes' => (new FreezeModel())->list($uid)], 201);
    }

   
    public function adminPage(Request $r): void
    {
        $this->render('admin/subscriptions', ['pageTitle' => 'Subscriptions & Freezes — GymFlow Admin', 'pageScripts' => [asset('js/admin-subscriptions.js')]]);
    }

    public function adminOverview(Request $r): void
    {
        $this->json([
            'members' => (new MemberModel())->listAll(),
            'pendingPayments' => (new PaymentModel())->pending(),
            'freezeRequests' => (new FreezeModel())->list(),
        ]);
    }

    public function handleFreeze(Request $r): void
    {
        $decision = strtolower($r->str('decision'));
        $id = $r->int('id');
        if ($id <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
            throw new DomainError('Invalid freeze decision.', 422);
        }
        $res = (new FreezeModel())->decide($id, $decision, $r->str('admin_notes'));
        $this->json($res + ['freezeRequests' => (new FreezeModel())->list()]);
    }

    
    public function syncLifecycle(Request $r): void
    {
        $this->json(['result' => (new SubscriptionModel())->syncLifecycle()]);
    }
}
