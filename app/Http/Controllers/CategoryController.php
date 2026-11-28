<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = $request->user()->categories()->withCount('entries')->get();

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->categories()->create($this->validated($request));

        return redirect()->route('categories.index')->with('status', 'Category added.');
    }

    public function update(Request $request, int $category): RedirectResponse
    {
        $model = $request->user()->categories()->findOrFail($category);
        $model->update($this->validated($request, $model->id));

        return redirect()->route('categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Request $request, int $category): RedirectResponse
    {
        $model = $request->user()->categories()->findOrFail($category);

        DB::transaction(function () use ($model) {
            // Keep the entries, as uncategorized (also enforced by the FK).
            $model->entries()->update(['category_id' => null]);
            $model->delete();
        });

        return redirect()->route('categories.index')->with('status', 'Category deleted. Its entries are now uncategorized.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('categories', 'name')
                    ->where('user_id', $request->user()->id)
                    ->ignore($ignoreId),
            ],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'color.regex' => 'The color must be a hex value like #3b82f6.',
        ]);
    }
}
