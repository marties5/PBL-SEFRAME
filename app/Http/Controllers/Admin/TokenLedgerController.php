<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Payment\TokenAuditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TokenLedgerController extends Controller
{
    public function __invoke(Request $request, TokenAuditService $auditService): View
    {
        $filters = [
            'direction' => $request->query('direction'),
            'journal' => $request->query('journal'),
            'role' => $request->query('role'),
            'search' => $request->query('search'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];

        $auditAction = trim((string) $request->query('audit_action', ''));

        $summary = $auditService->globalSummary();
        $anomalies = $auditService->detectAnomalies();
        $entries = $auditService->paginatedTokenFlows($filters, 25);
        $references = $auditService->resolveReferenceMap($entries->items());
        $auditLogs = $auditService->recentAuditLogs($auditAction !== '' ? $auditAction : null, 30);

        return view('admin.payments.ledger', [
            'summary' => $summary,
            'anomalies' => $anomalies,
            'entries' => $entries,
            'references' => $references,
            'auditLogs' => $auditLogs,
            'filters' => $filters,
            'auditAction' => $auditAction,
        ]);
    }
}
