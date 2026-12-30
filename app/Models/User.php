<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /** @return HasMany<Ledger, $this> */
    public function ledgers(): HasMany
    {
        return $this->hasMany(Ledger::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(LedgerMember::class);
    }

    /** @return BelongsToMany<Ledger, $this> */
    public function memberLedgers(): BelongsToMany
    {
        return $this->belongsToMany(Ledger::class, 'ledger_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function currentLedger(): BelongsTo
    {
        return $this->belongsTo(Ledger::class, 'current_ledger_id');
    }

    public function accessibleLedgers(): Collection
    {
        $owned  = $this->ledgers()->get();
        $shared = $this->memberLedgers()
            ->get()
            ->filter(fn (Ledger $ledger): bool => $ledger->user_id !== $this->id);

        return $owned->concat($shared)->unique('id')->values();
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
