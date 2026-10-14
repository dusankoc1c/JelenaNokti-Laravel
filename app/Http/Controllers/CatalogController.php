<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Service;

class CatalogController extends Controller
{
    public function index()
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

        return view('catalog.index', [
            'tree' => $tree,
        ]);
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
}
