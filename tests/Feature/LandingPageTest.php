<?php

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;

it('shows active listings to guests with a working search', function () {
    $listing = Listing::factory()->create(['title' => 'Casio scientific calculator']);
    Listing::factory()->sold()->create(['title' => 'Already sold lamp']);

    $this->get('/')
        ->assertOk()
        ->assertSee('Buy, sell, rent and book')
        ->assertSee('Casio scientific calculator')
        ->assertDontSee('Already sold lamp')
        ->assertSee(route('register'));
});

it('filters listings by keyword and category', function () {
    $books = Category::factory()->create(['name' => 'Textbooks', 'slug' => 'textbooks']);
    Listing::factory()->create(['title' => 'Discrete Mathematics by Rosen', 'category_id' => $books->id]);
    Listing::factory()->create(['title' => 'Desk lamp', 'created_at' => now()->subDay()]); // older, so the hero showcase (newest sale) is never the lamp

    $this->get('/?q=mathematics')
        ->assertOk()
        ->assertSee('Results for “mathematics”', false)
        ->assertSee('Discrete Mathematics by Rosen')
        ->assertDontSee('Desk lamp');

    $this->get('/?category=textbooks')
        ->assertOk()
        ->assertSee('Discrete Mathematics by Rosen')
        ->assertDontSee('Desk lamp');
});

it('shows an empty state when nothing matches', function () {
    Listing::factory()->create(['title' => 'Desk lamp']);

    $this->get('/?q=spaceship')
        ->assertOk()
        ->assertSee('Nothing matches that yet.');
});

it('shows a first-listing empty state when the board is empty', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('No listings yet.')
        ->assertSee('Sample item'); // the hero demo works without any real listings
});

it('sends an unknown category back to the clean page with an error', function () {
    $this->get('/?category=does-not-exist')
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('category');
});

it('greets signed-in students instead of asking them to join', function () {
    $user = User::factory()->create(['name' => 'Nusrat Jahan']);

    $this->actingAs($user)->get('/')
        ->assertOk()
        ->assertSee('Welcome back, Nusrat.')
        ->assertDontSee('Join free');
});

it('returns only the listings board when filtering in place', function () {
    Listing::factory()->create(['title' => 'Casio scientific calculator']);

    $this->withHeader('X-Fragment', 'fresh')->get('/?q=calculator')
        ->assertOk()
        ->assertHeader('Vary', 'X-Fragment')
        ->assertSee('Casio scientific calculator')
        ->assertSee('id="fresh"', false)
        ->assertDontSee('<html', false)
        ->assertDontSee('Buy, sell, rent and book');
});

it('shows 8 listings per page by default and lets visitors choose 16 or 24', function () {
    Listing::factory()->count(20)->create();

    expect($this->get('/')->viewData('listings')->count())->toBe(8);
    expect($this->get('/?per_page=16')->viewData('listings')->count())->toBe(16);
    expect($this->withHeader('X-Fragment', 'fresh')->get('/?per_page=24')->viewData('listings')->count())->toBe(20);
});

it('rejects a page size that is not offered', function () {
    $this->get('/?per_page=500')
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('per_page');
});

it('demonstrates checkout on a sample item, not a real student listing', function () {
    $real = Listing::factory()->create(['title' => 'Newest real listing']);

    $html = $this->get('/')->assertOk()
        ->assertSee('Sample item')
        ->assertSee('Example only')
        ->getContent();

    // The real listing appears once, on the board; it isn't promoted in the hero or the examples.
    expect(substr_count($html, 'Newest real listing'))->toBe(1);
});

it('shows the rent and booking examples without any real listings', function () {
    $this->get('/')->assertOk()
        ->assertSee('Sample rental')
        ->assertSee('Sample tutoring session');
});
