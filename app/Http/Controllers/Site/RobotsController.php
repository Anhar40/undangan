<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        // Kept in code so the sitemap URL always matches the canonical origin
        // instead of drifting from a hand-edited static file.
        $sitemap = Seo::origin().'/sitemap.xml';

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /login',
            'Disallow: /logout',
            'Disallow: /auth/',
            'Disallow: /invitations',
            'Disallow: /transactions',
            'Disallow: /payment/',
            'Disallow: /templates/*/select',
            'Disallow: /share',
            'Disallow: /api/',
            'Disallow: /storage/',
            '',
            'Sitemap: '.$sitemap,
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
