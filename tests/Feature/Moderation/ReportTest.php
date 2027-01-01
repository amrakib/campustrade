<?php

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;

/* F19 Reports: a student reports a listing or another student. */

beforeEach(function () {
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
    $this->listing = Listing::factory()->create(['user_id' => $this->seller->id, 'title' => 'Desk lamp']);
    $this->reporter = User::factory()->create(['name' => 'Rafi Reporter']);
});

function fileReport(User $by, array $data)
{
    return test()->actingAs($by)->post(route('reports.store'), $data);
}

it('lets a student report a listing', function () {
    fileReport($this->reporter, ['type' => 'listing', 'id' => $this->listing->id, 'reason' => 'scam', 'details' => 'Asked me to pay first.'])
        ->assertRedirect(route('home'))->assertSessionHas('status');

    $report = Report::sole();
    expect($report->reporter_id)->toBe($this->reporter->id)
        ->and($report->reportable_type)->toBe('listing')->and($report->reportable_id)->toBe($this->listing->id)
        ->and($report->reason->value)->toBe('scam')->and($report->status->value)->toBe('open')
        ->and($report->details)->toBe('Asked me to pay first.');
});

it('lets a student report another student', function () {
    fileReport($this->reporter, ['type' => 'user', 'id' => $this->seller->id, 'reason' => 'offensive']);

    expect(Report::sole()->reportable_type)->toBe('user');
});

it('does not let anyone report themselves or their own listing', function () {
    fileReport($this->seller, ['type' => 'listing', 'id' => $this->listing->id, 'reason' => 'spam'])->assertSessionHasErrors('reason');
    fileReport($this->seller, ['type' => 'user', 'id' => $this->seller->id, 'reason' => 'spam'])->assertSessionHasErrors('reason');

    expect(Report::count())->toBe(0);
});

it('keeps one open report per student and target', function () {
    $data = ['type' => 'listing', 'id' => $this->listing->id, 'reason' => 'spam'];

    fileReport($this->reporter, $data);
    fileReport($this->reporter, $data)->assertSessionHasErrors('reason');

    expect(Report::count())->toBe(1);

    // Someone else can still report the same listing.
    fileReport(User::factory()->create(), $data);
    expect(Report::count())->toBe(2);
});

it('can report again once the first report was handled', function () {
    $data = ['type' => 'listing', 'id' => $this->listing->id, 'reason' => 'spam'];
    fileReport($this->reporter, $data);
    Report::sole()->forceFill(['status' => 'dismissed'])->save();

    fileReport($this->reporter, $data)->assertSessionHasNoErrors();

    expect(Report::count())->toBe(2);
});

it('needs details when the reason is "other"', function () {
    fileReport($this->reporter, ['type' => 'listing', 'id' => $this->listing->id, 'reason' => 'other'])->assertSessionHasErrors('details');
    fileReport($this->reporter, ['type' => 'listing', 'id' => $this->listing->id, 'reason' => 'other', 'details' => 'Counterfeit item.'])->assertSessionHasNoErrors();

    expect(Report::count())->toBe(1);
});

it('refuses bad input', function (array $data) {
    fileReport($this->reporter, $data)->assertSessionHasErrors();

    expect(Report::count())->toBe(0);
})->with([
    'unknown reason' => [['type' => 'user', 'id' => 1, 'reason' => 'rude']],
    'unknown type' => [['type' => 'order', 'id' => 1, 'reason' => 'spam']],
    'no id' => [['type' => 'user', 'reason' => 'spam']],
    'long details' => [['type' => 'user', 'id' => 1, 'reason' => 'spam', 'details' => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa']],
]);

it('refuses a target that does not exist, an admin, and a listing nobody else can see', function () {
    fileReport($this->reporter, ['type' => 'listing', 'id' => 999999, 'reason' => 'spam'])->assertSessionHasErrors('reason');
    fileReport($this->reporter, ['type' => 'user', 'id' => User::factory()->admin()->create()->id, 'reason' => 'spam'])->assertSessionHasErrors('reason');

    $this->listing->forceFill(['status' => 'withdrawn'])->save();
    fileReport($this->reporter, ['type' => 'listing', 'id' => $this->listing->id, 'reason' => 'spam'])->assertSessionHasErrors('reason');

    expect(Report::count())->toBe(0);
});

it('stops admins from filing reports', function () {
    $admin = User::factory()->admin()->create();

    fileReport($admin, ['type' => 'listing', 'id' => $this->listing->id, 'reason' => 'spam'])->assertSessionHasErrors('reason');
    $this->actingAs($admin)->get(route('reports.create', ['type' => 'listing', 'id' => $this->listing->id]))->assertForbidden();
});

it('shows the report form for a listing and for a student', function () {
    $this->actingAs($this->reporter)->get(route('reports.create', ['type' => 'listing', 'id' => $this->listing->id]))
        ->assertOk()->assertSee('Report a listing')->assertSee('Desk lamp');
    $this->actingAs($this->reporter)->get(route('reports.create', ['type' => 'user', 'id' => $this->seller->id]))
        ->assertOk()->assertSee('Report a student')->assertSee('Mehjabin');
});

it('has no report page for something that is not there', function () {
    $this->actingAs($this->reporter)->get(route('reports.create', ['type' => 'listing', 'id' => 999999]))->assertNotFound();
    $this->actingAs($this->reporter)->get(route('reports.create', ['type' => 'order', 'id' => 1]))->assertNotFound();
});

it('sends signed-out visitors to log in', function () {
    $this->get(route('reports.create', ['type' => 'listing', 'id' => $this->listing->id]))->assertRedirect(route('login'));
    $this->post(route('reports.store'), [])->assertRedirect(route('login'));
});

it('offers the report link on other students\' listings only', function () {
    $this->actingAs($this->reporter)->get(route('listings.show', $this->listing))->assertOk()->assertSee('Report this listing');
    $this->actingAs($this->seller)->get(route('listings.show', $this->listing))->assertOk()->assertDontSee('Report this listing');
});

it('answers a broken report link with a 404', function (string $query) {
    $this->actingAs(User::factory()->create())->get('/report?'.$query)->assertNotFound();
})->with(['', 'type[]=listing&id=1', 'type=listing&id[]=1', 'type=nothing&id=1']);
