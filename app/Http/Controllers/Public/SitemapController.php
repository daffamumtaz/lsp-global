<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Assessor;
use App\Models\CertificationScheme;
use App\Models\GalleryItem;
use App\Models\OrganizationPosition;
use App\Models\Process;
use App\Models\SitePage;
use App\Models\Tuk;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use XMLWriter;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pageUpdatedAt = SitePage::query()
            ->whereIn('kind', ['landing', 'sections', 'identity', 'profile'])
            ->pluck('updated_at', 'kind');

        $schemeUpdatedAt = CertificationScheme::query()->where('is_active', true)->max('updated_at');
        $tukUpdatedAt = Tuk::query()->where('is_active', true)->max('updated_at');
        $assessorUpdatedAt = Assessor::query()->where('is_active', true)->max('updated_at');
        $galleryUpdatedAt = GalleryItem::query()->max('updated_at');
        $organizationUpdatedAt = OrganizationPosition::query()->max('updated_at');
        $processUpdatedAt = Process::query()->where('is_active', true)->max('updated_at');

        $urls = [
            [url('/'), $this->latestDate([
                $pageUpdatedAt->get('landing'),
                $pageUpdatedAt->get('sections'),
                $pageUpdatedAt->get('identity'),
                $schemeUpdatedAt,
                $tukUpdatedAt,
            ])],
            [url('/tentang-kami'), $this->latestDate([
                $pageUpdatedAt->get('profile'),
                $pageUpdatedAt->get('sections'),
                $pageUpdatedAt->get('identity'),
                $organizationUpdatedAt,
            ])],
            [url('/skema-sertifikasi'), $this->latestDate([
                $pageUpdatedAt->get('sections'),
                $pageUpdatedAt->get('identity'),
                $schemeUpdatedAt,
            ])],
            [url('/informasi'), $this->latestDate([
                $pageUpdatedAt->get('sections'),
                $pageUpdatedAt->get('identity'),
                $assessorUpdatedAt,
                $tukUpdatedAt,
                $processUpdatedAt,
            ])],
            [url('/galeri'), $this->latestDate([
                $pageUpdatedAt->get('sections'),
                $pageUpdatedAt->get('identity'),
                $galleryUpdatedAt,
            ])],
            [url('/kontak'), $this->latestDate([
                $pageUpdatedAt->get('identity'),
                $pageUpdatedAt->get('sections'),
            ])],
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

        foreach ($urls as [$loc, $lastModified]) {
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

    /**
     * @param  array<int, mixed>  $timestamps
     */
    private function latestDate(array $timestamps): ?string
    {
        return collect($timestamps)
            ->filter()
            ->map(static fn (mixed $value): CarbonImmutable => CarbonImmutable::parse($value))
            ->max()
            ?->toDateString();
    }
}
