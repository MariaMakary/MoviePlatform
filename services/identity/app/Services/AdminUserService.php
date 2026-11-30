<?php

namespace App\Services;

use App\Integration\Events\UserBlocked;
use App\Integration\Events\UserDeleted;
use App\Integration\Events\UserUnblocked;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use MoviePlatform\Common\Auth\JwtUser;
use MoviePlatform\Common\Integration\Outbox;

class AdminUserService
{
    public function __construct(private Outbox $outbox, private ProfileService $profiles) {}

    /** Every user, blocked ones and admins included, newest first; $query matches any part of the name or email. */
    public function list(?string $query): Builder
    {
        $users = User::query()->latest()->orderByDesc('id');
        $query = trim($query ?? '');

        if ($query !== '') {
            $pattern = '%'.addcslashes($query, '%_\\').'%';
            $users->where(fn (Builder $where) => $where->where('name', 'ilike', $pattern)->orWhere('email', 'ilike', $pattern));
        }

        return $users;
    }

    public function setBlocked(JwtUser $admin, string $id, bool $blocked): User
    {
        if ($blocked) {
            $this->ensureNotSelf($admin, $id, 'You cannot block your own account.');
        }

        return DB::transaction(function () use ($id, $blocked) {
            $user = User::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($user->is_blocked === $blocked) {
                return $user;
            }

            $user->is_blocked = $blocked;
            $user->save();

            $blocked
                ? $this->outbox->add(UserBlocked::ROUTING_KEY, UserBlocked::data($user))
                : $this->outbox->add(UserUnblocked::ROUTING_KEY, UserUnblocked::data($user));

            return $user;
        });
    }

    /** Deletes the account, its favorite genres (cascade), a pending password reset and its uploaded avatar file. */
    public function delete(JwtUser $admin, string $id): void
    {
        $this->ensureNotSelf($admin, $id, 'You cannot delete your own account.');

        $user = DB::transaction(function () use ($id) {
            $user = User::whereKey($id)->lockForUpdate()->firstOrFail();

            PasswordResetToken::whereKey($user->email)->delete();
            $user->delete();
            $this->outbox->add(UserDeleted::ROUTING_KEY, UserDeleted::data($user));

            return $user;
        });

        // After the commit: a rolled back delete keeps its avatar.
        $this->profiles->deleteAvatarFile($user->avatar);
    }

    private function ensureNotSelf(JwtUser $admin, string $id, string $message): void
    {
        if (strtolower($id) === strtolower($admin->id)) {
            abort(422, $message);
        }
    }
}
