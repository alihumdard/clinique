<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use Publishable, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'description', 'logo', 'website',
        'category_id', 'status', 'is_visible', 'position',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /*
     * Partners are a list the Clinic orders and shows or hides, not a
     * timeline: the table carries is_visible and position, and no
     * published_at.
     */
    protected function publishesOnADate(): bool
    {
        return false;
    }

    protected function hidesIndividualRows(): bool
    {
        return true;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function logoUrl(): string
    {
        return $this->imageUrl($this->logo, 'placeholders/partner-placeholder');
    }

    /**
     * The logo's address, or null for a partner without one.
     *
     * Two kinds of value share the column: a bare name ("uam") is one of
     * the artwork files bundled under public/images/partners, while an
     * upload is a path with a folder and an extension. The grid on the home
     * page read every value as a bundled name, so an uploaded logo was
     * asked for at images/partners/images/partenaires/….png — a 404.
     */
    public function logoSrc(): ?string
    {
        if (blank($this->logo)) {
            return null;
        }

        if (! str_contains($this->logo, '/') && ! str_contains($this->logo, '.')) {
            return asset("images/partners/{$this->logo}.png");
        }

        return \App\Support\Media::url($this->logo);
    }
}
