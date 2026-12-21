<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class RestaurantLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public string $activeNav = 'dashboard',
    ) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('layouts.restaurant');
    }
}
