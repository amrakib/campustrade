<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@g.bracu.ac.bd',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('only university email addresses can register', function (string $email, bool $allowed) {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    if ($allowed) {
        $this->assertAuthenticated();
    } else {
        $response->assertSessionHasErrors(['email' => 'Use your university email address to join CampusTrade.']);
        $this->assertGuest();
    }
})->with([
    'listed domain' => ['rafi@northsouth.edu', true],
    'second domain of one university' => ['rafi@s.diu.edu.bd', true],
    'subdomain where allowed' => ['rafi@bscse.uiu.ac.bd', true],
    'base of a subdomain rule' => ['rafi@du.ac.bd', true],
    'personal email' => ['rafi@gmail.com', false],
    'subdomain where not allowed' => ['rafi@x.northsouth.edu', false],
    'lookalike domain' => ['rafi@evilnorthsouth.edu', false],
]);

test('sign-up attempts are rate limited, so a script cannot mass-create accounts', function () {
    foreach (range(1, 6) as $i) {
        $this->post('/register', ['name' => 'Spam', 'email' => "spam{$i}@g.bracu.ac.bd", 'password' => 'short', 'password_confirmation' => 'short']);
    }

    $this->post('/register', ['name' => 'Spam', 'email' => 'spam7@g.bracu.ac.bd'])->assertStatus(429);
});
