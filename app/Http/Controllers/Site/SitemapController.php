<?php

namespace App\Http\Controllers\Site;

use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Template;
use App\Support\Seo;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addMinutes(60), function (): string {
            $base = Seo::origin();
            $urls = [];

            // Template demo pages are intentionally noindex: they are previews
            // for prospective customers, not search landing pages. Listing a
            // noindex URL here only produces "Excluded by noindex" warnings.
            $templates = Template::query()->where('status', 'active')->get(['slug', 'updated_at']);
            $templatesUpdatedAt = $templates->max('updated_at');

            $urls[] = [
                'loc' => $base.'/',
                // A stable timestamp. Using now() made every crawl look like a
                // fresh change, which search engines learn to ignore.
                'lastmod' => $this->atom($templatesUpdatedAt),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ];
            $urls[] = [
                'loc' => $base.'/templates',
                'lastmod' => $this->atom($templatesUpdatedAt),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];

            Invitation::query()
                ->where('status', InvitationStatus::Active->value)
                ->where(function ($q) {
                    $q->whereNull('active_expires_at')->orWhere('active_expires_at', '>', now());
                })
                ->orderBy('id')
                ->get(['slug', 'updated_at'])
                ->each(function (Invitation $invitation) use ($base, &$urls): void {
                    $urls[] = [
                        'loc' => $base.'/u/'.$invitation->slug,
                        'lastmod' => $this->atom($invitation->updated_at),
                        'changefreq' => 'weekly',
                        'priority' => '0.7',
                    ];
                });

            $items = collect($urls)->unique('loc')->map(function (array $u): string {
                $loc = htmlspecialchars($u['loc'], ENT_XML1);
                $lastmod = isset($u['lastmod']) ? '<lastmod>'.htmlspecialchars((string) $u['lastmod'], ENT_XML1).'</lastmod>' : '';
                $changefreq = isset($u['changefreq']) ? '<changefreq>'.htmlspecialchars((string) $u['changefreq'], ENT_XML1).'</changefreq>' : '';
                $priority = isset($u['priority']) ? '<priority>'.htmlspecialchars((string) $u['priority'], ENT_XML1).'</priority>' : '';

                return "<url><loc>{$loc}</loc>{$lastmod}{$changefreq}{$priority}</url>";
            })->implode('');

            return '<?xml version="1.0" encoding="UTF-8"?>'
                .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
                .$items
                .'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function atom(mixed $value): ?string
    {
        if ($value instanceof Carbon) {
            return $value->toAtomString();
        }

        return $value !== null ? Carbon::parse((string) $value)->toAtomString() : null;
    }
}
