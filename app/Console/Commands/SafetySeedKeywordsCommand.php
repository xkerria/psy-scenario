<?php

namespace App\Console\Commands;

use App\Models\SafetyKeyword;
use App\Services\Training\SafetyKeywordGenerator;
use Illuminate\Console\Command;
use Throwable;

class SafetySeedKeywordsCommand extends Command
{
    protected $signature = 'safety:seed-keywords
                            {--category= : 指定类别 (suicide|violence|harassment|discrimination|sexual|other)}
                            {--dry-run : 仅展示生成结果，不写入数据库}';

    protected $description = '使用 AI 批量生成安全关键词种子数据';

    public function __construct(
        private readonly SafetyKeywordGenerator $keywordGenerator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('正在调用 LLM 生成安全关键词...');

        try {
            $category = $this->option('category');
            $result = $this->keywordGenerator->generate(
                is_string($category) ? $category : null,
            );
        } catch (Throwable $e) {
            $this->error("LLM 调用失败: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("使用 Prompt 模板: {$result->promptVersion}");
        $selectedCategory = is_string($category) ? $category : null;

        if ($this->option('dry-run')) {
            $total = $this->renderPreview($result->keywords);
            $this->info("预览完成，共 {$total} 个关键词（未写入数据库）。");
        } else {
            $total = $this->keywordGenerator->persist($result, $selectedCategory);
            $this->info("已写入 {$total} 个关键词到 safety_keywords 表。");
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, list<string>>  $keywords
     */
    private function renderPreview(array $keywords): int
    {
        $total = 0;

        foreach ($keywords as $category => $patterns) {
            $level = $category === SafetyKeyword::CATEGORY_SUICIDE
                ? SafetyKeyword::LEVEL_URGENT
                : SafetyKeyword::LEVEL_FLAGGED;

            foreach ($patterns as $pattern) {
                $this->line("  [{$level}] [{$category}] {$pattern}");
                $total++;
            }
        }

        return $total;
    }
}
