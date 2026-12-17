<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class StaticPageController extends Controller
{
    public function advertise(): View
    {
        return view('public.static.advertise');
    }

    public function claim(): View
    {
        return view('public.static.claim');
    }

    public function privacy(): View
    {
        return view('public.static.privacy');
    }

    public function accountDeletion(): View
    {
        return view('public.static.account-delete');
    }

    public function terms(): View
    {
        return view('public.static.terms');
    }

    public function payoutTerms(): View
    {
        return view('public.static.payout-terms', [
            'termsVersion' => (string) config('paystack.terms_version'),
        ]);
    }

    public function embedDocs(): View
    {
        return view('public.static.embed');
    }

    public function safeCitizen(): View
    {
        $site = 'https://www.safecitizen.co.za/';
        $socials = [
            ['label' => 'Facebook', 'href' => 'https://www.facebook.com/safecitizensa'],
            ['label' => 'X', 'href' => 'https://x.com/safecitizensa'],
            ['label' => 'Instagram', 'href' => 'https://www.instagram.com/safecitizen_rsa/'],
            ['label' => 'YouTube', 'href' => 'https://www.youtube.com/@SafeCitizenAlliance'],
        ];

        return view('public.static.safe-citizen', [
            'site' => $site,
            'join' => $site.'index.php/become-a-member/',
            'email' => 'members@safecitizen.co.za',
            'registration' => '2020/806087/08',
            'socials' => $socials,
            'links' => [
                ['label' => 'Our story', 'href' => $site.'index.php/about-us/'],
                ['label' => 'Become a member', 'href' => $site.'index.php/become-a-member/'],
                ['label' => 'News', 'href' => $site.'index.php/news/'],
                ['label' => 'Donate', 'href' => $site.'index.php/donate-2/'],
                ['label' => 'Contact', 'href' => $site.'index.php/contact/'],
            ],
            'jsonLd' => [
                '@type' => 'AboutPage',
                'name' => 'Safe Citizen',
                'url' => route('safe-citizen'),
                'description' => 'Safe Citizen Campaign is a South African non-profit that defends lawful firearm owners and works for safer communities.',
                'about' => [
                    '@type' => 'NGO',
                    'name' => 'Safe Citizen Campaign',
                    'legalName' => 'Safe Citizen Campaign',
                    'url' => $site,
                    'email' => 'members@safecitizen.co.za',
                    'identifier' => '2020/806087/08',
                    'areaServed' => [
                        '@type' => 'Country',
                        'name' => 'South Africa',
                    ],
                    'sameAs' => array_column($socials, 'href'),
                ],
            ],
        ]);
    }
}
