<?php

namespace App\Services\Clients;

class IntelligenceClient extends BaseClient
{
    protected string $service = 'intelligence';

    public function recommendations(string $userId): array
    {
        return $this->get('/api/recommendations/'.rawurlencode($userId))['data'];
    }

    public function weatherSuggestions(float $lat, float $lon): array
    {
        return $this->get('/api/suggestions/weather', ['lat' => $lat, 'lon' => $lon])['data'];
    }

    public function calendarIcs(array $event): string
    {
        return $this->postForFile('/api/calendar/ics', $event);
    }

    public function calendarGoogleLink(array $event): string
    {
        return $this->get('/api/calendar/google-link', $event)['data']['url'];
    }
}
