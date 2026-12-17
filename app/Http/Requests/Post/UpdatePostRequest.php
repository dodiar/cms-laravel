<?php

namespace App\Http\Requests\Post;

use App\Http\Requests\Post\Concerns\HasPostRules;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    use HasPostRules;

    private ?Post $resolvedPost = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (! ($this->user()?->can('viewAny', Post::class) ?? false)) {
            return false;
        }

        $this->resolvedPost = Post::findOrFail($this->route('id'));

        return $this->user()?->can('update', $this->resolvedPost) ?? false;
    }

    /**
     * Strip sentinel values that indicate keeping an existing trashed relation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('category_id') === '__keep_trashed__') {
            $this->offsetUnset('category_id');
        }

        if ($this->input('cover_media_id') === '__keep_trashed__') {
            $this->offsetUnset('cover_media_id');
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $post = $this->resolvedPost ?? Post::find($this->route('id'));

        return $this->postRules($post);
    }
}
