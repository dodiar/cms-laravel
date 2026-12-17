<?php

namespace App\Http\Requests\Page;

use App\Enums\ContentStatus;
use App\Http\Requests\Page\Concerns\HasPageRules;
use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    use HasPageRules;

    private ?Page $resolvedPage = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (! ($this->user()?->can('viewAny', Page::class) ?? false)) {
            return false;
        }

        $this->resolvedPage = Page::findOrFail($this->route('id'));

        if (! ($this->user()?->can('update', $this->resolvedPage) ?? false)) {
            return false;
        }

        if (in_array($this->input('intent'), ['publish', 'unpublish'], true)) {
            return $this->user()?->can('publish', $this->resolvedPage) ?? false;
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $page = $this->resolvedPage ?? Page::find($this->route('id'));
        $targetStatus = match ($this->input('intent')) {
            'publish' => ContentStatus::Published,
            'unpublish' => ContentStatus::Draft,
            default => null,
        };

        return [
            ...$this->pageRules($page, $targetStatus),
            'intent' => ['nullable', 'string', Rule::in(['save', 'publish', 'unpublish'])],
        ];
    }
}
