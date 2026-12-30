<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'permissions'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function allows(string $page, string $action = 'see'): bool
    {
        return in_array($action, $this->permissions[$page] ?? [], true);
    }

    /**
     * Keep only pages and actions that exist. Anyone who may do something on a page may also see it.
     *
     * @param  array<string, mixed>  $permissions
     * @return array<string, list<string>>
     */
    public static function cleanPermissions(array $permissions): array
    {
        $clean = [];
        foreach (config('access.groups') as $pages) {
            foreach ($pages as $page => [, , , $actions]) {
                $chosen = array_values(array_intersect($actions, (array) ($permissions[$page] ?? [])));
                if ($chosen !== []) {
                    $clean[$page] = array_values(array_unique(['see', ...$chosen]));
                }
            }
        }

        return $clean;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}
