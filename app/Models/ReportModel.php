<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Model;


final class ReportModel extends Model
{
   
    public function bookingsByWeekday(): array
    {
        $counts = array_fill(1, 7, 0);
        foreach ($this->all(
            "SELECT ct.weekday, COUNT(b.id) AS cnt FROM class_templates ct
             LEFT JOIN class_sessions cs ON cs.template_id = ct.id
             LEFT JOIN bookings b ON b.session_id = cs.id AND b.status IN ('confirmed','attended') GROUP BY ct.weekday"
        ) as $r) {
            $counts[(int) $r['weekday']] = (int) $r['cnt'];
        }
        return array_values($counts);
    }

    /** @return array<int,array{0:string,1:string,2:string}> rows: metric, value, note */
    public function report(string $type, ?string $from, ?string $to): array
    {
        return match ($type) {
            'usage' => $this->usage(),
            'revenue' => $this->revenue($from, $to),
            default => $this->membership($from, $to),
        };
    }

    private function membership(?string $from, ?string $to): array
    {
        $sql = 'SELECT COUNT(*) FROM members WHERE 1=1';
        $p = [];
        if ($from) {
            $sql .= ' AND joined_at >= ?';
            $p[] = $from;
        }
        if ($to) {
            $sql .= ' AND joined_at <= ?';
            $p[] = $to;
        }
        $signups = (int) $this->value($sql, $p);
        $active = (int) $this->value("SELECT COUNT(*) FROM subscriptions WHERE status = 'active'");
        $expiring = (int) $this->value("SELECT COUNT(*) FROM subscriptions WHERE status IN ('active','expiring') AND end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
        $frozen = (int) $this->value("SELECT COUNT(*) FROM freeze_requests WHERE status = 'approved'");
        $top = $this->one("SELECT mp.name, COUNT(*) AS cnt FROM subscriptions s JOIN membership_plans mp ON mp.id = s.plan_id WHERE s.status = 'active' GROUP BY mp.id ORDER BY cnt DESC LIMIT 1");
        return [
            ['Registered Members (Filtered)', $signups . ' members', $from || $to ? 'Within selected date range' : 'All registered members in database'],
            ['Active Subscriptions', $active . ' members', $top ? $top['name'] . ' is top choice' : 'Current active subscriptions'],
            ['Expiring Within 7 Days', $expiring . ' members', 'Upcoming renewals or expiring plans'],
            ['Approved Membership Holds', $frozen . ' requests', 'Verified medical & travel freezes'],
        ];
    }

    private function usage(): array
    {
        $total = (int) $this->value("SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','attended')");
        $attended = (int) $this->value("SELECT COUNT(*) FROM bookings WHERE status = 'attended'");
        $cancelled = (int) $this->value("SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'");
        $all = (int) $this->value('SELECT COUNT(*) FROM bookings');
        $waiting = (new WaitlistModel())->count();
        $room = $this->one(
            "SELECT r.name, COUNT(b.id) AS cnt FROM rooms r LEFT JOIN class_templates ct ON ct.room_id = r.id
             LEFT JOIN class_sessions cs ON cs.template_id = ct.id LEFT JOIN bookings b ON b.session_id = cs.id AND b.status IN ('confirmed','attended')
             GROUP BY r.id ORDER BY cnt DESC LIMIT 1"
        );
        $rate = $all > 0 ? round(($cancelled / $all) * 100, 1) : 0.0;
        return [
            ['Confirmed & Attended Bookings', $total . ' bookings', 'Total active/completed class reservations'],
            ['Top Studio Utilization', $room ? $room['name'] : 'N/A', ($room ? $room['cnt'] : 0) . ' class reservations'],
            ['Recorded Class Attendance', $attended . ' check-ins', 'Verified by trainer rosters'],
            ['Waitlist Queue / Cancel Rate', $waiting . ' waiting · ' . $rate . '% cancel', 'Automatic waitlist promotion enabled'],
        ];
    }

   
    private function revenue(?string $from, ?string $to): array
    {
        $where = " WHERE status = 'paid'";
        $p = [];
        if ($from) {
            $where .= ' AND DATE(paid_at) >= ?';
            $p[] = $from;
        }
        if ($to) {
            $where .= ' AND DATE(paid_at) <= ?';
            $p[] = $to;
        }
        $card = (string) $this->value('SELECT COALESCE(SUM(amount),0) FROM payments' . $where . " AND method = 'card'", $p);
        $desk = (string) $this->value('SELECT COALESCE(SUM(amount),0) FROM payments' . $where . " AND method IN ('reception','cash','transfer')", $p);
        $pending = (string) $this->value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'pending'");
        $net = (string) $this->value('SELECT COALESCE(SUM(amount),0) FROM payments' . $where, $p);
        return [
            ['Card Payments (Paid)', money($card), 'Direct online card transactions'],
            ['Reception / In-Person Payments', money($desk), 'Verified front-desk payments'],
            ['Pending Reception Queue', money($pending), 'Awaiting staff confirmation'],
            ['Net Collected Revenue', money($net), 'Total verified paid revenue'],
        ];
    }
}