<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CertificationScheme;
use Illuminate\Http\Response;
use XMLWriter;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            url('/'),
            url('/tentang-kami'),
            url('/skema-sertifikasi'),
            url('/informasi'),
            url('/galeri'),
            url('/kontak'),
        ];

        $schemes = CertificationScheme::query()
            ->where('is_active', true)
            ->whereNotNull('slug')
            ->orderBy('slug')
            ->get(['slug', 'updated_at']);

        foreach ($schemes as $scheme) {
            $schemeUrl = url('/skema-sertifikasi/'.rawurlencode((string) $scheme->slug));
            $urls[] = [$schemeUrl, $scheme->updated_at?->toDateString()];
        }

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach ($urls as $url) {
            [$loc, $lastModified] = is_array($url) ? $url : [$url, null];
            $xml->startElement('url');
            $xml->writeElement('loc', $loc);
            if ($lastModified !== null) {
                $xml->writeElement('lastmod', $lastModified);
            }
            $xml->endElement();
        }

        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
