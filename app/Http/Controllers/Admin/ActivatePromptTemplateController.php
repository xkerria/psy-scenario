<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromptTemplate;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ActivatePromptTemplateController extends Controller
{
    public function __invoke(PromptTemplate $promptTemplate): RedirectResponse
    {
        abort_if($promptTemplate->archived_at !== null, 422, '已归档模板不能激活，请先恢复。');
        abort_unless($promptTemplate->canBeActivated(), 422, '模板通过评估后才能激活。');

        $promptTemplate->markAsActive();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "已激活 {$promptTemplate->version}。",
        ]);

        return to_route('admin.prompt-templates.edit', $promptTemplate);
    }
}
