<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Version publiée des conditions générales. */
class TermsVersion extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean', 'published_at' => 'datetime'];
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->latest('published_at')->first();
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(TermsAcceptance::class);
    }

    protected static function booted(): void
    {
        static::saved(function (self $v) {
            if ($v->is_current) {
                static::whereKeyNot($v->getKey())->where('is_current', true)->update(['is_current' => false]);
            }
        });
    }
}
