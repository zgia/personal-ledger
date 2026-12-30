<?php

namespace App\Models;

use Database\Factories\LedgerMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerMember extends Model
{
    /** @use HasFactory<LedgerMemberFactory> */
    use HasFactory;

    public const ROLE_OWNER = 'owner';

    public const ROLE_EDITOR = 'editor';

    public const ROLE_VIEWER = 'viewer';

    protected $fillable = [
        'ledger_id',
        'user_id',
        'role',
    ];

    public function ledger(): BelongsTo
    {
        return $this->belongsTo(Ledger::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canWrite(): bool
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_EDITOR], true);
    }
}
