<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Service;

class CatalogService
{
    public function buildGroups(): array
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $services = Service::where('is_active', true)
            ->with('optionGroups.options')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $categoriesByParent = [];

        foreach ($categories as $category) {
            $parentKey = 0;

            if ($category->parent_id !== null) {
                $parentKey = $category->parent_id;
            }

            $categoriesByParent[$parentKey][] = $category;
        }

        $servicesByCategory = [];

        foreach ($services as $service) {
            $servicesByCategory[$service->category_id][] = $service;
        }

        $tree = $this->buildTree(0, $categoriesByParent, $servicesByCategory);

        $groups = [];
        $this->flattenTree($tree, 0, $groups);

        return $groups;
    }

    private function buildTree($parentKey, $categoriesByParent, $servicesByCategory): array
    {
        $nodes = [];

        if (!isset($categoriesByParent[$parentKey])) {
            return $nodes;
        }

        foreach ($categoriesByParent[$parentKey] as $category) {
            $categoryServices = [];

            if (isset($servicesByCategory[$category->id])) {
                $categoryServices = $servicesByCategory[$category->id];
            }

            $children = $this->buildTree($category->id, $categoriesByParent, $servicesByCategory);

            if (count($categoryServices) == 0 && count($children) == 0) {
                continue;
            }

            $nodes[] = [
                'category' => $category,
                'services' => $categoryServices,
                'children' => $children,
            ];
        }

        return $nodes;
    }

    private function flattenTree(array $nodes, int $depth, array &$groups): void
    {
        foreach ($nodes as $node) {
            $groups[] = [
                'category' => $node['category'],
                'depth' => $depth,
                'services' => $node['services'],
            ];

            $this->flattenTree($node['children'], $depth + 1, $groups);
        }
    }
}
