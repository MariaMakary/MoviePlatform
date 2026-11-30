@props(['users', 'max' => 4])

<span {{ $attributes->class('flex -space-x-2.5') }}>
    @foreach (collect($users)->take($max) as $user)
        <x-avatar :name="$user['name'] ?? 'Someone'" :src="$user['avatar'] ?? null" size="sm" class="ring-surface-1" />
    @endforeach
</span>
