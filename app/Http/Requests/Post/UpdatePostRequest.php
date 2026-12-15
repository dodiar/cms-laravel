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
