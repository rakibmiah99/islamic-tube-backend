<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'phone', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The categories the user chose to see; none means all.
     */
    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * The chosen categories with their sub categories, or null for all.
     *
     * @return list<int>|null
     */
    public function interestCategoryIds(): ?array
    {
        $chosen = $this->interests()->get();

        if ($chosen->isEmpty()) {
            return null;
        }

        $tree = Category::tree();

        return $chosen->flatMap(fn (Category $category) => $category->selfAndDescendantIds($tree))
            ->unique()->sort()->values()->all();
    }

    /**
     * The channels the user follows.
     *
     * @return BelongsToMany<YoutubeChannel, $this>
     */
    public function subscriptions(): BelongsToMany
    {
        return $this->belongsToMany(YoutubeChannel::class, 'channel_subscriptions');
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
        ];
    }
}
