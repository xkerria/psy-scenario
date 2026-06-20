<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\RegenerateSafetyKeywords;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RegenerateSafetyKeywordsController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        RegenerateSafetyKeywords::dispatch()->onQueue('evaluations');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'AI 关键词生成任务已提交，正在后台处理中，完成后请刷新页面查看。',
        ]);

        return to_route('admin.safety-keywords.index');
    }
}
