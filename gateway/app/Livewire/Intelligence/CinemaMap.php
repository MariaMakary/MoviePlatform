<?php

namespace App\Livewire\Intelligence;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cinemas near me')]
class CinemaMap extends Component
{
    public const FALLBACK = ['lat' => 33.8938, 'lng' => 35.5018, 'name' => 'Beirut'];

    public const SEARCH_RADIUS = 10000;

    public function render(): View
    {
        return view('livewire.intelligence.cinema-map', ['fallback' => self::FALLBACK, 'radius' => self::SEARCH_RADIUS]);
    }
}
