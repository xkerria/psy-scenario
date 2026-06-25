<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSafetyKeywordRequest;
use App\Http\Requests\Admin\UpdateSafetyKeywordRequest;
use App\Models\SafetyKeyword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class SafetyKeywordController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['level', 'category', 'source']);

        $paginator = SafetyKeyword::query()
            ->when($filters['level'] ?? null, fn ($q, $v) => $q->byLevel($v))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->byCategory($v))
            ->when($filters['source'] ?? null, fn ($q, $v) => $q->where('source', $v))
            ->orderBy('category')
            ->orderBy('level')
            ->orderBy('pattern')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (SafetyKeyword $kw): array => [
                'id' => $kw->id,
                'pattern' => $kw->pattern,
                'level' => $kw->level,
                'category' => $kw->category,
                'source' => $kw->source,
                'is_active' => $kw->is_active,
                'created_at' => $kw->created_at?->toISOString(),
            ]);

        $stats = [
            'total' => SafetyKeyword::query()->count(),
            'active' => SafetyKeyword::query()->active()->count(),
            'urgent' => SafetyKeyword::query()->active()->byLevel(SafetyKeyword::LEVEL_URGENT)->count(),
            'flagged' => SafetyKeyword::query()->active()->byLevel(SafetyKeyword::LEVEL_FLAGGED)->count(),
        ];

        return Inertia::render('admin/safety-keywords/Index', [
            'keywords' => $paginator,
            'stats' => $stats,
            'filters' => $filters,
            'levelOptions' => $this->levelOptions(),
            'categoryOptions' => $this->categoryOptions(),
            'sourceOptions' => $this->sourceOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/safety-keywords/Edit', [
            'keyword' => null,
            'levelOptions' => $this->levelOptions(),
            'categoryOptions' => $this->categoryOptions(),
        ]);
    }

    public function store(StoreSafetyKeywordRequest $request): RedirectResponse
    {
        SafetyKeyword::query()->create([
            'pattern' => $request->validated('pattern'),
            'level' => $request->validated('level'),
            'category' => $request->validated('category'),
            'source' => SafetyKeyword::SOURCE_MANUAL,
            'is_active' => (bool) $request->validated('is_active', true),
        ]);

        Cache::forget('safety_keywords:active');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => '安全关键词已添加。',
        ]);

        return to_route('admin.safety-keywords.index');
    }

    public function edit(SafetyKeyword $safetyKeyword): Response
    {
        return Inertia::render('admin/safety-keywords/Edit', [
            'keyword' => [
                'id' => $safetyKeyword->id,
                'pattern' => $safetyKeyword->pattern,
                'level' => $safetyKeyword->level,
                'category' => $safetyKeyword->category,
                'source' => $safetyKeyword->source,
                'is_active' => $safetyKeyword->is_active,
            ],
            'levelOptions' => $this->levelOptions(),
            'categoryOptions' => $this->categoryOptions(),
        ]);
    }

    public function update(
        UpdateSafetyKeywordRequest $request,
        SafetyKeyword $safetyKeyword,
    ): RedirectResponse {
        $safetyKeyword->forceFill([
            'pattern' => $request->validated('pattern'),
            'level' => $request->validated('level'),
            'category' => $request->validated('category'),
            'is_active' => (bool) $request->validated('is_active', true),
        ])->save();

        Cache::forget('safety_keywords:active');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "安全关键词「{$safetyKeyword->pattern}」已更新。",
        ]);

        return to_route('admin.safety-keywords.index');
    }

    public function destroy(SafetyKeyword $safetyKeyword): RedirectResponse
    {
        $pattern = $safetyKeyword->pattern;

        $safetyKeyword->delete();

        Cache::forget('safety_keywords:active');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "安全关键词「{$pattern}」已删除。",
        ]);

        return to_route('admin.safety-keywords.index');
    }

    /**
     * @return array<string, string>
     */
    private function levelOptions(): array
    {
        return [
            SafetyKeyword::LEVEL_URGENT => '紧急',
            SafetyKeyword::LEVEL_FLAGGED => '需关注',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function categoryOptions(): array
    {
        return [
            SafetyKeyword::CATEGORY_SUICIDE => '自杀/自残',
            SafetyKeyword::CATEGORY_VIOLENCE => '暴力威胁',
            SafetyKeyword::CATEGORY_HARASSMENT => '骚扰/霸凌',
            SafetyKeyword::CATEGORY_DISCRIMINATION => '歧视/仇恨',
            SafetyKeyword::CATEGORY_SEXUAL => '不当性内容',
            SafetyKeyword::CATEGORY_OTHER => '其他',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function sourceOptions(): array
    {
        return [
            SafetyKeyword::SOURCE_AI_SEED => 'AI 生成',
            SafetyKeyword::SOURCE_MANUAL => '手动添加',
        ];
    }
}
