<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\Destination;
use App\Models\Package;
use App\Models\Post;
use App\Models\TeamMember;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    /** sitemap.xml: halaman statis + semua konten publik. Di-cache 1 jam. */
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap', 3600, function () {
            $urls = [];
            $add = function (string $loc, $lastmod = null, string $freq = 'weekly', string $priority = '0.5') use (&$urls) {
                $urls[] = compact('loc', 'lastmod', 'freq', 'priority');
            };

            $add(route('home'), null, 'daily', '1.0');
            $add(route('packages'), null, 'daily', '0.9');
            $add(route('destinations'), null, 'weekly', '0.8');
            $add(route('blog'), null, 'daily', '0.7');
            foreach (['about', 'contact', 'faq', 'team_members', 'terms', 'privacy'] as $name) {
                $add(route($name), null, 'monthly', '0.4');
            }

            Package::select('slug', 'updated_at')->whereNotNull('slug')->where('slug', '!=', '')->orderBy('id')->each(
                fn ($p) => $add(route('package', $p->slug), $p->updated_at, 'weekly', '0.9'));
            Destination::select('slug', 'updated_at')->whereNotNull('slug')->where('slug', '!=', '')->orderBy('id')->each(
                fn ($d) => $add(route('destination', $d->slug), $d->updated_at, 'monthly', '0.7'));
            Post::select('slug', 'updated_at')->whereNotNull('slug')->where('slug', '!=', '')->orderBy('id')->each(
                fn ($p) => $add(route('post', $p->slug), $p->updated_at, 'monthly', '0.6'));
            BlogCategory::select('slug', 'updated_at')->whereNotNull('slug')->where('slug', '!=', '')->orderBy('id')->each(
                fn ($c) => $add(route('category', $c->slug), $c->updated_at, 'weekly', '0.4'));
            TeamMember::select('slug', 'updated_at')->whereNotNull('slug')->where('slug', '!=', '')->orderBy('id')->each(
                fn ($t) => $add(route('team_member', $t->slug), $t->updated_at, 'yearly', '0.3'));

            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            foreach ($urls as $u) {
                $out .= '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>';
                if ($u['lastmod']) {
                    $out .= '<lastmod>' . $u['lastmod']->toAtomString() . '</lastmod>';
                }
                $out .= '<changefreq>' . $u['freq'] . '</changefreq><priority>' . $u['priority'] . "</priority></url>\n";
            }

            return $out . '</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        if (app()->environment('production')) {
            foreach (['/admin', '/user', '/payment', '/stripe', '/search', '/auth'] as $path) {
                $lines[] = 'Disallow: ' . $path;
            }
        } else {
            // Jangan sampai server staging/lokal ikut terindeks.
            $lines[] = 'Disallow: /';
        }
        $lines[] = '';
        $lines[] = 'Sitemap: ' . route('sitemap');

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
