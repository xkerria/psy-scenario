<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromptTemplate;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ArchivePromptTemplateController extends Controller
{
    public function __invoke(PromptTemplate $promptTemplate): RedirectResponse
    {
        $promptTemplate->archive();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "已归档 {$promptTemplate->version}。",
        ]);

        return to_route('admin.prompt-templates.index');
    }
}
