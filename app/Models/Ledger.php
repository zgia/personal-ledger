<?php

namespace App\Models;

use Database\Factories\LedgerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ledger extends Model
{
    /** @use HasFactory<LedgerFactory> */
    use HasFactory;

    protected $attributes = ['default_currency' => 'EUR'];

    protected $fillable = [
        'user_id',
        'name',
        'default_currency',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<LedgerMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(LedgerMember::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function currencies(): array
    {
        return $this->transactions()->distinct()->pluck('currency')
            ->prepend($this->default_currency)->unique()->values()->all();
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
