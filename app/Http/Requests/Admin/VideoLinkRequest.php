<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VideoLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        return [
            'youtube_url' => ['bail', 'required', 'string', 'max:2000', function (string $attribute, mixed $value, Closure $fail) {
                if (! self::parseVideoId($value)) {
                    $fail('This is not a YouTube video link.');
                }
            }],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ];
    }

    public function videoId(): string
    {
        return (string) self::parseVideoId($this->validated('youtube_url'));
    }

    public function categoryId(): ?int
    {
        return $this->integer('category_id') ?: null;
    }

    /**
     * Accepts watch, youtu.be, shorts, live and embed links, or a bare video ID.
     */
    private static function parseVideoId(string $link): ?string
    {
        $pattern = '~^(?:(?:https?://)?(?:www\.|m\.|music\.)?(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|live/|embed/)))?([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~';

        return preg_match($pattern, trim($link), $matches) ? $matches[1] : null;
    }
}
