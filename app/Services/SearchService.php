<?php

namespace App\Services;

use App\Models\Blog;
use App\Models\BrandGuideline;
use App\Models\CaseStudy;
use App\Models\Event;
use App\Models\MediaResource;
use App\Models\MediaVideo;
use App\Models\News;
use App\Models\Package;
use App\Models\Page;
use App\Models\PressRelease;
use App\Models\RadioShow;
use App\Models\RandomActsOfKindness;
use App\Models\Recommended;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SearchService
{
    private const PER_SOURCE_LIMIT = 10;

    private const RESULT_LIMIT = 50;

    /**
     * Search every public content type by title and body text.
     *
     * @return array<int, array{title: string, excerpt: string, url: string, type: string, image: string|null, date: string|null}>
     */
    public function searchContent(?string $searchKey): array
    {
        $searchKey = trim((string) $searchKey);

        if ($searchKey === '') {
            return [];
        }

        $like = '%'.$searchKey.'%';
        $published = fn (Builder $query): Builder => $query->where('published', '<=', now());

        $results = array_merge(
            $this->searchModel(
                $published(Blog::query()),
                'name',
                ['name', 'description'],
                'Blog',
                fn (Blog $row): string => $this->blogUrl($row),
                'published',
                $like
            ),
            $this->searchModel(
                Page::query(),
                'name',
                ['name', 'description'],
                'Page',
                fn (Page $row): string => $this->pageUrl($row),
                null,
                $like
            ),
            $this->searchModel(
                $published(News::query()),
                'name',
                ['name', 'description'],
                'News',
                fn (News $row): string => route('news.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                $published(CaseStudy::query()),
                'name',
                ['name', 'description'],
                'Case Study',
                fn (CaseStudy $row): string => route('case-studies.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                Service::query(),
                'title',
                ['title', 'description'],
                'Service',
                fn (Service $row): string => route('service.detail', $row->link),
                null,
                $like
            ),
            $this->searchModel(
                $published(PressRelease::query()),
                'name',
                ['name', 'description'],
                'Press Release',
                fn (PressRelease $row): string => route('press-releases.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                $published(RadioShow::query()),
                'name',
                ['name', 'description'],
                'Radio Show',
                fn (RadioShow $row): string => route('jmor-shows.detail', $row->link),
                'show_date',
                $like
            ),
            $this->searchModel(
                $published(Event::query()),
                'name',
                ['name', 'description'],
                'Event',
                fn (Event $row): string => route('events.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                $published(MediaResource::query()),
                'name',
                ['name', 'description'],
                'Media Resource',
                fn (MediaResource $row): string => route('media-resources.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                $published(MediaVideo::query()),
                'name',
                ['name', 'description'],
                'Video',
                fn (MediaVideo $row): string => route('media-video.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                $published(Recommended::query()),
                'name',
                ['name', 'description'],
                'Recommended',
                fn (Recommended $row): string => route('recommended.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                $published(RandomActsOfKindness::query()),
                'name',
                ['name', 'description'],
                'Random Acts',
                fn (RandomActsOfKindness $row): string => route('random-acts-of-kindness.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                $published(BrandGuideline::query()),
                'name',
                ['name', 'description'],
                'Brand Guideline',
                fn (BrandGuideline $row): string => route('brand-guidelines.detail', $row->link),
                'published',
                $like
            ),
            $this->searchModel(
                Package::query()->where('status', 1),
                'name',
                ['name', 'heading', 'description'],
                'Package',
                fn (Package $row): string => route('single.package', $row->id),
                null,
                $like
            )
        );

        usort($results, function (array $left, array $right) use ($searchKey): int {
            $titleRank = $this->titleRank($right['title'], $searchKey) <=> $this->titleRank($left['title'], $searchKey);

            if ($titleRank !== 0) {
                return $titleRank;
            }

            // When titles match equally well, keep pages above other content
            // types so a page named for the query is easy to find.
            $typeRank = ($right['type'] === 'Page' ? 1 : 0) <=> ($left['type'] === 'Page' ? 1 : 0);

            if ($typeRank !== 0) {
                return $typeRank;
            }

            $leftDate = $left['date'] ? strtotime($left['date']) : 0;
            $rightDate = $right['date'] ? strtotime($right['date']) : 0;
            $dateRank = $rightDate <=> $leftDate;

            if ($dateRank !== 0) {
                return $dateRank;
            }

            return strcasecmp($left['title'], $right['title']);
        });

        return array_slice($results, 0, self::RESULT_LIMIT);
    }

    /**
     * Search radio shows by name and/or air date.
     */
    public function searchRadioShows(?string $searchKey, ?string $dateKey): array
    {
        return RadioShow::when(! empty($dateKey), function ($query) use ($dateKey) {
            $query->where('show_date', date('Y-m-d', strtotime($dateKey)));
        })
            ->when(! empty($searchKey), function ($query) use ($searchKey) {
                $query->where('name', 'like', '%'.$searchKey.'%');
            })
            ->get()
            ->all();
    }

    /**
     * @param  array<int, string>  $columns
     * @return array<int, array{title: string, excerpt: string, url: string, type: string, image: string|null, date: string|null}>
     */
    private function searchModel(
        Builder $query,
        string $titleColumn,
        array $columns,
        string $type,
        callable $url,
        ?string $dateColumn,
        string $like
    ): array {
        return $query
            ->where(function (Builder $query) use ($columns, $like): void {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', $like);
                }
            })
            ->limit(self::PER_SOURCE_LIMIT)
            ->get()
            ->map(function ($row) use ($titleColumn, $type, $url, $dateColumn): array {
                $title = trim((string) ($row->{$titleColumn} ?? ''));
                $image = trim((string) ($row->image ?? ''));

                return [
                    'title' => $title,
                    'excerpt' => $this->excerpt($row->description ?? ''),
                    'url' => $url($row),
                    'type' => $type,
                    'image' => $image !== '' ? $image : null,
                    'date' => $dateColumn ? ($row->{$dateColumn} ?? null) : null,
                ];
            })
            ->filter(fn (array $result): bool => $result['title'] !== '')
            ->values()
            ->all();
    }

    /**
     * Rank exact title matches above prefix matches, title matches, and
     * body-only matches so a page named for the query is not buried by date.
     */
    private function titleRank(string $title, string $searchKey): int
    {
        $title = Str::lower(trim($title));
        $searchKey = Str::lower(trim($searchKey));

        if ($title === $searchKey) {
            return 4;
        }

        if (Str::startsWith($title, $searchKey)) {
            return 3;
        }

        if (Str::contains($title, $searchKey)) {
            return 2;
        }

        return 1;
    }

    private function blogUrl(Blog $blog): string
    {
        $link = (string) $blog->link;

        if (Str::startsWith($link, ['http://', 'https://'])) {
            return $link;
        }

        return route('blog.detail', Str::after($link, 'blog/'));
    }

    private function pageUrl(Page $page): string
    {
        $link = (string) $page->link;

        if (Str::startsWith($link, ['http://', 'https://'])) {
            return $link;
        }

        return url($link);
    }

    private function excerpt(?string $description): string
    {
        $text = html_entity_decode(strip_tags((string) $description), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit(Str::squish($text), 240);
    }
}
