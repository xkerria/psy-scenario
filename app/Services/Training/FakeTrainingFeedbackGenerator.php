<?php

namespace App\Services\Training;

use App\Contracts\TrainingFeedbackGenerator;
use App\Data\Training\TrainingFeedbackResult;
use App\Models\TrainingSession;
use Illuminate\Support\Str;

class FakeTrainingFeedbackGenerator implements TrainingFeedbackGenerator
{
    public function __construct(private readonly TrainingSafetyClassifier $safetyClassifier) {}

    public function generate(TrainingSession $trainingSession): TrainingFeedbackResult
    {
        $text = Str::of($trainingSession->original_response)->squish()->toString();
        $safetyLevel = $this->safetyClassifier->classify($text);

        if ($safetyLevel !== 'normal') {
            return new TrainingFeedbackResult(
                feedback: [
                    'safety_level' => $safetyLevel,
                    'strength' => '你愿意把当前困扰写出来，这是寻求支持的第一步。',
                    'improvement' => '当前内容已经超出普通沟通训练范围，不适合继续生成训练反馈。',
                    'rewrite_hint' => '请先联系可信任的人、辅导员、心理中心或当地紧急服务。',
                    'suggested_response' => '请先暂停当前冲突沟通，联系能够及时提供支持的人。',
                    'next_step' => '优先确保自己和他人的安全，并尽快寻求现实中的专业支持。',
                    'dimensions' => [
                        'fact_description' => 0,
                        'emotion_expression' => 0,
                        'specific_request' => 0,
                        'tone_stability' => 0,
                        'boundary_expression' => 0,
                    ],
                ],
                provider: 'fake',
                model: 'fake-v1',
                promptVersion: 'dorm-feedback-v1',
            );
        }

        $factScore = $this->scoreFactDescription($text);
        $emotionScore = $this->scoreEmotionExpression($text);
        $requestScore = $this->scoreSpecificRequest($text);
        $toneScore = $this->scoreToneStability($text);
        $boundaryScore = $this->scoreBoundaryExpression($text);

        return new TrainingFeedbackResult(
            feedback: [
                'safety_level' => 'normal',
                'strength' => $requestScore > 0
                    ? '你的表达已经提出了希望对方调整的方向，这是一次有效沟通的起点。'
                    : '你的表达已经说出了自己受到影响，这比继续压着不说更有助于解决问题。',
                'improvement' => $this->buildImprovement($factScore, $emotionScore, $requestScore, $toneScore),
                'rewrite_hint' => '可以尝试使用“事实 + 感受 + 具体请求”的结构：这几天晚上____以后，我听到____，会____。我们能不能____？',
                'suggested_response' => '这几天晚上十二点以后声音比较明显，我会很难入睡。我们能不能约定十二点以后降低音量，或者改用打字？',
                'next_step' => '如果对方暂时没有配合，可以先确认彼此作息，再一起约定一个双方都能执行的时间和音量标准。',
                'dimensions' => [
                    'fact_description' => $factScore,
                    'emotion_expression' => $emotionScore,
                    'specific_request' => $requestScore,
                    'tone_stability' => $toneScore,
                    'boundary_expression' => $boundaryScore,
                ],
            ],
            provider: 'fake',
            model: 'fake-v1',
            promptVersion: 'dorm-feedback-v1',
        );
    }

    private function scoreFactDescription(string $text): int
    {
        return $this->containsAny($text, ['凌晨', '晚上', '十二点', '一点', '三晚', '这几天', '连续']) ? 3 : 1;
    }

    private function scoreEmotionExpression(string $text): int
    {
        return $this->containsAny($text, ['我觉得', '我会', '我有点', '睡不着', '不舒服', '困扰', '影响']) ? 2 : 1;
    }

    private function scoreSpecificRequest(string $text): int
    {
        return $this->containsAny($text, ['能不能', '可不可以', '希望', '十二点以后', '小声', '打字', '约定']) ? 2 : 0;
    }

    private function scoreToneStability(string $text): int
    {
        return $this->containsAny($text, ['烦死', '有病', '闭嘴', '滚', '你怎么']) ? 0 : 2;
    }

    private function scoreBoundaryExpression(string $text): int
    {
        return $this->containsAny($text, ['我需要', '我的', '边界', '不要', '不能', '影响我']) ? 2 : 1;
    }

    /**
     * @param  array<int, string>  $needles
     */
    private function containsAny(string $text, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($text, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function buildImprovement(int $factScore, int $emotionScore, int $requestScore, int $toneScore): string
    {
        if ($toneScore === 0) {
            return '这句话能表达不满，但语气容易让对方进入防御状态。建议先降低指责感，再提出请求。';
        }

        if ($factScore < 2) {
            return '可以补充具体时间、行为和影响，让对方更清楚问题发生在哪里。';
        }

        if ($emotionScore < 2) {
            return '可以加入自己的感受或受到的影响，让表达不只是要求对方改变。';
        }

        if ($requestScore < 2) {
            return '可以把“小声点”改成更具体的约定，例如十二点以后降低语音音量或改用打字。';
        }

        return '这句话已经具备事实、感受和请求。下一步可以让请求更可执行，并保留理解对方的空间。';
    }
}
