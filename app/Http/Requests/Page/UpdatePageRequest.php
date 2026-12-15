<?php

namespace App\Http\Requests\Page;

use App\Http\Requests\Page\Concerns\HasPageRules;
use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;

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

        return $this->user()?->can('update', $this->resolvedPage) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $page = $this->resolvedPage ?? Page::find($this->route('id'));

        return $this->pageRules($page);
    }
}
