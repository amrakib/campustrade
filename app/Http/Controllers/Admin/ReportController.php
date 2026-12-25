<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Exceptions\TrustRefusal;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveReportRequest;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F19: the moderation queue. Admin accounts only (the "admin" middleware). */
class ReportController extends Controller
{
    public function __construct(private readonly ModerationService $moderation) {}

    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'all' ? 'all' : 'open';

        $reports = Report::query()
            ->with(['reporter', 'reportable'])
            ->when($filter === 'open', fn ($q) => $q->where('status', ReportStatus::Open))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.index', ['reports' => $reports, 'filter' => $filter]);
    }

    public function show(Report $report): View
    {
        $report->load(['reporter', 'reportable', 'resolver', 'adminActions.admin']);

        $reportable = $report->reportable;
        $offender = match (true) {
            $reportable instanceof User => $reportable,
            $reportable instanceof Listing => User::query()->find($reportable->user_id),
            default => null,
        };

        return view('admin.reports.show', [
            'report' => $report,
            'target' => $reportable,
            'offender' => $offender,
            'sameTarget' => Report::query()->where('status', ReportStatus::Open)->where('id', '!=', $report->id)
                ->where('reportable_type', $report->reportable_type)->where('reportable_id', $report->reportable_id)->count(),
        ]);
    }

    public function resolve(ResolveReportRequest $request, Report $report): RedirectResponse
    {
        $admin = $request->user();
        $note = $request->validated('note');

        try {
            match ($request->validated('action')) {
                'dismiss' => $this->moderation->dismiss($report, $admin, $note),
                'warn' => $this->moderation->warn($report, $admin, $note),
                'remove_listing' => $this->moderation->removeListing($report, $admin, $note),
                'suspend' => $this->moderation->suspendFromReport($report, $admin, $note),
            };
        } catch (TrustRefusal $refusal) {
            return back()->withErrors(['action' => $refusal->getMessage()])->withInput();
        }

        return redirect()->route('admin.reports.index')->with('status', 'Done. The action is in the audit log.');
    }
}
