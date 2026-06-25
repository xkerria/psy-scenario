<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromptTemplate;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RestorePromptTemplateController extends Controller
{
    public function __invoke(PromptTemplate $promptTemplate): RedirectResponse
    {
        $promptTemplate->restore();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "已恢复 {$promptTemplate->version}。",
        ]);

        return to_route('admin.prompt-templates.edit', $promptTemplate);
    }
}
