<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResourceLibraryController extends Controller
{
    public function index(Request $request): View
    {
        $allResources = collect((array) config('official_resources', []));

        $categories = $allResources
            ->pluck('category')
            ->unique()
            ->values()
            ->all();

        $activeCategory = trim((string) $request->query('category', ''));
        if ($activeCategory !== '' && ! in_array($activeCategory, $categories, true)) {
            $activeCategory = '';
        }

        $search = trim((string) $request->query('q', ''));
        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        $filtered = $allResources
            ->when($activeCategory !== '', fn ($items) => $items->where('category', $activeCategory))
            ->when($search !== '', function ($items) use ($search) {
                $needle = mb_strtolower($search);

                return $items->filter(function (array $item) use ($needle): bool {
                    $haystack = mb_strtolower(implode(' ', [
                        $item['name'] ?? '',
                        $item['repo_label'] ?? '',
                        $item['docs_location'] ?? '',
                        $item['description'] ?? '',
                        $item['format'] ?? '',
                        $item['category'] ?? '',
                    ]));

                    return str_contains($haystack, $needle);
                });
            })
            ->values();

        /** @var ?User $user */
        $user = $request->user();
        $activePath = $user?->activeLearningPath();

        $recommended = $activePath
            ? $allResources
                ->filter(fn (array $item): bool => in_array($activePath->slug, $item['paths'] ?? [], true))
                ->values()
            : collect();

        return view('resources.index', [
            'resources' => $filtered,
            'recommended' => $recommended,
            'activePath' => $activePath,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'search' => $search,
            'totalCount' => $allResources->count(),
        ]);
    }
}
