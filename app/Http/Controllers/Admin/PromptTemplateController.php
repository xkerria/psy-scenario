<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePromptTemplateRequest;
use App\Models\PromptTemplate;
use Inertia\Inertia;
use Inertia\Response;

class PromptTemplateController extends Controller
{
    public function index(): Response
    {
        $templates = PromptTemplate::query()
            ->orderBy('type')
            ->orderBy('version')
            ->get()
            ->map(fn (PromptTemplate $template): array => [
                'id' => $template->id,
                'version' => $template->version,
                'type' => $template->type,
                'system_prompt' => $template->system_prompt,
                'user_prompt_template' => $template->user_prompt_template,
                'is_active' => $template->is_active,
            ])
            ->values()
            ->all();

        return Inertia::render('admin/prompt-templates/Index', [
            'templates' => $templates,
            'typeOptions' => $this->typeOptions(),
        ]);
    }

    public function edit(PromptTemplate $promptTemplate): Response
    {
        return Inertia::render('admin/prompt-templates/Edit', [
            'template' => [
                'id' => $promptTemplate->id,
                'version' => $promptTemplate->version,
                'type' => $promptTemplate->type,
                'system_prompt' => $promptTemplate->system_prompt,
                'user_prompt_template' => $promptTemplate->user_prompt_template,
                'is_active' => $promptTemplate->is_active,
            ],
            'typeOptions' => $this->typeOptions(),
        ]);
    }

    public function update(UpdatePromptTemplateRequest $request, PromptTemplate $promptTemplate)
    {
        $validated = $request->validated();

        $promptTemplate->forceFill([
            'version' => $validated['version'],
            'system_prompt' => $validated['system_prompt'],
            'user_prompt_template' => $validated['user_prompt_template'],
        ])->save();

        if ($validated['is_active']) {
            $promptTemplate->markAsActive();
        }

        return to_route('admin.prompt-templates.edit', $promptTemplate)
            ->with('success', 'Prompt 模板已更新。');
    }

    /**
     * @return array<string, string>
     */
    private function typeOptions(): array
    {
        return [
            PromptTemplate::TYPE_GOALS => '目标生成',
            PromptTemplate::TYPE_ROUND => '对话轮次',
            PromptTemplate::TYPE_REPORT => '报告生成',
        ];
    }
}
