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
}
