<?php

namespace Tests\Unit;

use App\Support\PartnerCatalog;
use PHPUnit\Framework\TestCase;

class PartnerCatalogTest extends TestCase
{
    public function test_deduplicates_repeated_partners_and_rejects_unsafe_links_or_logos(): void
    {
        $input = [
            ['name' => ' Jobhun ', 'url' => 'https://jobhun.id', 'logo_url' => null],
            ['name' => 'jobhun', 'url' => 'https://jobhun.id/', 'logo_url' => '/figma/imgImage20.png'],
            ['name' => 'Partner Lain', 'url' => 'javascript:alert(1)', 'logo_url' => 'data:image/svg+xml,unsafe'],
            ['name' => '', 'url' => 'https://example.test', 'logo_url' => null],
        ];
        $copy = $input;

        $result = PartnerCatalog::normalize($input);

        $this->assertCount(2, $result);
        $this->assertSame('/figma/imgImage20.png', $result[0]['logo_url']);
        $this->assertNull($result[1]['url']);
        $this->assertNull($result[1]['logo_url']);
        $this->assertSame($copy, $input);
    }

    public function test_search_is_trimmed_case_insensitive_and_handles_empty_results(): void
    {
        $input = PartnerCatalog::normalize([['name' => 'Jobhun', 'url' => 'https://jobhun.id', 'logo_url' => null]]);

        $this->assertCount(1, PartnerCatalog::search($input, ' JOB '));
        $this->assertSame([], PartnerCatalog::search($input, 'missing'));
        $this->assertSame([], PartnerCatalog::search([], ''));
    }
}
