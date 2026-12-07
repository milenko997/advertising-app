<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Support\CategoryTree;
use Closure;
use Illuminate\Http\Request;

/**
 * 301-redirects category URLs that use the old, detailed categories
 * (before the December 2026 simplification) to their new category, so
 * links from Google and elsewhere keep working:
 *
 *   /kategorija/teretna-vozila                       -> /kategorija/kamioni
 *   /kategorija/teretna-vozila/kombi-panel-van       -> /kategorija/kombi-i-laka-vozila/kombi-i-dostavna-vozila
 *   /kategorija/teretna-vozila/novi-sad              -> /kategorija/kamioni/novi-sad
 *   /kategorija/autobusi/gradski-autobus/novi-sad    -> /kategorija/autobusi/gradski-i-prigradski-autobusi/novi-sad
 */
class RedirectLegacyCategoryUrls
{
    public function handle(Request $request, Closure $next)
    {
        $route  = $request->route();
        $parent = (string) $route->parameter('parent');
        // On /kategorija/{parent}/{x} the second segment is a child or a city.
        $second = $route->parameter('child') ?? $route->parameter('city');
        $third  = $route->parameter('child') !== null ? $route->parameter('city') : null;

        $newParent = $parent;
        $newSecond = $second;

        if ($second !== null && isset(CategoryTree::LEGACY_CHILDREN[$second])
            && ! $this->childExists($parent, $second)) {
            $newSecond = CategoryTree::LEGACY_CHILDREN[$second];
            $newParent = CategoryTree::parentOf($newSecond);
        } elseif (isset(CategoryTree::LEGACY_PARENTS[$parent])
            && ! Category::whereNull('parent_id')->where('slug', $parent)->exists()) {
            $newParent = CategoryTree::LEGACY_PARENTS[$parent];
        }

        if ($newParent === $parent && $newSecond === $second) {
            return $next($request);
        }

        $path = '/kategorija/' . implode('/', array_filter([$newParent, $newSecond, $third], fn ($s) => $s !== null));
        $query = $request->getQueryString();

        return redirect($path . ($query ? '?' . $query : ''), 301);
    }

    private function childExists(string $parentSlug, string $childSlug): bool
    {
        return Category::where('slug', $childSlug)
            ->whereHas('parent', fn ($q) => $q->where('slug', $parentSlug))
            ->exists();
    }
}
