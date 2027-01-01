<?php

namespace App\Services;

use App\Enums\ReportReason;
use App\Exceptions\TrustRefusal;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * F19: a student reports a listing or another student. One open report per reporter and target
 * (PostgreSQL's partial unique index is the backstop); admins handle it in ModerationService.
 */
class ReportService
{
    /** What can be reported: the type in the URL → the model. Matches the morph map names. */
    public const TARGETS = ['listing' => Listing::class, 'user' => User::class];

    public function find(string $type, int $id): ?Model
    {
        $class = self::TARGETS[$type] ?? null;

        return $class ? $class::query()->find($id) : null;
    }

    public function file(User $reporter, string $type, int $id, ReportReason $reason, ?string $details): Report
    {
        $target = $this->find($type, $id);

        if ($target === null || ($target instanceof Listing && ! Gate::forUser($reporter)->allows('view', $target))) {
            throw TrustRefusal::because("We couldn't find what you want to report.");
        }
        if ($reporter->isAdmin()) {
            throw TrustRefusal::because('Admins handle reports; they do not file them.');
        }
        if ($target instanceof Listing ? $target->isOwnedBy($reporter) : $target->is($reporter)) {
            throw TrustRefusal::because("You can't report yourself or your own listing.");
        }
        if ($target instanceof User && $target->isAdmin()) {
            throw TrustRefusal::because("We couldn't find what you want to report.");
        }

        $open = fn () => Report::query()->where('reporter_id', $reporter->id)
            ->where('reportable_type', $target->getMorphClass())->where('reportable_id', $target->getKey())
            ->where('status', 'open')->exists();

        if ($open()) {
            throw TrustRefusal::because('You already have an open report about this. We will look at it soon.');
        }

        try {
            return DB::transaction(function () use ($reporter, $target, $reason, $details) {
                $report = new Report(['reason' => $reason, 'details' => filled($details) ? trim($details) : null]);
                $report->reporter()->associate($reporter);
                $report->reportable()->associate($target);
                $report->save();

                return $report;
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') { // two taps at once
                throw TrustRefusal::because('You already have an open report about this. We will look at it soon.');
            }

            throw $e;
        }
    }
}
