<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'flatList' => $this->buildFlatList(),
        ]);
    }

    public function create(){
        return view('admin.categories.form', [
            'category' => null,
            'parentOptions' => $this->buildFlatList(),
        ]);
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();

        Category::create([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.categories.index')->with('success', __('messages.category_created'));
    }

    public function edit(Category $category)
    {
        $parentOptions = $this->removeCategoryAndDescendants($this->buildFlatList(), $category);

        return view('admin.categories.form', [
            'category' => $category,
            'parentOptions' => $parentOptions,
        ]);
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();

        // Zastita od petlje: roditelj ne sme biti sama kategorija ni njen potomak
        if (isset($data['parent_id'])) {
            $allowedParents = $this->removeCategoryAndDescendants($this->buildFlatList(), $category);
            $allowedIds = [];

            foreach ($allowedParents as $item) {
                $allowedIds[] = $item['category']->id;
            }

            if (!in_array((int) $data['parent_id'], $allowedIds)) {
                throw ValidationException::withMessages([
                    'parent_id' => __('messages.category_invalid_parent'),
                ]);
            }
        }

        $category->update([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.categories.index')->with('success', __('messages.category_updated'));
    }

    public function toggle(Category $category)
    {
        $category->is_active = !$category->is_active;
        $category->save();

        if ($category->is_active) {
            $message = __('messages.category_activated');
        } else {
            $message = __('messages.category_deactivated');
        }

        return redirect()->route('admin.categories.index')->with('success', $message);
    }

    public function destroy(Category $category)
    {
        if ($category->children()->count() > 0) {
            return redirect()->route('admin.categories.index')->with('error', __('messages.category_has_children'));
        }

        if ($category->services()->count() > 0) {
            return redirect()->route('admin.categories.index')->with('error', __('messages.category_has_services'));
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', __('messages.category_deleted'));
    }

    private function validateCategory(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => __('messages.category_name_required'),
            'name.max' => __('messages.category_name_max'),
        ]);
    }

    private function buildFlatList(): array
    {
        $allCategories = Category::withCount('services')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $childrenByParent = [];

        foreach ($allCategories as $category) {
            $parentKey = 0;

            if ($category->parent_id !== null) {
                $parentKey = $category->parent_id;
            }

            $childrenByParent[$parentKey][] = $category;
        }

        $result = [];
        $this->appendChildren(0, 0, $childrenByParent, $result);

        return $result;
    }

    private function appendChildren($parentKey, $depth, $childrenByParent, &$result): void
    {
        if (!isset($childrenByParent[$parentKey])) {
            return;
        }

        foreach ($childrenByParent[$parentKey] as $category) {
            $result[] = ['category' => $category, 'depth' => $depth];
            $this->appendChildren($category->id, $depth + 1, $childrenByParent, $result);
        }
    }

    private function removeCategoryAndDescendants(array $flatList, Category $category): array
    {
        $filtered = [];
        $skipDepth = null;

        foreach ($flatList as $item) {
            if ($skipDepth !== null) {
                if ($item['depth'] > $skipDepth) {
                    continue;
                }
                $skipDepth = null;
            }

            if ($item['category']->id == $category->id) {
                $skipDepth = $item['depth'];
                continue;
            }

            $filtered[] = $item;
        }

        return $filtered;
    }
}
