<?php

$router->get('/health', '\MoviePlatform\Common\Http\Controllers\HealthController');

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

$router->get('/users/{id}/followers', 'Api\FollowController@followers');
$router->get('/users/{id}/following', 'Api\FollowController@following');
$router->get('/users/{id}/follow-stats', 'Api\FollowController@stats');
$router->get('/users/{id}/privacy', 'Api\PrivacyController@showFor');
$router->get('/users/{id}/activity', 'Api\ActivityController@ofUser');

$router->group(['middleware' => 'jwt'], function ($router) use ($uuid) {
    $router->post('/follow/{userId}', 'Api\FollowController@store');
    $router->delete('/follow/{userId}', 'Api\FollowController@destroy');
    $router->get('/follow/status', 'Api\FollowController@status');

    $router->get('/feed', 'Api\ActivityController@feed');
    $router->get('/users/active', 'Api\ActivityController@active');

    $router->get('/privacy', 'Api\PrivacyController@show');
    $router->put('/privacy', 'Api\PrivacyController@update');

    $router->post('/movie-nights', 'Api\MovieNightController@store');
    $router->get('/movie-nights', 'Api\MovieNightController@index');
    $router->get("/movie-nights/{id:$uuid}", 'Api\MovieNightController@show');
    $router->post("/movie-nights/{id:$uuid}/invites", 'Api\ParticipantController@invite');
    $router->patch("/movie-nights/{id:$uuid}/rsvp", 'Api\ParticipantController@rsvp');
    $router->post("/movie-nights/{id:$uuid}/candidates", 'Api\VotingController@addCandidate');
    $router->delete("/movie-nights/{id:$uuid}/candidates/{candidateId:$uuid}", 'Api\VotingController@removeCandidate');
    $router->post("/movie-nights/{id:$uuid}/votes", 'Api\VotingController@vote');
    $router->post("/movie-nights/{id:$uuid}/finalize", 'Api\MovieNightController@finalize');
    $router->post("/movie-nights/{id:$uuid}/cancel", 'Api\MovieNightController@cancel');

    $router->get('/rooms', 'Api\RoomController@index');
    $router->get("/rooms/by-movie/{movieId:$uuid}", 'Api\RoomController@byMovie');
    $router->get("/rooms/{id:$uuid}/messages", 'Api\RoomController@messages');
    $router->post("/rooms/{id:$uuid}/messages", 'Api\RoomController@store');
});

$router->group(['middleware' => ['jwt', 'admin']], function ($router) {
    $router->get('/stats', 'Api\StatsController@show');
});
