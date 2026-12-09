<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class Menu extends Model
{
    protected $table = 'menu';

    public $timestamps = false;

    protected $fillable = [
        'parent_id',
        'title',
        'url',
        'position',
        'group_id',
        'menu_type',
        'page_id',
    ];

    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id', 'id')
            ->orderBy('position', 'asc');
    }

    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive');
    }

    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function group()
    {
        return $this->belongsTo(MenuGroup::class, 'group_id');
    }

    public static function tree()
    {
        return static::where('parent_id', 0)
            ->orderBy('position', 'asc')
            ->with('childrenRecursive')
            ->get();
    }

    /**
     * The tree for public navigation, without links that have no usable
     * destination, an empty CMS page, or a Coming Soon placeholder.
     */
    public static function navigationTree()
    {
        return static::tree()
            ->map(fn (Menu $item) => static::visibleItem($item))
            ->filter()
            ->values();
    }

    private static function visibleItem(Menu $item, bool $isRoot = true): ?self
    {
        $children = $item->childrenRecursive
            ->map(fn (Menu $child) => static::visibleItem($child, false))
            ->filter()
            ->values();

        $item->setRelation('childrenRecursive', $children);

        if ($children->isNotEmpty()) {
            return $item;
        }

        $url = trim((string) $item->url);

        if ($url === '') {
            return $isRoot && strcasecmp(trim($item->title), 'Home') === 0 ? $item : null;
        }

        return static::destinationIsVisible($item, $url) ? $item : null;
    }

    private static function destinationIsVisible(Menu $item, string $url): bool
    {
        if (preg_match('#^(https?://|mailto:|tel:|\#)#i', $url) === 1) {
            return true;
        }

        $link = ltrim($url, '/');

        if (static::routeIsComingSoon($link)) {
            return false;
        }

        if (static::isTestimonialsLink($link) && ! Testimonial::published()->exists()) {
            return false;
        }

        $page = $item->page_id > 0
            ? Page::find($item->page_id)
            : Page::where('link', $link)->first();

        if ($page) {
            return ! static::pageIsEmpty($page);
        }

        if ($item->page_id > 0) {
            return false;
        }

        return static::routeExistsForPath($link);
    }

    private static function routeIsComingSoon(string $url): bool
    {
        if (! Route::has($url)) {
            return false;
        }

        $route = Route::getRoutes()->getByName($url);
        $action = $route?->getAction() ?? [];

        return ($route?->defaults['view'] ?? null) === 'frontend.coming-soon'
            || ($route?->defaults['coming_soon'] ?? false) === true
            || ($action['view'] ?? null) === 'frontend.coming-soon';
    }

    private static function isTestimonialsLink(string $url): bool
    {
        return $url === 'testimonials' || Route::getRoutes()->getByName($url)?->uri() === 'testimonials';
    }

    private static function pageIsEmpty(Page $page): bool
    {
        if (trim((string) $page->image) !== '') {
            return false;
        }

        $description = (string) $page->description;

        if (preg_match('/<(img|svg|video|iframe|object|embed)\b/i', $description) === 1) {
            return false;
        }

        $text = html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{00A0}]+/u', '', $text) === '';
    }

    private static function routeExistsForPath(string $path): bool
    {
        if (Route::has($path)) {
            return true;
        }

        foreach (Route::getRoutes() as $route) {
            if ($route->getName() === 'pages') {
                continue;
            }

            $uri = trim($route->uri(), '/');

            if ($uri === $path) {
                return true;
            }

            $pattern = '#^'.preg_replace('/\{[^}]+\}/', '[^/]+', $uri).'$#';

            if (preg_match($pattern, $path) === 1) {
                return true;
            }
        }

        return false;
    }
}
