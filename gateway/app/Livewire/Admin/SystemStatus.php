<?php

namespace App\Livewire\Admin;

use App\Exceptions\ServiceRequestException;
use App\Exceptions\ServiceUnavailable;
use App\Services\Clients\BaseClient;
use App\Services\Clients\ServiceClients;
use App\Services\DisplayTime;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Every service's GET /api/health (its database and RabbitMQ), through its client (1346). "Check again" re-renders,
 * which checks them all again. health() always calls the service (never skipped by ServiceOutages).
 */
#[Layout('layouts.admin')]
#[Title('System status · Admin')]
class SystemStatus extends Component
{
    public function render(): View
    {
        $services = collect(ServiceClients::ALL)->map(fn (string $client, string $service) => $this->check($service, app($client)))->values();

        return view('livewire.admin.system-status', [
            'services' => $services,
            'healthy' => $services->where('state', 'up')->count(),
            'problems' => $services->map(fn (array $s) => $this->problem($s))->filter()->values(),
            'checkedAt' => Carbon::now(DisplayTime::timezone())->format('H:i:s'),
        ]);
    }

    private function check(string $service, BaseClient $client): array
    {
        $started = hrtime(true);
        $health = null;
        $failure = null;

        try {
            $health = $client->health();
        } catch (ServiceUnavailable $e) {
            $failure = $e->getPrevious() instanceof ConnectionException ? 'connection' : 'error';
        } catch (ServiceRequestException|ValidationException) {
            $failure = 'error'; // it answered, but not with its health (e.g. 404, or 429 rate limited)
        }

        $url = config("services.{$service}.url");

        return [
            'service' => $service,
            'name' => Str::headline($service),
            'address' => parse_url((string) $url, PHP_URL_HOST).(parse_url((string) $url, PHP_URL_PORT) ? ':'.parse_url((string) $url, PHP_URL_PORT) : ''),
            'state' => match (true) {
                $health === null => 'down',
                ($health['status'] ?? null) === 'ok' => 'up',
                default => 'degraded',
            },
            'database' => $health['database'] ?? null,
            'rabbitmq' => $health['rabbitmq'] ?? null,
            'ms' => $health === null ? null : (int) round((hrtime(true) - $started) / 1e6),
            'failure' => $failure,
        ];
    }

    /** One part of the summary sentence ("Notification is down"), or null for a healthy service. */
    private function problem(array $s): ?string
    {
        $database = $s['database'] === 'fail';
        $rabbitmq = $s['rabbitmq'] === 'fail';

        return match (true) {
            $s['state'] === 'down' => "{$s['name']} is down",
            $s['state'] === 'up' => null,
            $database && $rabbitmq => "{$s['name']} can't reach its database or RabbitMQ",
            $database => "{$s['name']} can't reach its database",
            $rabbitmq => "{$s['name']} can't reach RabbitMQ",
            default => "{$s['name']} reports a problem",
        };
    }
}
