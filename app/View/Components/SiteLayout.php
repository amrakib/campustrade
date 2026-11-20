<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Public site layout (hood band nav + footer), used by the landing page. */
class SiteLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
    ) {}

    public function render(): View
    {
        return view('layouts.site');
    }
}
