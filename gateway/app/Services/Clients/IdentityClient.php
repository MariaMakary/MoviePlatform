<?php

namespace App\Services\Clients;

class IdentityClient extends BaseClient
{
    protected string $service = 'identity';

    private const MAX_IDS = 100;

    public function register(array $data): array
    {
        return $this->post('/api/register', $data)['data'];
    }

    public function login(string $email, string $password): array
    {
        return $this->post('/api/login', ['email' => $email, 'password' => $password])['data'];
    }

    public function exchange(string $code, string $nonce): array
    {
        return $this->post('/api/auth/exchange', ['code' => $code, 'nonce' => $nonce])['data'];
    }

    /** Public profiles (id, name, avatar…) in batches of 100 ids, from task 1145; unknown ids are skipped. */
    public function users(array $ids): array
    {
        $users = [];

        foreach (array_chunk(array_values(array_unique($ids)), self::MAX_IDS) as $chunk) {
            $users = [...$users, ...$this->get('/api/users', ['ids' => implode(',', $chunk)])['data']];
        }

        return $users;
    }

    public function searchUsers(string $query): array
    {
        return $this->get('/api/users/search', ['q' => $query])['data'];
    }

    public function refresh(): array
    {
        return $this->post('/api/token/refresh')['data'];
    }

    public function me(): array
    {
        return $this->get('/api/me')['data'];
    }

    public function updateProfile(string $name, ?string $bio): array
    {
        return $this->put('/api/me', ['name' => $name, 'bio' => $bio])['data'];
    }

    /** Replaces the favorite genres (Catalog genre ids, at most 20; [] clears them). Returns the user with `genre_ids`. */
    public function updateGenres(array $genreIds): array
    {
        return $this->put('/api/me/genres', ['genre_ids' => array_values($genreIds)])['data'];
    }

    public function uploadAvatar(string $contents, string $fileName): array
    {
        return $this->upload('/api/me/avatar', 'avatar', $contents, $fileName)['data'];
    }

    public function changePassword(array $data): void
    {
        $this->put('/api/me/password', $data);
    }

    /** Identity answers the same for every email, so nobody can tell which accounts exist. */
    public function forgotPassword(string $email): void
    {
        $this->post('/api/password/forgot', ['email' => $email]);
    }

    public function resetPassword(array $data): void
    {
        $this->post('/api/password/reset', $data);
    }

    /** Admin (1271): every user with email, role and is_blocked, newest first; $search matches name or email. */
    public function adminUsers(?string $search, int $page = 1, int $perPage = 20): array
    {
        return $this->get('/api/admin/users', array_filter(['q' => $search, 'page' => $page, 'per_page' => $perPage]));
    }

    /** Identity publishes UserBlocked; Engagement and Social then hide the user's content. */
    public function blockUser(string $userId): array
    {
        return $this->patch('/api/admin/users/'.rawurlencode($userId).'/block')['data'];
    }

    public function unblockUser(string $userId): array
    {
        return $this->patch('/api/admin/users/'.rawurlencode($userId).'/unblock')['data'];
    }

    /** Identity publishes UserDeleted; every service then deletes the user's data. */
    public function deleteUser(string $userId): void
    {
        $this->delete('/api/admin/users/'.rawurlencode($userId));
    }

    public function stats(): array
    {
        return $this->get('/api/stats')['data'];
    }
}
