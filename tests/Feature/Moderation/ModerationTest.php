<?php

use App\Enums\ListingStatus;
use App\Models\AdminAction;
use App\Models\Listing;
use App\Models\Rental;
use App\Models\Report;
use App\Models\User;
use App\Services\NavCounts;
use App\Services\OrderService;

/* F19 Moderation: the admin queue, the four decisions, suspension, and the audit log. */

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Ada Admin']);
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
    $this->reporter = User::factory()->create(['name' => 'Rafi Reporter']);
    $this->listing = Listing::factory()->create(['user_id' => $this->seller->id, 'title' => 'Desk lamp']);
    $this->report = openReport($this->listing, $this->reporter);
});

/** An open report about a listing. */
function openReport(Listing $listing, ?User $by = null): Report
{
    return Report::factory()->create([
        'reporter_id' => ($by ?? User::factory()->create())->id,
        'reportable_type' => 'listing',
        'reportable_id' => $listing->id,
        'reason' => 'scam',
    ]);
}

function decide(Report $report, array $data, ?User $admin = null)
{
    return test()->actingAs($admin ?? test()->admin)->post(route('admin.reports.resolve', $report), $data);
}

function notifiedWith(User $user, string $title): bool
{
    return $user->notifications()->where('data->title', $title)->exists();
}

// ---- Who gets in -------------------------------------------------------------------------------------------

it('keeps the admin pages for admins', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
    $this->actingAs($this->seller)->get(route($route))->assertForbidden();
    $this->actingAs($this->admin)->get(route($route))->assertOk();
})->with(['admin.reports.index', 'admin.payouts.index', 'admin.users.index', 'admin.coupons.index', 'admin.log.index']);

it('sends /admin to the queue', function () {
    $this->actingAs($this->admin)->get('/admin')->assertRedirect(route('admin.reports.index'));
});

it('refuses a student who tries to decide a report', function () {
    decide($this->report, ['action' => 'dismiss'], $this->seller)->assertForbidden();

    expect($this->report->fresh()->status->value)->toBe('open');
});

// ---- The queue ---------------------------------------------------------------------------------------------

it('lists open reports, and all of them on request', function () {
    $handled = openReport(Listing::factory()->create(['title' => 'Old kettle']));
    $handled->forceFill(['status' => 'dismissed'])->save();

    $this->actingAs($this->admin)->get(route('admin.reports.index'))
        ->assertOk()->assertSee('Desk lamp')->assertDontSee('Old kettle');
    $this->actingAs($this->admin)->get(route('admin.reports.index', ['filter' => 'all']))
        ->assertOk()->assertSee('Desk lamp')->assertSee('Old kettle');
});

it('shows one report with its reason, details and the decision form', function () {
    $this->report->forceFill(['details' => 'Wanted payment outside the app.'])->save();

    $this->actingAs($this->admin)->get(route('admin.reports.show', $this->report))
        ->assertOk()->assertSee('Wanted payment outside the app.')->assertSee('Rafi Reporter')->assertSee('Apply decision')->assertSee('Remove the listing');
});

it('counts open reports in the admin navbar badge', function () {
    openReport($this->listing);

    expect(app(NavCounts::class)->for($this->admin)['admin'])->toBe(2)
        ->and(app(NavCounts::class)->for($this->seller)['admin'])->toBe(0);
});

// ---- Decisions ---------------------------------------------------------------------------------------------

it('dismisses a report: logged, the reporter is told, nothing happens to the seller', function () {
    decide($this->report, ['action' => 'dismiss'])->assertRedirect(route('admin.reports.index'))->assertSessionHas('status');

    $report = $this->report->fresh();
    $action = AdminAction::sole();
    expect($report->status->value)->toBe('dismissed')->and($report->resolved_by)->toBe($this->admin->id)->and($report->resolved_at)->not->toBeNull()
        ->and($action->action->value)->toBe('dismiss')->and($action->admin_id)->toBe($this->admin->id)->and($action->report_id)->toBe($report->id)
        ->and($action->target_type)->toBe('listing')->and($action->target_id)->toBe($this->listing->id)
        ->and($this->listing->fresh()->status->value)->toBe('active')
        ->and($this->seller->fresh()->isSuspended())->toBeFalse()
        ->and(notifiedWith($this->reporter, 'Your report was handled'))->toBeTrue()
        ->and($this->seller->notifications()->count())->toBe(0);
});

it('can dismiss a report about something that has since been deleted', function () {
    $this->listing->delete();

    decide($this->report, ['action' => 'dismiss'])->assertRedirect(route('admin.reports.index'));

    expect($this->report->fresh()->status->value)->toBe('dismissed')->and(AdminAction::count())->toBe(1);
});

it('warns the seller of a reported listing, with a note they can read', function () {
    decide($this->report, ['action' => 'warn'])->assertSessionHasErrors('note');
    expect($this->report->fresh()->status->value)->toBe('open')->and(AdminAction::count())->toBe(0);

    decide($this->report, ['action' => 'warn', 'note' => 'Do not ask for payment outside the app.'])->assertSessionHasNoErrors();

    $action = AdminAction::sole();
    expect($this->report->fresh()->status->value)->toBe('actioned')
        ->and($action->action->value)->toBe('warn')->and($action->target_type)->toBe('user')->and($action->target_id)->toBe($this->seller->id)
        ->and($action->note)->toBe('Do not ask for payment outside the app.')
        ->and(notifiedWith($this->seller, 'A warning from the moderators'))->toBeTrue()
        ->and($this->seller->notifications()->first()->data['body'])->toContain('Do not ask for payment outside the app.');
});

it('removes a listing: gone for the public, still visible to its owner, logged, and duplicates are closed', function () {
    $duplicate = openReport($this->listing);

    decide($this->report, ['action' => 'remove_listing', 'note' => 'Counterfeit item.'])->assertRedirect(route('admin.reports.index'));

    expect($this->listing->fresh()->status->value)->toBe('removed')
        ->and($this->report->fresh()->status->value)->toBe('actioned')
        ->and($duplicate->fresh()->status->value)->toBe('actioned')->and($duplicate->fresh()->resolved_by)->toBe($this->admin->id)
        ->and(AdminAction::where('action', 'remove_listing')->count())->toBe(2)
        ->and(notifiedWith($this->seller, 'A listing of yours was removed'))->toBeTrue()
        ->and(notifiedWith($duplicate->reporter, 'Your report was handled'))->toBeTrue();

    $this->post('/logout');
    $this->get(route('listings.show', $this->listing))->assertNotFound();
    $this->actingAs($this->seller)->get(route('listings.show', $this->listing))->assertOk();
});

it('will not remove a listing that someone is paying for or that has an order', function () {
    $this->listing->forceFill(['status' => 'reserved'])->save();
    decide($this->report, ['action' => 'remove_listing', 'note' => 'Counterfeit item.'])->assertSessionHasErrors('action');
    expect($this->listing->fresh()->status->value)->toBe('reserved')->and($this->report->fresh()->status->value)->toBe('open')->and(AdminAction::count())->toBe(0);

    $order = orderBetween(User::factory()->create(), $this->seller, 'placed');
    $sold = Listing::query()->findOrFail($order->items()->value('listing_id')); // the project forbids lazy loading
    $second = openReport($sold, $this->reporter);
    decide($second, ['action' => 'remove_listing', 'note' => 'Counterfeit item.'])->assertSessionHasErrors('action');
    expect($sold->fresh()->status->value)->toBe('sold');
});

it('will not remove a rental listing that is booked or on loan', function (string $status) {
    $camera = Listing::factory()->forRent()->create(['user_id' => $this->seller->id, 'title' => 'DSLR camera']);
    Rental::factory()->between(today()->toDateString(), today()->addDay()->toDateString())
        ->create(['listing_id' => $camera->id, 'renter_id' => User::factory()->create()->id, 'status' => $status]);
    $report = openReport($camera, $this->reporter);

    decide($report, ['action' => 'remove_listing', 'note' => 'Counterfeit item.'])->assertSessionHasErrors('action');

    expect($camera->fresh()->status->value)->toBe('active')->and($report->fresh()->status->value)->toBe('open');
})->with(['confirmed', 'active']);

it('cannot remove a listing from a report about a student', function () {
    $userReport = Report::factory()->aboutUser()->create(['reporter_id' => $this->reporter->id]);

    decide($userReport, ['action' => 'remove_listing', 'note' => 'Counterfeit item.'])->assertSessionHasErrors('action');

    expect($userReport->fresh()->status->value)->toBe('open');
});

it('suspends the seller of a reported listing, and a suspended student cannot post', function () {
    decide($this->report, ['action' => 'suspend', 'note' => 'Repeated scam listings.'])->assertRedirect(route('admin.reports.index'));

    $seller = $this->seller->fresh();
    $action = AdminAction::sole();
    expect($seller->isSuspended())->toBeTrue()->and($seller->suspension_reason)->toBe('Repeated scam listings.')
        ->and($this->report->fresh()->status->value)->toBe('actioned')
        ->and($action->action->value)->toBe('suspend')->and($action->target_type)->toBe('user')->and($action->target_id)->toBe($seller->id)
        ->and(notifiedWith($seller, 'Your account is suspended'))->toBeTrue();

    $this->actingAs($seller)->get(route('listings.create'))->assertForbidden();
});

it('suspends a student who was reported directly', function () {
    $userReport = Report::factory()->aboutUser()->create(['reporter_id' => $this->reporter->id]);
    $target = User::query()->findOrFail($userReport->reportable_id);

    decide($userReport, ['action' => 'suspend', 'note' => 'Harassing other students.']);

    expect($target->fresh()->isSuspended())->toBeTrue();
});

it('never suspends an admin account', function () {
    $other = User::factory()->admin()->create();
    $report = Report::factory()->aboutUser()->create(['reporter_id' => $this->reporter->id, 'reportable_id' => $other->id]);

    decide($report, ['action' => 'suspend', 'note' => 'Trying it out.'])->assertSessionHasErrors('action');

    expect($other->fresh()->isSuspended())->toBeFalse()->and($report->fresh()->status->value)->toBe('open');
});

it('does not suspend someone twice', function () {
    $this->seller->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Earlier'])->save();

    decide($this->report, ['action' => 'suspend', 'note' => 'Again please.'])->assertSessionHasErrors('action');

    expect($this->report->fresh()->status->value)->toBe('open');
});

it('handles a report only once', function () {
    decide($this->report, ['action' => 'dismiss']);
    decide($this->report, ['action' => 'warn', 'note' => 'Too late now.'])->assertSessionHasErrors('action');

    expect(AdminAction::count())->toBe(1);
});

it('rejects an unknown action', function () {
    decide($this->report, ['action' => 'ban-forever'])->assertSessionHasErrors('action');
    decide($this->report, [])->assertSessionHasErrors('action');

    expect($this->report->fresh()->status->value)->toBe('open');
});

// ---- Lifting a suspension and the log ----------------------------------------------------------------------

it('lists suspended accounts and lifts a suspension, logged and told', function () {
    $this->seller->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Repeated scam listings.'])->save();

    $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk()->assertSee('Mehjabin Seller')->assertSee('Repeated scam listings.');

    $this->actingAs($this->admin)->post(route('admin.users.unsuspend', $this->seller))->assertSessionHas('status');

    $action = AdminAction::sole();
    expect($this->seller->fresh()->isSuspended())->toBeFalse()->and($this->seller->fresh()->suspension_reason)->toBeNull()
        ->and($action->action->value)->toBe('unsuspend')->and($action->report_id)->toBeNull()->and($action->target_id)->toBe($this->seller->id)
        ->and(notifiedWith($this->seller, 'Your account is active again'))->toBeTrue();
});

it('will not lift a suspension that is not there, and only admins can', function () {
    $this->actingAs($this->admin)->post(route('admin.users.unsuspend', $this->seller))->assertSessionHasErrors('unsuspend');
    $this->actingAs($this->seller)->post(route('admin.users.unsuspend', $this->seller))->assertForbidden();

    expect(AdminAction::count())->toBe(0);
});

it('shows every admin action in the audit log', function () {
    decide($this->report, ['action' => 'warn', 'note' => 'Please follow the rules.']);

    $this->actingAs($this->admin)->get(route('admin.log.index'))
        ->assertOk()->assertSee('Warn')->assertSee('Ada Admin')->assertSee('Mehjabin Seller')->assertSee('Please follow the rules.');
});

it('takes a suspended seller off the board, and keeps them off when an order falls through', function () {
    $sold = orderBetween($this->reporter, $this->seller, 'confirmed');
    $other = Listing::factory()->create();

    decide($this->report, ['action' => 'suspend', 'note' => 'Repeated scams']);

    expect($this->listing->fresh()->status)->toBe(ListingStatus::Withdrawn)
        ->and($other->fresh()->status)->toBe(ListingStatus::Active);

    app(OrderService::class)->cancel($sold, $this->seller, null);
    expect($sold->items->first()->listing->fresh()->status)->toBe(ListingStatus::Withdrawn);
});
