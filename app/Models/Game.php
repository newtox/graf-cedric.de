<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Game extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'developer_company_id',
        'publisher_company_id',
        'thumbnail',
    ];

    /**
     * Sorts games by title everywhere and gives each game a unique slug
     * when it's created or its title changes.
     */
    protected static function boot(): void
    {
        parent::boot();
        static::addGlobalScope('ordered', function ($query) {
            $query->orderBy('title');
        });

        static::saving(function (Game $game) {
            if ($game->isDirty('title') || empty($game->slug)) {
                $game->slug = static::uniqueSlug($game->title, $game->id);
            }
        });
    }

    /**
     * Builds a URL slug from the title and appends -2, -3 and so on if it's already taken.
     *
     * @param  string  $title
     * @param  int|null  $ignoreId  The game being saved, so it doesn't clash with its own slug.
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'game';
        $slug = $base;
        $i = 2;

        while (static::withoutGlobalScopes()
            ->where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * The company that made the game.
     */
    public function developer(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'developer_company_id');
    }

    /**
     * The company that published the game.
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'publisher_company_id');
    }

    /**
     * Returns the thumbnail as a public URL, or null if the game has none.
     */
    protected function thumbnail(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $value ? asset('storage/' . $value) : null,
        );
    }
}
