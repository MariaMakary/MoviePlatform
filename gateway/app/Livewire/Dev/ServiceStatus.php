<?php

namespace App\Livewire\Dev;

use App\Livewire\Concerns\WithServiceFallback;
use App\Services\Clients\ServiceClients;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Services')]
class ServiceStatus extends Component
{
    use WithServiceFallback;

    public function mount(): void
    {
        abort_unless(app()->isLocal(), 404);
    }

    public function render(): View
    {
        $health = [];

        foreach (ServiceClients::ALL as $service => $client) {
            $health[$service] = $this->fromService($service, fn () => app($client)->health());
        }

        return view('livewire.dev.service-status', ['health' => $health]);
    }
}
