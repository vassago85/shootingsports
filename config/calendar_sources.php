<?php

use App\Imports\CgpsaCalendarImporter;
use App\Imports\MpsaCalendarImporter;
use App\Imports\SapfCalendarImporter;
use App\Imports\SaprfCalendarImporter;
use App\Imports\VektorCalendarImporter;

return [
    [
        'key' => 'saprf',
        'name' => 'South African Precision Rifle Federation',
        'url' => 'https://saprf.co.za/events?view=table',
        'mode' => 'import',
        'importer' => SaprfCalendarImporter::class,
        'notes' => 'JSON feed at /api/v1/events/feed with dates, level, entry state, province, range and town. The public events table is no longer scraped.',
    ],
    [
        'key' => 'mpsa',
        'name' => 'Mpumalanga Practical Shooting Association',
        'url' => 'https://mpsa.net.za/calendar26.html',
        'mode' => 'import',
        'importer' => MpsaCalendarImporter::class,
        'notes' => 'Static HTML table for the season. Dates are a bit messy (31/01) but parseable. Province stays Mpumalanga unless the venue is a known town in another province.',
    ],
    [
        'key' => 'cgpsa',
        'name' => 'Central Gauteng Practical Shooting Association',
        'url' => 'https://cgpsa.co.za/events/',
        'mode' => 'import',
        'importer' => CgpsaCalendarImporter::class,
        'notes' => 'The Events Calendar REST API. Title, dates, venue and category. No fees.',
    ],
    [
        'key' => 'vektor',
        'name' => 'Vektor Shooting Club',
        'url' => 'https://www.vektor.co.za/?post_type=tribe_events',
        'mode' => 'import',
        'importer' => VektorCalendarImporter::class,
        'notes' => 'The Events Calendar REST API. Monthly Handgun / Rifle&PCC / Shotgun club shoots in Centurion. No fees in feed.',
    ],
    [
        'key' => 'sapf',
        'name' => 'South African Pistol Federation',
        'url' => 'https://www.samarksman.co.za/',
        'mode' => 'import',
        'importer' => SapfCalendarImporter::class,
        'notes' => 'Static HTML table on the home page. Columns: event / date / venue / entry / results. ISSF + NPA/PPC bullseye pistol. Venue strings mention the hosting city, so province is inferred from a short keyword map (Pretoria, Bellville, etc.). Rows without a parsable province are left needsReview.',
    ],
    [
        'key' => 'ctsasa',
        'name' => 'Clay Target Shooting Association of South Africa',
        'url' => 'https://ctsasa.co.za/competition-calendar/',
        'mode' => 'sell',
        'notes' => 'WordPress + PDF year planner. Nationals are already seeded by hand. Club shoots need the embed. Re-checked 2026-10-31: still only an "A2 Year Planner" PDF download, no scrape-able table.',
    ],
    [
        'key' => 'sapsa',
        'name' => 'South African Practical Shooting Association (IPSC)',
        'url' => 'https://sapsa.co.za/calendar',
        'mode' => 'sell',
        'notes' => 'Calendar is a graphic, not a table. Sell them the embed.',
    ],
    [
        'key' => 'nrapa',
        'name' => 'National Rifle and Pistol Association',
        'url' => 'https://nrapa.co.za',
        'mode' => 'sell',
        'notes' => 'Membership and dedicated-status, not a public match feed. Sell the embed to their clubs.',
    ],
    [
        'key' => 'idpa',
        'name' => 'IDPA South Africa',
        'url' => 'https://www.idpa.com/matches/',
        'mode' => 'sell',
        'notes' => 'Global IDPA board, almost no current SA listings. Clubs should embed their own calendar.',
    ],
    [
        'key' => 'sahunters',
        'name' => 'SA Hunters (SA Jagters)',
        'url' => 'https://sahunters.co.za/shooting/2026-streekskietprogram-regional-shooting-program/',
        'mode' => 'sell',
        'notes' => 'Year planner is a SharePoint PDF/XLSX, not a public table. Member GlobalCalendar mixes AGMs with branch shoots. Sell them the embed; nationals can be typed in by staff.',
    ],
    [
        'key' => 'sashf',
        'name' => 'SA Sport and Hunting Federation (SA Sport-Jag)',
        'url' => 'https://sa-sportjag.co.za/calendar.php',
        'mode' => 'sell',
        'notes' => 'Checked 2026-10-31: /calendar.php renders an "All Events List" header with no rows under it. Nothing to scrape today. Revisit when they publish a season — the URL already parks a PHP page so a future importer could key off it.',
    ],
    [
        'key' => 'nrlhunter',
        'name' => 'NRL Hunter South Africa',
        'url' => 'https://www.nrlhuntersa.org/index.php/2027-season-matches',
        'mode' => 'sell',
        'notes' => 'Joomla poster cards: title and town are text, dates are screenshots. Some ENTER buttons go to PractiScore. Sell them the embed; staff can type the season once.',
    ],
    [
        'key' => 'kaapjag',
        'name' => 'Kaapjag (Cape Hunt)',
        'url' => 'https://www.kaapjag.co.za/calendar',
        'mode' => 'sell',
        'notes' => 'Webflow page with an Elfsight calendar widget. No HTML table. Sell them the embed; staff can type championships by hand.',
    ],
    [
        'key' => 'send-it-elr',
        'name' => 'Send It ELR',
        'url' => 'https://shootingsports.co.za/clubs/send-it-elr',
        'mode' => 'sell',
        'notes' => 'Already on the register. They should use the club embed on their own site.',
    ],
    [
        'key' => 'alrha',
        'name' => 'African Long Range Hunters Association (ALRHA)',
        'url' => 'https://alrha.co.za/shoots',
        'mode' => 'sell',
        'notes' => 'No public match table. Sell them the embed. Do not scrape.',
    ],
];
