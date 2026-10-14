<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;

class LandingController extends Controller
{
    public function __construct(private CatalogService $catalogService)
    {}

    public function index()
    {
        return view('landing.index', [
            'heroImageUrl' => $this->findHeroImageUrl(),
            'workImageUrls' => $this->findWorkImageUrls(8),
            'groups' => $this->catalogService->buildGroups(),
        ]);
    }

    // public/images/hero.jpg (ili .jpeg, .png, .webp)
    private function findHeroImageUrl(): ?string
    {
        $extensions = ['jpg', 'jpeg', 'png', 'webp'];

        foreach ($extensions as $extension) {
            $path = public_path('images/hero.' . $extension);

            if (file_exists($path)) {
                return asset('images/hero.' . $extension);
            }
        }

        return null;
    }

    // public/images/radovi/*.jpg, redom po imenu fajla, najvise $limit komada
    private function findWorkImageUrls(int $limit): array
    {
        $urls = [];
        $files = glob(public_path('images/radovi/*.{jpg,jpeg,png,webp}'), GLOB_BRACE);

        if ($files === false) {
            return $urls;
        }

        sort($files);

        for ($i = 0; $i < count($files) && $i < $limit; $i++) {
            $urls[] = asset('images/radovi/' . basename($files[$i]));
        }

        return $urls;
    }
}
