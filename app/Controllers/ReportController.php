<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\Request;
use GymFlow\Core\Response;
use GymFlow\Models\ReportModel;


final class ReportController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('admin/reports', ['pageTitle' => 'Reports — GymFlow Admin', 'pageScripts' => [asset('js/reports.js')]]);
    }

    public function data(Request $r): void
    {
        [$type, $from, $to] = $this->filters($r);
        $this->json(['rows' => (new ReportModel())->report($type, $from, $to)]);
    }

    public function export(Request $r): void
    {
        [$type, $from, $to] = $this->filters($r);
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Metric', 'Value', 'Notes']);
        foreach ((new ReportModel())->report($type, $from, $to) as $row) {
            // Neutralise spreadsheet formula injection in exported cells.
            fputcsv($out, array_map(static fn($c) => preg_match('/^[=+\-@]/', (string) $c) ? "'" . $c : $c, $row));
        }
        rewind($out);
        Response::download("gymflow-{$type}-report.csv", 'text/csv; charset=utf-8', "\xEF\xBB\xBF" . stream_get_contents($out));
    }

    /** @return array{0:string,1:?string,2:?string} */
    private function filters(Request $r): array
    {
        $type = in_array($r->str('type'), ['membership', 'usage', 'revenue'], true) ? $r->str('type') : 'membership';
        $ok = static fn(string $d): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false ? $d : null;
        return [$type, $ok($r->str('from')), $ok($r->str('to'))];
    }
}
