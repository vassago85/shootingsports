<?php

namespace App\Http\Controllers;

use App\Enums\Province;
use App\Models\Discipline;
use App\Support\JsonLd;
use App\Support\PageIndex;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarMonthController extends Controller
{
    public function __invoke(Request $request): View
    {
        $disciplineSlug = $request->string('discipline')->toString() ?: null;
        $provinceInput = $request->string('province')->toString() ?: null;
        $from = $request->string('from')->toString() ?: null;

        $discipline = $disciplineSlug
            ? Discipline::query()->where('slug', $disciplineSlug)->where('is_published', true)->first()
            : null;

        $province = $provinceInput ? Province::resolve($provinceInput) : null;
        $provinceSlug = $province?->urlSlug() ?? $provinceInput;

        $requestedMonth = $request->string('month')->toString();
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requestedMonth) === 1
            ? $requestedMonth
            : null;

        $crumbs = [
            ['name' => 'Home', 'url' => route('home')],
            ['name' => 'Calendar', 'url' => route('calendar')],
            ['name' => 'Month', 'url' => route('calendar.month')],
        ];

        $page = PageIndex::forCalendarMonth($request);

        return view('public.calendar-month', [
            'discipline' => $disciplineSlug,
            'province' => $provinceSlug,
            'radius' => $request->string('radius')->toString() ?: null,
            'near' => $request->string('near')->toString() ?: null,
            'lat' => $request->string('lat')->toString() ?: null,
            'lng' => $request->string('lng')->toString() ?: null,
            'from' => $from,
            'to' => $request->string('to')->toString() ?: null,
            'family' => $request->string('family')->toString() ?: 'all',
            'novice' => $request->boolean('novice'),
            'confirmed' => $request->boolean('confirmed'),
            'weekend' => $request->boolean('weekend'),
            'kind' => $request->string('kind')->toString() ?: null,
            'month' => $month,
            'seoTitle' => 'Shooting competitions calendar, month view',
            'seoDescription' => 'Upcoming South African shooting matches on a month grid. Filter by discipline, province, and distance.',
            'canonical' => $page->canonical,
            'robots' => $page->robots,
            'jsonLd' => [JsonLd::breadcrumbs($crumbs)],
        ]);
    }
}
