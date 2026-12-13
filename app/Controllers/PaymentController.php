<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Models\PaymentModel;


final class PaymentController extends Controller
{
    public function pending(Request $r): void
    {
        $this->json(['pendingPayments' => (new PaymentModel())->pending()]);
    }

    public function confirm(Request $r): void
    {
        $id = (int) preg_replace('/\D+/', '', $r->str('payment_id'));
        if ($id <= 0) {
            throw new DomainError('Invalid payment ID.', 422);
        }
        $by = $this->user()['role'] === 'reception' ? 'Front Desk Staff' : 'Admin Portal';
        $pay = (new PaymentModel())->confirmPending($id, $by);
        $this->json(['confirmed' => ['id' => 'txn_' . $pay['id'], 'memberName' => $pay['full_name'], 'plan' => $pay['plan_name'], 'amount' => money($pay['amount'])]]);
    }
}
