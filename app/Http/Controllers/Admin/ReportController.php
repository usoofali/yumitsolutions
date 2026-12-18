<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Finance\FinancialReportService;
use App\Domain\Settings\CompanySettingsService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, FinancialReportService $reportService): Response
    {
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $clientId = $request->integer('client_id') ?: null;
        $currency = $request->string('currency')->toString() ?: 'NGN';

        $summary = $reportService->summary($from ?: null, $to ?: null, $clientId, $currency);
        $clients = Client::query()->orderBy('name')->get(['id', 'client_code', 'name']);

        return Inertia::render('admin/reports/Index', [
            'summary' => $summary,
            'clients' => $clients,
            'filters' => [
                'from' => $from,
                'to' => $to,
                'client_id' => $clientId ?? '',
                'currency' => $currency,
            ],
        ]);
    }

    public function exportPdf(
        Request $request,
        FinancialReportService $reportService,
        CompanySettingsService $settingsService,
    ): HttpResponse {
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $clientId = $request->integer('client_id') ?: null;
        $currency = $request->string('currency')->toString() ?: 'NGN';

        $summary = $reportService->summary($from ?: null, $to ?: null, $clientId, $currency);

        $pdf = Pdf::loadView('pdf.financial-report', [
            'summary' => $summary,
            'company' => $settingsService->all(),
            'from' => $from,
            'to' => $to,
        ]);

        return $pdf->download("yum-financial-report-{$currency}.pdf");
    }

    public function exportCsv(Request $request, FinancialReportService $reportService): StreamedResponse
    {
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $clientId = $request->integer('client_id') ?: null;
        $currency = $request->string('currency')->toString() ?: 'NGN';

        $summary = $reportService->summary($from ?: null, $to ?: null, $clientId, $currency);

        return response()->streamDownload(function () use ($summary): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, ['Metric', 'Currency', 'Amount']);
            fputcsv($handle, ['Total Invoiced Value', $summary['currency'], $summary['total_invoiced']]);
            fputcsv($handle, ['Cash Received', $summary['currency'], $summary['cash_received']]);
            fputcsv($handle, ['Outstanding Receivables', $summary['currency'], $summary['outstanding_receivables']]);
            fputcsv($handle, ['Recorded Expenses', $summary['currency'], $summary['total_expenses']]);
            fputcsv($handle, ['Net Cash Flow', $summary['currency'], $summary['net_cash_flow']]);
            fclose($handle);
        }, "yum-financial-report-{$currency}.csv", ['Content-Type' => 'text/csv']);
    }
}
