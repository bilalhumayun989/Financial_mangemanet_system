<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'is_owner', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * The owner may do everything; everyone else only what their role allows on that page.
     */
    public function hasAccess(string $page, string $action = 'see'): bool
    {
        return $this->is_owner || ($this->role?->allows($page, $action) ?? false);
    }

    /**
     * The Dashboard, or else the first page this user may open. Null when the role has no page at all.
     */
    public function homeUrl(): ?string
    {
        foreach (config('access.groups') as $pages) {
            foreach ($pages as $page => [, $route, $parameters]) {
                if ($this->hasAccess($page)) {
                    return route($route, $parameters);
                }
            }
        }

        return null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_owner' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
