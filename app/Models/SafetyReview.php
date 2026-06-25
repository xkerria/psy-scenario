<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $training_session_id
 * @property string|null $reviewer_id
 * @property string $status
 * @property string|null $resolution
 * @property string|null $review_notes
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $appealed_at
 * @property string|null $appeal_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TrainingSession $trainingSession
 * @property-read User|null $reviewer
 */
class SafetyReview extends Model
{
    use HasUlids;

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_ESCALATED = 'escalated';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING_REVIEW,
        self::STATUS_IN_REVIEW,
        self::STATUS_RESOLVED,
        self::STATUS_ESCALATED,
    ];

    public const RESOLUTION_CONFIRMED = 'confirmed';

    public const RESOLUTION_APPEAL_APPROVED = 'appeal_approved';

    public const RESOLUTION_OTHER = 'other';

    /**
     * @var list<string>
     */
    public const RESOLUTIONS = [
        self::RESOLUTION_CONFIRMED,
        self::RESOLUTION_APPEAL_APPROVED,
        self::RESOLUTION_OTHER,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'training_session_id',
        'reviewer_id',
        'status',
        'resolution',
        'review_notes',
        'reviewed_at',
        'appealed_at',
        'appeal_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'appealed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TrainingSession, self>
     */
    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class);
    }

    /**
     * @return BelongsTo<User, self>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeByStatus(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING_REVIEW);
    }

    /**
     * 是否已被学员申诉
     */
    public function isAppealed(): bool
    {
        return $this->appealed_at !== null;
    }

    /**
     * 状态标签映射
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING_REVIEW => '待审查',
            self::STATUS_IN_REVIEW => '审查中',
            self::STATUS_RESOLVED => '已解决',
            self::STATUS_ESCALATED => '已升级',
        ];
    }

    /**
     * 处理结果标签映射
     *
     * @return array<string, string>
     */
    public static function resolutionLabels(): array
    {
        return [
            self::RESOLUTION_CONFIRMED => '确认安全风险',
            self::RESOLUTION_APPEAL_APPROVED => '申诉通过',
            self::RESOLUTION_OTHER => '其他',
        ];
    }
}
