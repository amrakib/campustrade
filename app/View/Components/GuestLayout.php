<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Auth pages layout (login, register, password flows). Slots: heading, intro. */
class GuestLayout extends Component
{
    public function __construct(
        public ?string $title = null,
    ) {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
