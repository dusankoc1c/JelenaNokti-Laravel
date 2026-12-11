<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceOption;
use App\Services\CategoryTreeService;
use App\Services\ImageOptimizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller
{
    public function __construct(
        private CategoryTreeService $categoryTreeService,
        private ImageOptimizer $imageOptimizer
    ) {}

    public function index()
    {
        $services = Service::with('category.parent')
            ->orderBy('category_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.services.index', [
            'services' => $services,
        ]);
    }

    public function create()
    {
        return view('admin.services.form', [
            'service' => null,
            'categoryOptions' => $this->categoryTreeService->buildFlatList(),
            'groups' => $this->buildGroupsForForm(null),
        ]);
    }

    public function store(ServiceRequest $request)
    {
        $data = $request->validated();

        // Slika se obradjuje pre upisa u bazu: ako ne prodje, nista se ne menja
        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $this->imageOptimizer->storeServiceImage($request->file('image'));
        }

        $this->withImageCleanup($imagePath, function () use ($request, $data, $imagePath) {
            DB::transaction(function () use ($request, $data, $imagePath) {
                $service = Service::create([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'price' => $this->resolvePrice($request, $data),
                    'duration_minutes' => $data['duration_minutes'],
                    'image_path' => $imagePath,
                    'is_active' => $request->boolean('is_active'),
                    'sort_order' => $data['sort_order'] ?? 0,
                ]);

                $this->saveOptionGroups($service, $data['option_groups'] ?? []);
            });
        });

        return redirect()->route('admin.services.index')->with('success', __('messages.service_created'));
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', [
            'service' => $service,
            'categoryOptions' => $this->categoryTreeService->buildFlatList(),
            'groups' => $this->buildGroupsForForm($service),
        ]);
    }

    public function update(ServiceRequest $request, Service $service)
    {
        $data = $request->validated();

        // Nova slika se obradjuje pre izmena, a stara se brise tek kad se sve uspesno sacuva
        $oldImagePath = $service->image_path;
        $newImagePath = null;
        $imagePath = $oldImagePath;

        if ($request->hasFile('image')) {
            $newImagePath = $this->imageOptimizer->storeServiceImage($request->file('image'));
            $imagePath = $newImagePath;
        } elseif ($request->boolean('remove_image')) {
            $imagePath = null;
        }

        $this->withImageCleanup($newImagePath, function () use ($request, $data, $service, $imagePath) {
            DB::transaction(function () use ($request, $data, $service, $imagePath) {
                $service->update([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'price' => $this->resolvePrice($request, $data),
                    'duration_minutes' => $data['duration_minutes'],
                    'image_path' => $imagePath,
                    'is_active' => $request->boolean('is_active'),
                    'sort_order' => $data['sort_order'] ?? 0,
                ]);

                $this->deleteOptionGroups($service);
                $this->saveOptionGroups($service, $data['option_groups'] ?? []);
            });
        });

        if ($oldImagePath !== null && $oldImagePath !== $imagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('admin.services.index')->with('success', __('messages.service_updated'));
    }

    public function toggle(Service $service)
    {
        $service->is_active = !$service->is_active;
        $service->save();

        if ($service->is_active) {
            $message = __('messages.service_activated');
        } else {
            $message = __('messages.service_deactivated');
        }

        return redirect()->route('admin.services.index')->with('success', $message);
    }

    public function destroy(Service $service)
    {
        DB::transaction(function () use ($service) {
            $this->deleteImage($service);
            $this->deleteOptionGroups($service);
            $service->delete();
        });

        return redirect()->route('admin.services.index')->with('success', __('messages.service_deleted'));
    }

    private function resolvePrice(ServiceRequest $request, array $data)
    {
        if ($request->boolean('price_on_request')) {
            return null;
        }

        return $data['price'];
    }

    private function saveOptionGroups(Service $service, array $groups): void
    {
        $groupOrder = 0;

        foreach ($groups as $groupData) {
            $group = $service->optionGroups()->create([
                'name' => $groupData['name'],
                'is_required' => !empty($groupData['is_required']),
                'sort_order' => $groupOrder,
            ]);

            $optionOrder = 0;

            foreach ($groupData['options'] as $optionData) {
                $group->options()->create([
                    'name' => $optionData['name'],
                    'price_delta' => $optionData['price_delta'] ?? 0,
                    'duration_delta' => $optionData['duration_delta'] ?? 0,
                    'sort_order' => $optionOrder,
                ]);

                $optionOrder++;
            }

            $groupOrder++;
        }
    }

    private function deleteOptionGroups(Service $service): void
    {
        $groupIds = $service->optionGroups()->pluck('id');

        ServiceOption::whereIn('option_group_id', $groupIds)->delete();
        $service->optionGroups()->delete();
    }

    // Ako upis u bazu ne uspe, tek sacuvana slika se brise (da ne ostane fajl koji niko ne koristi)
    private function withImageCleanup(?string $imagePath, callable $save): void
    {
        try {
            $save();
        } catch (\Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }
    }

    private function deleteImage(Service $service): void
    {
        if ($service->image_path !== null) {
            Storage::disk('public')->delete($service->image_path);
        }
    }

    private function buildGroupsForForm(?Service $service): array
    {
        $oldGroups = old('option_groups');

        if ($oldGroups !== null) {
            return $oldGroups;
        }

        $groups = [];

        if ($service !== null) {
            $savedGroups = $service->optionGroups()->with('options')->get();

            foreach ($savedGroups as $savedGroup) {
                $optionsArray = [];

                foreach ($savedGroup->options as $savedOption) {
                    $optionsArray[] = [
                        'name' => $savedOption->name,
                        'price_delta' => $savedOption->price_delta,
                        'duration_delta' => $savedOption->duration_delta,
                    ];
                }

                $groups[] = [
                    'name' => $savedGroup->name,
                    'is_required' => $savedGroup->is_required,
                    'options' => $optionsArray,
                ];
            }
        }

        return $groups;
    }
}
