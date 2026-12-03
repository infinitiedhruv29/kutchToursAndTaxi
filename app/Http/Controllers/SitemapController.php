<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $packages = Package::where('is_published', true)
            ->orderBy('updated_at', 'desc')
            ->get();

        $staticRoutes = [
            route('home'),
            route('taxi'),
            route('gallery'),
            route('about'),
            route('contact'),
            route('packages'),
        ];

        return response()
            ->view('sitemap', compact('packages', 'staticRoutes'))
            ->header('Content-Type', 'application/xml');
    }
}
