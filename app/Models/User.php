<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_admin
 * @property bool $can_review_training_content
 * @property Carbon|null $frozen_at
 * @property string|null $frozen_reason
 * @property string|null $invited_by_user_id
 * @property Carbon|null $invited_at
 * @property string $registration_source
 * @property string|null $consent_version
 * @property string|null $terms_version
 * @property string|null $privacy_version
 * @property string|null $ai_usage_version
 * @property Carbon|null $consented_at
 * @property string|null $utm_source
 * @property string|null $utm_medium
 * @property string|null $utm_campaign
 * @property string|null $utm_content
 * @property string|null $utm_term
 * @property string|null $referrer_host
 * @property string|null $registration_device_hash
 * @property string|null $registration_ip_hash
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUlids, Notifiable;

    public function isAdministrator(): bool
    {
        return $this->is_admin;
    }

    public function canReviewTrainingContent(): bool
    {
        return $this->isAdministrator() && $this->can_review_training_content;
    }

    public function isFrozen(): bool
    {
        return $this->frozen_at !== null;
    }

    /**
     * @return HasMany<TrainingSession, $this>
     */
    public function trainingSessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    /**
     * @return HasMany<LlmUsageLedger, $this>
     */
    public function llmUsageLedgers(): HasMany
    {
        return $this->hasMany(LlmUsageLedger::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invited_by_user_id');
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
            'is_admin' => 'boolean',
            'can_review_training_content' => 'boolean',
            'frozen_at' => 'datetime',
            'invited_at' => 'datetime',
            'consented_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
