<?php

namespace App\Actions\Admin;

use App\Models\RiskEvent;
use App\Models\User;
use App\Services\Risk\RiskControl;
use Illuminate\Http\Request;

class FreezeLearner
{
    public function __construct(
        private readonly RecordAdminAudit $recordAdminAudit,
        private readonly RiskControl $riskControl,
    ) {}

    public function __invoke(
        User $learner,
        bool $frozen,
        ?string $reason,
        User $administrator,
        Request $request,
    ): void {
        $learner->forceFill([
            'frozen_at' => $frozen ? now() : null,
            'frozen_reason' => $frozen ? $reason : null,
        ])->save();

        ($this->recordAdminAudit)(
            actor: $administrator,
            action: $frozen ? 'learner.frozen' : 'learner.unfrozen',
            subject: $learner,
            metadata: [
                'reason' => $frozen ? $reason : null,
            ],
            request: $request,
        );

        $this->riskControl->record(
            type: $frozen ? RiskEvent::TYPE_ACCOUNT_FROZEN : RiskEvent::TYPE_ACCOUNT_UNFROZEN,
            request: $request,
            severity: $frozen ? 'high' : 'low',
            metadata: [
                'reason' => $frozen ? $reason : null,
                'administrator_id' => $administrator->id,
            ],
            user: $learner,
        );
    }
}
