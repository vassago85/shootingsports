<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Enums\Province;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Provider;
use App\Models\Venue;
use App\Support\SearchTokens;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Results per group. Deliberately small — this is a landing
     * surface, not a replacement for the full directory listings.
     */
    private const int LIMIT_PER_GROUP = 10;

    private ?Province $province = null;

    public function __invoke(Request $request): View
    {
        $raw = (string) $request->string('q');
        $tokens = SearchTokens::from($raw);
        $this->province = Province::resolve($request->string('province')->toString());

        $groups = ($tokens === [] && $this->province === null) ? [] : [
            'clubs' => $this->clubs($tokens),
            'ranges' => $this->ranges($tokens),
            'events' => $this->events($tokens),
            'suppliers' => $this->suppliers($tokens),
            'disciplines' => $this->disciplines($tokens),
        ];

        return view('public.search', [
            'query' => trim($raw),
            'tokens' => $tokens,
            'groups' => $groups,
            'totalResults' => array_sum(array_map(static fn (Collection $c): int => $c->count(), $groups)),
        ]);
    }

    /**
     * @param  list<string>  $tokens
     * @return Collection<int, Organisation>
     */
    private function clubs(array $tokens): Collection
    {
        return Organisation::query()
            ->where('status', ListingStatus::Published)
            ->when($this->province !== null, fn (Builder $q) => $q->where('province', $this->province))
            ->tap(fn (Builder $q) => $this->applyTokens($q, $tokens, [
                'name', 'short_name', 'town', 'slug', 'description',
            ]))
            ->orderByDesc('updated_at')
            ->limit(self::LIMIT_PER_GROUP)
            ->get();
    }

    /**
     * @param  list<string>  $tokens
     * @return Collection<int, Venue>
     */
    private function ranges(array $tokens): Collection
    {
        return Venue::query()
            ->where('status', ListingStatus::Published)
            ->when($this->province !== null, fn (Builder $q) => $q->where('province', $this->province))
            ->tap(fn (Builder $q) => $this->applyTokens($q, $tokens, [
                'name', 'town', 'slug', 'description', 'address',
            ]))
            ->orderByDesc('updated_at')
            ->limit(self::LIMIT_PER_GROUP)
            ->get();
    }

    /**
     * Upcoming (or currently running) events only. A past match that
     * matches the query is never shown here.
     *
     * @param  list<string>  $tokens
     * @return Collection<int, Event>
     */
    private function events(array $tokens): Collection
    {
        return Event::query()
            ->with('hostOrganisation:id,name,slug,type')
            ->whereNot('status', EventStatus::Draft)
            ->where(function (Builder $q): void {
                // "Upcoming" = starts in the future, OR started earlier
                // but has not yet ended. The latter keeps a weekend-long
                // match visible on the Saturday for someone searching
                // for it mid-event.
                $q->where('starts_at', '>=', now())
                    ->orWhere(function (Builder $qq): void {
                        $qq->whereNotNull('ends_at')->where('ends_at', '>=', now());
                    });
            })
            ->when($this->province !== null, fn (Builder $q) => $q->whereHas(
                'venue',
                fn (Builder $venue) => $venue->where('province', $this->province),
            ))
            ->where(function (Builder $q) use ($tokens): void {
                foreach ($tokens as $token) {
                    $pattern = SearchTokens::likePattern($token);
                    $q->where(function (Builder $qq) use ($pattern): void {
                        $qq->where('title', 'like', $pattern)
                            ->orWhere('slug', 'like', $pattern)
                            ->orWhere('description', 'like', $pattern)
                            ->orWhereHas('hostOrganisation', fn (Builder $host) => $host->where('name', 'like', $pattern));
                    });
                }
            })
            ->orderBy('starts_at')
            ->limit(self::LIMIT_PER_GROUP)
            ->get();
    }

    /**
     * @param  list<string>  $tokens
     * @return Collection<int, Provider>
     */
    private function suppliers(array $tokens): Collection
    {
        $publicCategories = array_map(
            static fn (ProviderCategory $c): string => $c->value,
            ProviderCategory::publicCases(),
        );

        return Provider::query()
            ->where('status', ListingStatus::Published)
            ->whereIn('category', $publicCategories)
            ->when($this->province !== null, fn (Builder $q) => $q->where('province', $this->province))
            ->tap(fn (Builder $q) => $this->applyTokens($q, $tokens, [
                'name', 'town', 'slug', 'description', 'tagline',
            ]))
            ->orderByDesc('updated_at')
            ->limit(self::LIMIT_PER_GROUP)
            ->get();
    }

    /**
     * @param  list<string>  $tokens
     * @return Collection<int, Discipline>
     */
    private function disciplines(array $tokens): Collection
    {
        return Discipline::query()
            ->where('is_published', true)
            ->tap(fn (Builder $q) => $this->applyTokens($q, $tokens, [
                'name', 'slug', 'short_blurb', 'intro', 'keywords', 'body',
            ]))
            ->orderBy('sort_order')
            ->limit(self::LIMIT_PER_GROUP)
            ->get();
    }

    /**
     * Require that every token appear in at least one of the given
     * columns on each returned row. Tokens are ANDed together; within
     * one token, the columns are ORed.
     *
     * @param  list<string>  $tokens
     * @param  list<string>  $columns
     */
    private function applyTokens(Builder $query, array $tokens, array $columns): void
    {
        $query->where(function (Builder $outer) use ($tokens, $columns): void {
            foreach ($tokens as $token) {
                $pattern = SearchTokens::likePattern($token);

                $outer->where(function (Builder $inner) use ($pattern, $columns): void {
                    foreach ($columns as $column) {
                        $inner->orWhere($column, 'like', $pattern);
                    }
                });
            }
        });
    }
}
