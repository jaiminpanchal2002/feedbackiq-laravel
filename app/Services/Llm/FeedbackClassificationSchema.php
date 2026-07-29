<?php

namespace App\Services\Llm;

use App\Enums\Sentiment;
use Illuminate\Support\Facades\Validator;

/**
 * Guardrail that validates the raw JSON payload returned by an LLM against
 * the shape FeedbackIQ expects, before it is trusted anywhere else in the app.
 */
class FeedbackClassificationSchema
{
    public static function rules(): array
    {
        return [
            'sentiment' => ['required', 'string', 'in:'.implode(',', array_column(Sentiment::cases(), 'value'))],
            'urgency' => ['required', 'integer', 'between:1,5'],
            'themes' => ['required', 'array', 'min:1', 'max:8'],
            'themes.*' => ['required', 'string', 'min:2', 'max:60'],
            'summary' => ['required', 'string', 'min:1', 'max:200'],
        ];
    }

    /**
     * @throws LlmClassificationException
     */
    public static function validate(array $payload): ClassificationResult
    {
        $validator = Validator::make($payload, self::rules());

        if ($validator->fails()) {
            throw new LlmClassificationException(
                'LLM response failed schema validation: '.$validator->errors()->first()
            );
        }

        $data = $validator->validated();

        return new ClassificationResult(
            sentiment: Sentiment::from($data['sentiment']),
            urgency: (int) $data['urgency'],
            themes: array_values(array_map('trim', $data['themes'])),
            summary: trim($data['summary']),
        );
    }
}
