<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'type',
    'severity',
    'ip_hash',
    'device_hash',
    'metadata',
    'occurred_at',
])]
class RiskEvent extends Model
{
    use HasUlids;

    public const TYPE_CAPTCHA_FAILED = 'captcha_failed';

    public const TYPE_REPEAT_CONTENT = 'repeat_content';

    public const TYPE_DEVICE_BULK_ACCOUNTS = 'device_bulk_accounts';

    public const TYPE_ACCOUNT_FROZEN = 'account_frozen';

    public const TYPE_ACCOUNT_UNFROZEN = 'account_unfrozen';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'immutable_datetime',
        ];
    }
}
