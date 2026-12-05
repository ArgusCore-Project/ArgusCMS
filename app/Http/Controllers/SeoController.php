<?php

namespace App\Http\Controllers;

use App\Support\Seo;

/** robots.txt and the sitemap, written from what is on the site and the owner's switches. */
class SeoController extends Controller
{
    public function robots()
    {
        return response(Seo::robots(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (Seo::urls() as [$url, $changed]) {
            $xml .= '  <url><loc>'.htmlspecialchars($url, ENT_XML1).'</loc>'.($changed ? '<lastmod>'.$changed.'</lastmod>' : '').'</url>'."\n";
        }
        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
