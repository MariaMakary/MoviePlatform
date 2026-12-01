<?php

namespace App\Services\Clients;

final class ServiceClients
{
    public const ALL = [
        'identity' => IdentityClient::class,
        'catalog' => CatalogClient::class,
        'engagement' => EngagementClient::class,
        'social' => SocialClient::class,
        'intelligence' => IntelligenceClient::class,
        'notification' => NotificationClient::class,
    ];
}
