<?php

namespace App\Services\Prompt;

use App\Contracts\PromptTypeEvaluator;
use App\PromptType;
use InvalidArgumentException;
use LogicException;

final class PromptTypeEvaluatorRegistry
{
    /**
     * @var array<string, PromptTypeEvaluator>
     */
    private array $evaluators = [];

    /**
     * @param  iterable<PromptTypeEvaluator>  $evaluators
     */
    public function __construct(iterable $evaluators)
    {
        foreach ($evaluators as $evaluator) {
            $type = $evaluator->type()->value;

            if (isset($this->evaluators[$type])) {
                throw new LogicException("Multiple prompt evaluators are registered for type [{$type}].");
            }

            $this->evaluators[$type] = $evaluator;
        }

        $missingTypes = array_diff(PromptType::values(), array_keys($this->evaluators));
        $unknownTypes = array_diff(array_keys($this->evaluators), PromptType::values());

        if ($missingTypes !== [] || $unknownTypes !== []) {
            throw new LogicException(sprintf(
                'Prompt evaluator registry is incomplete. Missing: [%s]. Unknown: [%s].',
                implode(', ', $missingTypes),
                implode(', ', $unknownTypes),
            ));
        }
    }

    public function for(PromptType|string $type): PromptTypeEvaluator
    {
        $promptType = is_string($type)
            ? PromptType::tryFrom($type)
            : $type;

        if ($promptType === null || ! isset($this->evaluators[$promptType->value])) {
            $value = is_string($type) ? $type : $type->value;

            throw new InvalidArgumentException("Unknown prompt type: {$value}");
        }

        return $this->evaluators[$promptType->value];
    }
}
