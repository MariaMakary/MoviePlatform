<?php

namespace App\Services\Clients;

/** Every service the Gateway calls, with its client, in the order pages list them (health checks). */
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
