<?php

namespace App\Services;

use App\Models\Category;

class CategoryTreeService
{
    // Vraca ravnu listu redom (roditelj, pa njegova deca) sa dubinom
    public function buildFlatList(): array
    {
        $allCategories = Category::orderBy('sort_order')->orderBy('name')->get();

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
}
