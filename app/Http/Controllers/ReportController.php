<?php

namespace App\Http\Controllers;

use App\Enums\ReportReason;
use App\Exceptions\TrustRefusal;
use App\Http\Requests\StoreReportRequest;
use App\Models\Listing;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F19: a student reports a listing or another student. Admins act on it under /admin/reports. */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function create(Request $request): View
    {
        $type = $request->query('type');
        $target = is_string($type) ? $this->reports->find($type, $request->integer('id')) : null;

        // A listing the student cannot see is not theirs to report either.
        abort_if($target === null || ($target instanceof Listing && Gate::denies('view', $target)), 404);
        abort_if($request->user()->isAdmin(), 403);

        return view('reports.create', [
            'type' => $type,
            'target' => $target,
            'reasons' => ReportReason::options(),
        ]);
    }

    public function store(StoreReportRequest $request): RedirectResponse
    {
        try {
            $this->reports->file(
                $request->user(), $request->validated('type'), (int) $request->validated('id'),
                ReportReason::from($request->validated('reason')), $request->validated('details'),
            );
        } catch (TrustRefusal $refusal) {
            return back()->withErrors(['reason' => $refusal->getMessage()])->withInput();
        }

        return redirect()->route('home')->with('status', 'Thank you. Your report is with the moderators.');
    }
}
