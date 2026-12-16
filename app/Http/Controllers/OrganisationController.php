<?php

namespace App\Http\Controllers;

use App\Enums\Division;
use App\Enums\ListingStatus;
use App\Enums\Province;
use App\Filament\Desk\Resources\Organisations\OrganisationResource;
use App\Models\Discipline;
use App\Models\Organisation;
use App\Models\User;
use App\Queries\PublicEventQuery;
use App\Services\Discovery\DiscoveryStats;
use App\Support\JsonLd;
use App\Support\OrganisationResultsQuery;
use App\Support\PageIndex;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganisationController extends Controller
{
    public function __construct(private readonly DiscoveryStats $stats) {}

    public function index(Request $request): View
    {
        $provinceInput = trim($request->string('province')->toString());
        $province = $provinceInput !== '' ? Province::resolve($provinceInput) : null;
        $provinceInvalid = $provinceInput !== '' && $province === null;
        $division = Division::fromPublicQuery($request->string('division')->toString());
        $town = trim($request->string('town')->toString());
        $visitors = $request->boolean('visitors');
        $search = trim($request->string('q')->toString());
        $disciplineSlug = trim($request->string('discipline')->toString());
        $selectedDiscipline = $disciplineSlug !== ''
            ? Discipline::query()->where('slug', $disciplineSlug)->first()
            : null;

        $clubs = Organisation::query()
            ->published()
            ->clubs()
            ->with('disciplines')
            // Invalid province tokens short-circuit to an empty list.
            // Silent fallback to "no province filter" would broaden the
            // result set and hide the typo from the shooter.
            ->when($provinceInvalid, fn ($q) => $q->whereRaw('0 = 1'))
            ->when($province, fn ($q) => $q->where('province', $province))
            ->when($division, fn ($q) => $q->inDivision($division))
            ->when($town !== '', fn ($q) => $q->where('town', 'like', '%'.addcslashes($town, '%_\\').'%'))
            ->when($visitors, fn ($q) => $q->where('visitors_welcome', true))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(function (Builder $inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('short_name', 'like', $like);
                });
            })
            ->when($selectedDiscipline, function (Builder $q) use ($selectedDiscipline): void {
                // Union pivot + event history: a club that runs
                // published matches in the discipline still qualifies
                // even if disciplinables was never populated.
                $treeIds = $selectedDiscipline->treeIds();
                $q->where(function (Builder $inner) use ($treeIds): void {
                    $inner->whereHas('disciplines', fn (Builder $d) => $d->whereIn('disciplines.id', $treeIds))
                        ->orWhereHas('hostedEvents', function (Builder $e) use ($treeIds): void {
                            $e->published()
                                ->whereHas('disciplines', fn (Builder $d) => $d->whereIn('disciplines.id', $treeIds));
                        });
                });
            })
            ->orderBy('name')
            ->get();

        $countPhrase = $this->countPhrase($clubs->count(), 'club', 'clubs');
        $seoTitle = $province ? 'Shooting clubs in '.$province->getLabel() : 'Shooting clubs & series in South Africa';
        $seoDescription = $province
            ? 'Shooting clubs, ranges and series in '.$province->getLabel().'. '.$countPhrase.' on the South African register.'
            : $countPhrase.'. Membership clubs, associations and branded match series across South Africa.';

        $itemList = JsonLd::itemList(
            $clubs->map(fn (Organisation $club): array => [
                'name' => $club->name,
                'url' => $club->isFederationListing()
                    ? route('federations.show', $club->slug)
                    : route('clubs.show', $club->slug),
                'id' => $club->schemaId(),
            ])->all(),
            $seoTitle,
        );

        $breadcrumbs = JsonLd::breadcrumbs([
            ['name' => 'Home', 'url' => route('home')],
            ['name' => 'Clubs & series', 'url' => route('clubs.index')],
        ]);

        // Disciplines dropdown: only publish-eligible top-level
        // disciplines, ordered by name — same UX as the ranges
        // filter.
        $disciplines = Discipline::query()
            ->where('is_published', true)
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();

        $page = PageIndex::forDirectoryIndex('clubs.index', $request);

        return view('public.clubs.index', [
            'clubs' => $clubs,
            'province' => $province,
            'provinceInvalid' => $provinceInvalid,
            'provinceInput' => $provinceInput,
            'division' => $division,
            'town' => $town,
            'visitors' => $visitors,
            'search' => $search,
            'selectedDiscipline' => $selectedDiscipline,
            'disciplines' => $disciplines,
            'provinces' => Province::cases(),
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription,
            'canonical' => $page->canonical,
            'robots' => $page->robots,
            'jsonLd' => [$itemList, $breadcrumbs],
        ]);
    }

    private function countPhrase(int $count, string $singular, string $plural): string
    {
        return match ($count) {
            0 => 'No listings yet',
            1 => '1 '.$singular,
            default => $count.' '.$plural,
        };
    }

    public function show(Organisation $organisation): View
    {
        $this->assertPublished($organisation);
        abort_if($organisation->isFederationListing(), 404);

        $organisation->load('disciplines');

        $events = (new PublicEventQuery(organisationId: $organisation->id))->get();
        $recentResults = OrganisationResultsQuery::forOrganisation($organisation)->limit(10)->get();

        return view('public.clubs.show', [
            'organisation' => $organisation,
            'events' => $events,
            'recentResults' => $recentResults,
            'canAdminister' => $this->viewerAdministersOrganisation($organisation),
            'manageUrl' => OrganisationResource::getUrl('edit', ['record' => $organisation], panel: 'desk'),
            'seo' => Seo::forOrganisation($organisation),
            // Disciplines derived from event history + explicit pivot,
            // so a club that has run three PRS matches shows the PRS
            // tag whether or not staff attached it manually.
            'inferredDisciplines' => $this->stats->inferredDisciplinesForOrganisation($organisation),
            'commonRanges' => $this->stats->commonRangesForOrganisation($organisation),
            'jsonLd' => [
                JsonLd::organisation($organisation),
                JsonLd::breadcrumbs([
                    ['name' => 'Home', 'url' => route('home')],
                    ['name' => 'Clubs & series', 'url' => route('clubs.index')],
                    ['name' => $organisation->name, 'url' => route('clubs.show', $organisation->slug)],
                ]),
            ],
        ]);
    }

    public function federation(Organisation $organisation): View
    {
        $this->assertPublished($organisation);
        abort_unless($organisation->isFederationListing(), 404);

        $organisation->load(['disciplines', 'federatedDisciplines', 'children']);

        $events = (new PublicEventQuery(organisationId: $organisation->id))->get();
        $recentResults = OrganisationResultsQuery::forOrganisation($organisation)->limit(10)->get();

        return view('public.federations.show', [
            'organisation' => $organisation,
            'events' => $events,
            'recentResults' => $recentResults,
            'canAdminister' => $this->viewerAdministersOrganisation($organisation),
            'manageUrl' => OrganisationResource::getUrl('edit', ['record' => $organisation], panel: 'desk'),
            'seo' => Seo::forOrganisation($organisation),
            'inferredDisciplines' => $this->stats->inferredDisciplinesForOrganisation($organisation),
            'commonRanges' => $this->stats->commonRangesForOrganisation($organisation),
            'jsonLd' => [
                JsonLd::organisation($organisation),
                JsonLd::breadcrumbs([
                    ['name' => 'Home', 'url' => route('home')],
                    ['name' => 'Clubs & series', 'url' => route('clubs.index')],
                    ['name' => $organisation->name, 'url' => route('federations.show', $organisation->slug)],
                ]),
            ],
        ]);
    }

    private function viewerAdministersOrganisation(Organisation $organisation): bool
    {
        $viewer = auth()->user();

        return $viewer instanceof User && $viewer->administersOrganisation($organisation);
    }

    private function assertPublished(Organisation $organisation): void
    {
        abort_unless($organisation->status === ListingStatus::Published, 404);
    }
}
