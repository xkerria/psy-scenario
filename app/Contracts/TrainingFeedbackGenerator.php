<?php

namespace App\Contracts;

use App\Data\Training\TrainingFeedbackResult;
use App\Models\TrainingSession;

interface TrainingFeedbackGenerator
{
    public function generate(TrainingSession $trainingSession): TrainingFeedbackResult;
}
