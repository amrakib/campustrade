<?php

namespace App\Services;

use App\Enums\AdminActionType;
use App\Enums\ListingStatus;
use App\Enums\RentalStatus;
use App\Enums\ReportStatus;
use App\Exceptions\TrustRefusal;
use App\Models\AdminAction;
use App\Models\Listing;
use App\Models\Rental;
use App\Models\Report;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * F19: what an admin can do about a report: dismiss it, warn, remove the listing, or suspend the student.
 * Every action runs in one transaction on the locked report and writes a row to admin_actions, an audit log
 * that PostgreSQL itself keeps append-only. Other open reports about the same target are closed with the
 * same action (each logged), so the queue does not fill with duplicates. Students are told after the commit.
 */
class ModerationService
{
    public function __construct(private readonly NotificationService $notifications, private readonly LiveUpdates $live) {}

    public function dismiss(Report $report, User $admin, ?string $note): void
    {
        $this->resolve($report, $admin, AdminActionType::Dismiss, $note, fn (Report $r) => $this->target($r));
    }

    public function warn(Report $report, User $admin, string $note): void
    {
        $this->resolve($report, $admin, AdminActionType::Warn, $note, fn (Report $r) => $this->offender($r));
    }

    public function removeListing(Report $report, User $admin, string $note): void
    {
        $this->resolve($report, $admin, AdminActionType::RemoveListing, $note, function (Report $r) {
            $listing = $r->reportable_type === 'listing'
                ? Listing::query()->lockForUpdate()->find($r->reportable_id)
                : null;

            if ($listing === null) {
                throw TrustRefusal::because('Only a listing that still exists can be removed.');
            }
            if ($listing->status === ListingStatus::Removed) {
                return $listing;
            }
            if (Rental::query()->where('listing_id', $listing->id)->whereIn('status', [RentalStatus::Confirmed, RentalStatus::Active])->exists()) {
                throw TrustRefusal::because('Someone has this item booked or on loan. Warn or suspend the owner instead, or wait until the rental ends.');
            }
            if ($listing->status === ListingStatus::Reserved || $listing->hasActiveOrder()) {
                throw TrustRefusal::because('Someone is paying for this listing or an order is in progress. Warn or suspend the seller instead, or wait until the order is done.');
            }

            $listing->forceFill(['status' => ListingStatus::Removed, 'reserved_until' => null])->save();

            return $listing;
        });
    }

    public function suspendFromReport(Report $report, User $admin, string $note): void
    {
        $this->resolve($report, $admin, AdminActionType::Suspend, $note, function (Report $r) use ($note) {
            $offender = $this->offender($r);

            // A suspended student cannot sell, so what they have on sale leaves the board. Listings are locked before
            // the user, the order checkout uses. Orders and bookings already paid for still go ahead.
            $ids = Listing::active()->where('user_id', $offender->id)->orderBy('id')->lockForUpdate()->pluck('id');
            $user = User::query()->lockForUpdate()->find($offender->id);
            $this->suspendUser($user, $note);

            Listing::query()->whereIn('id', $ids)->update(['status' => ListingStatus::Withdrawn]);
            $this->live->listings($ids);

            return $user;
        });
    }

    public function unsuspend(User $target, User $admin, ?string $note = null): void
    {
        $this->mustBeAdmin($admin);

        DB::transaction(function () use ($target, $admin, $note) {
            $user = User::query()->lockForUpdate()->findOrFail($target->id);

            if (! $user->isSuspended()) {
                throw TrustRefusal::because('This account is not suspended.');
            }

            $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
            $this->log($admin, AdminActionType::Unsuspend, 'user', $user->id, $note, null);
        });

        $this->notifications->notify($target, 'moderation', 'Your account is active again',
            'An admin lifted your suspension. You can list and buy again. Put your listings back on sale from My listings.', null, email: true);
    }

    // ---- internals ---------------------------------------------------------------------------------------

    /**
     * Lock the report, check it is still open, run the effect, close it (and its duplicates), then tell people.
     *
     * @param  callable(Report): Model  $effect  returns the model the action was about (for the audit log)
     */
    private function resolve(Report $report, User $admin, AdminActionType $action, ?string $note, callable $effect): void
    {
        $this->mustBeAdmin($admin);

        [$closed, $subject, $offender] = DB::transaction(function () use ($report, $admin, $action, $note, $effect) {
            // The project forbids lazy loading, so what the action needs is loaded up front.
            $locked = Report::query()->with(['reportable', 'reporter'])->lockForUpdate()->findOrFail($report->id);

            if ($locked->status !== ReportStatus::Open) {
                throw TrustRefusal::because('Someone has already handled this report.');
            }

            $subject = $effect($locked);
            $offender = $action === AdminActionType::Dismiss ? null : $this->offender($locked, false);

            $closed = collect([$locked]);
            if ($action !== AdminActionType::Dismiss) {
                $closed = $closed->merge(Report::query()->lockForUpdate()
                    ->where('status', ReportStatus::Open)->where('id', '!=', $locked->id)
                    ->where('reportable_type', $locked->reportable_type)->where('reportable_id', $locked->reportable_id)->get());
            }

            $targetType = $subject->getMorphClass();
            foreach ($closed as $each) {
                $each->forceFill([
                    'status' => $action === AdminActionType::Dismiss ? ReportStatus::Dismissed : ReportStatus::Actioned,
                    'resolved_by' => $admin->id,
                    'resolved_at' => now(),
                ])->save();
                $this->log($admin, $action, $targetType, $subject->getKey(), $note, $each->id);
            }

            return [$closed, $subject, $offender];
        });

        $this->tell($action, $note, $closed, $subject, $offender);
    }

    private function suspendUser(User $user, string $reason): void
    {
        if ($user->isAdmin()) {
            throw TrustRefusal::because('Admin accounts cannot be suspended.');
        }
        if ($user->isSuspended()) {
            throw TrustRefusal::because('This account is already suspended.');
        }

        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => Str::limit($reason, 250, '')])->save();
    }

    private function log(User $admin, AdminActionType $action, string $targetType, int $targetId, ?string $note, ?int $reportId): void
    {
        AdminAction::query()->create([
            'admin_id' => $admin->id,
            'report_id' => $reportId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'note' => filled($note) ? trim($note) : null,
        ]);
    }

    /** What the report is about, as a model; dismissing a report about something already deleted still works. */
    private function target(Report $report): Model
    {
        return $report->reportable ?? $report->reporter; // the audit row needs some subject; the reporter is the fallback
    }

    /** The student the action lands on: the reported student, or the seller of the reported listing. */
    private function offender(Report $report, bool $strict = true): ?User
    {
        $reportable = $report->reportable;
        $user = match (true) {
            $reportable instanceof User => $reportable,
            $reportable instanceof Listing => User::query()->find($reportable->user_id),
            default => null,
        };

        if ($user === null && $strict) {
            throw TrustRefusal::because('The student this report is about no longer exists.');
        }

        return $user;
    }

    private function mustBeAdmin(User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Only admins can moderate.');
        }
    }

    /** After the commit: the reporters hear the outcome; the student it landed on hears why. */
    private function tell(AdminActionType $action, ?string $note, $closed, Model $subject, ?User $offender): void
    {
        $outcome = $action === AdminActionType::Dismiss
            ? 'We looked at your report and found nothing that breaks the rules. Thank you for telling us.'
            : 'Thank you. We looked at your report and took action.';

        foreach ($closed->pluck('reporter_id')->unique() as $reporterId) {
            if ($reporter = User::query()->find($reporterId)) {
                $this->notifications->notify($reporter, 'moderation', 'Your report was handled', $outcome, null, toast: false);
            }
        }

        if ($offender === null) {
            return;
        }

        [$title, $body] = match ($action) {
            AdminActionType::Warn => ['A warning from the moderators', "A report about you was upheld. Please follow the rules. Moderator's note: {$note}"],
            AdminActionType::RemoveListing => ['A listing of yours was removed', "A moderator removed \"{$this->titleOf($subject)}\". Moderator's note: {$note}"],
            AdminActionType::Suspend => ['Your account is suspended', "You can't list or buy until an admin lifts this, and your listings are off the board. Moderator's note: {$note}"],
            default => [null, null],
        };

        if ($title !== null) {
            $this->notifications->notify($offender, 'moderation', $title, $body, null, email: true);
        }
    }

    private function titleOf(Model $subject): string
    {
        return $subject instanceof Listing ? $subject->title : 'your listing';
    }
}
