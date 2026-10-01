<?php

namespace App\Http\Controllers;

use App\Services\Settings;
use App\Services\SiteContent;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $portal = Settings::portal();

        $faqs = SiteContent::homeFaqs($portal);

        return view('site.home', ['p' => $portal, 'faqs' => $faqs, 'schema' => SiteContent::homeSchema($portal, $faqs)]);
    }

    public function pricing(): View
    {
        $portal = Settings::portal();
        $faqs = SiteContent::pricingFaqs($portal);

        return view('site.pricing', ['p' => $portal, 'faqs' => $faqs, 'schema' => SiteContent::pricingSchema($portal, $faqs)]);
    }

    public function docs(): View
    {
        $portal = Settings::portal();

        return view('site.docs', ['p' => $portal, 'schema' => SiteContent::docsSchema($portal)]);
    }

    public function authPage(): View
    {
        return view('auth.login', ['p' => Settings::portal()]);
    }

    public function dashboard(): View
    {
        return view('app.dashboard');
    }

    public function console(): View
    {
        return view('admin.console');
    }
}
