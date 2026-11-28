<?php

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;

/** F2: search, filter and sort on the landing board. A listing's campus is its seller's campus. */
function sellerOn(string $email): User
{
    return User::factory()->create(['email' => $email]); // campus is worked out from the email
}

it('shows a student only their own campus when they choose My campus', function () {
    $bracu = sellerOn('rahim@g.bracu.ac.bd');
    Listing::factory()->create(['user_id' => $bracu->id, 'title' => 'BRACU desk lamp']);
    Listing::factory()->create(['user_id' => sellerOn('karim@northsouth.edu')->id, 'title' => 'NSU desk fan']);
    $student = sellerOn('nadia@g.bracu.ac.bd');

    $this->actingAs($student)->get('/?campus=mine')
        ->assertOk()->assertSee('BRACU desk lamp')->assertDontSee('NSU desk fan');

    $this->actingAs($student)->get('/')
        ->assertSee('BRACU desk lamp')->assertSee('NSU desk fan')
        ->assertSee('Your campus');
});

it('never lets a guest filter by campus', function () {
    Listing::factory()->create(['user_id' => sellerOn('rahim@g.bracu.ac.bd')->id, 'title' => 'BRACU desk lamp']);
    Listing::factory()->create(['user_id' => sellerOn('karim@northsouth.edu')->id, 'title' => 'NSU desk fan']);

    $this->get('/?campus=mine')
        ->assertOk()->assertSee('BRACU desk lamp')->assertSee('NSU desk fan')
        ->assertDontSee('Your campus');
});

it('refuses an unknown campus filter value', function () {
    $this->actingAs(sellerOn('nadia@g.bracu.ac.bd'))->get('/?campus=nsu')
        ->assertRedirect(route('home'))->assertSessionHasErrors('campus');
});

it('filters by the price buyers see, counting a rental by its daily rate', function () {
    Listing::factory()->create(['title' => 'Cheap pen', 'price' => 50]);
    Listing::factory()->create(['title' => 'Mid calculator', 'price' => 900]);
    Listing::factory()->create(['title' => 'Pricey laptop', 'price' => 40000]);
    Listing::factory()->forRent()->create(['title' => 'Camera to rent', 'daily_rate' => 500]);

    $this->get('/?min_price=100&max_price=1000')
        ->assertSee('Mid calculator')->assertSee('Camera to rent')
        ->assertDontSee('Cheap pen')->assertDontSee('Pricey laptop');
});

it('shows an error when the lowest price is above the highest', function () {
    $this->get('/?min_price=500&max_price=100')
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors(['max_price' => 'The highest price must be at least the lowest.']);
});

it('filters by condition', function () {
    Listing::factory()->create(['title' => 'Brand new kettle', 'condition' => 'new']);
    Listing::factory()->create(['title' => 'Worn chair', 'condition' => 'poor']);

    $this->get('/?condition=new')->assertSee('Brand new kettle')->assertDontSee('Worn chair');
    $this->get('/?condition=broken')->assertSessionHasErrors('condition');
});

it('sorts by price both ways and by newest', function () {
    Listing::factory()->create(['title' => 'Middle item', 'price' => 500, 'created_at' => now()->subDays(2)]);
    Listing::factory()->create(['title' => 'Cheapest item', 'price' => 100, 'created_at' => now()->subDay()]);
    Listing::factory()->create(['title' => 'Dearest item', 'price' => 900, 'created_at' => now()->subDays(3)]);

    $this->get('/?sort=price_asc#fresh')->assertSeeInOrder(['Cheapest item', 'Middle item', 'Dearest item']);
    $this->get('/?sort=price_desc')->assertSeeInOrder(['Dearest item', 'Middle item', 'Cheapest item']);
    $this->get('/')->assertSeeInOrder(['Cheapest item', 'Middle item', 'Dearest item']); // newest first
    $this->get('/?sort=random')->assertSessionHasErrors('sort');
});

it('combines every filter and still shows only active listings', function () {
    $books = Category::factory()->create(['slug' => 'textbooks']);
    $student = sellerOn('nadia@g.bracu.ac.bd');
    $bracu = sellerOn('rahim@g.bracu.ac.bd');
    $match = ['user_id' => $bracu->id, 'category_id' => $books->id, 'condition' => 'good', 'price' => 600];

    Listing::factory()->create([...$match, 'title' => 'Calculus textbook good copy']);
    Listing::factory()->sold()->create([...$match, 'title' => 'Calculus textbook sold copy']);
    Listing::factory()->create([...$match, 'title' => 'Calculus textbook pricey copy', 'price' => 5000]);
    Listing::factory()->create([...$match, 'title' => 'Calculus textbook worn copy', 'condition' => 'poor']);
    Listing::factory()->create([...$match, 'title' => 'Calculus textbook NSU copy', 'user_id' => sellerOn('karim@northsouth.edu')->id]);

    $this->actingAs($student)
        ->get('/?q=calculus&category=textbooks&min_price=100&max_price=1000&condition=good&campus=mine')
        ->assertSee('Calculus textbook good copy')
        ->assertDontSee('sold copy')->assertDontSee('pricey copy')->assertDontSee('worn copy')->assertDontSee('NSU copy');
});

it('keeps the active filters on category and page-size links', function () {
    $books = Category::factory()->create(['slug' => 'textbooks']);
    Listing::factory()->create(['category_id' => $books->id]);

    $this->actingAs(sellerOn('nadia@g.bracu.ac.bd'))->get('/?sort=price_asc&campus=mine&condition=good')
        ->assertSee(route('home', ['condition' => 'good', 'sort' => 'price_asc', 'campus' => 'mine', 'category' => 'textbooks']).'#fresh')
        ->assertSee(route('home', ['condition' => 'good', 'sort' => 'price_asc', 'campus' => 'mine', 'per_page' => 16]).'#fresh');
});
