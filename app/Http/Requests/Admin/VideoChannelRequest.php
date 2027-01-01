<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Moves the ticked videos, or every video matching the list's filters, to a
 * channel. No channel takes them out of theirs.
 */
class VideoChannelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'channel_id' => ['nullable', 'integer', 'exists:youtube_channels,id'],
            'all_matching' => ['boolean'],
            'video_ids' => ['required_unless:all_matching,1', 'array'],
            'video_ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['video_ids.required_unless' => 'Tick at least one video first.'];
    }
}
