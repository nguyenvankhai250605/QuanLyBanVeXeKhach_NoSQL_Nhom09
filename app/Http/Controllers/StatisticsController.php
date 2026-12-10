<?php

namespace App\Http\Controllers;

use App\Services\StatisticsService;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    public function index(Request $r, StatisticsService $service)
    {
        $d = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'export' => 'nullable|in:csv']);
        $report = $service->report($d);
        if (($d['export'] ?? '') === 'csv') {
            return response()->streamDownload(function () use ($report) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Ngày', 'Tiền nhận qua VNPay', 'Tiền đã hoàn qua VNPay', 'Chênh lệch thu chi']);
                foreach ($report['days'] as $day => $row) {
                    fputcsv($out, [$day, $row['received'], $row['refunded'], $row['received'] - $row['refunded']]);
                }fputcsv($out, []);
                fputcsv($out, ['Tuyến', 'Số chuyến', 'Tổng chỗ', 'Ghế đã bán']);
                foreach ($report['routes'] as $name => $row) {
                    if (preg_match('/^[=+@\-\t\r]/u', $name)) {
                        $name = "'".$name;
                    }fputcsv($out, [$name, $row['trips'], $row['capacity'], $row['sold']]);
                }fclose($out);
            }, 'Bao_cao_ve_xe.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('operations.reports',$report);
    }
}
