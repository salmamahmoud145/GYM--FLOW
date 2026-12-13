<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Models\MemberModel;
use GymFlow\Models\PaymentModel;


final class ReceptionController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('reception/check-in', ['pageTitle' => 'Front Desk Check-in — GymFlow', 'pageScripts' => [asset('js/reception.js')]]);
    }

    public function checkIn(Request $r): void
    {
        $q = $r->str('query');
        if ($q === '') {
            throw new DomainError('Please enter a member email address or ID.', 422);
        }
        $member = (new MemberModel())->findForCheckin($q) ?? throw new DomainError('No registered member found matching that email or ID.', 404);
        $pending = (new PaymentModel())->pending((int) $member['id'])[0] ?? null;
        $this->json([
            'member' => ['id' => (int) $member['id'], 'email' => $member['email'], 'name' => $member['full_name'], 'plan' => $member['plan_name'], 'status' => $member['status'], 'credits' => (int) $member['credits']],
            'pendingPayment' => $pending ? ['id' => $pending['id'], 'plan' => $pending['plan'], 'amount' => $pending['amount']] : null,
        ]);
    }
}
