<?php

namespace App\Livewire\Concerns;

trait RedirectsGuestsToLogin
{
    protected function redirectToLogin(string $message)
    {
        session()->put('url.intended', url()->previous(route('home')));
        session()->flash('info', $message);

        return $this->redirectRoute('login');
    }
}
