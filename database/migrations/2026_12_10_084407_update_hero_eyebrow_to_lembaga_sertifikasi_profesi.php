<?php

use App\Models\SitePage;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $defaults = SitePage::defaultContent();

        foreach (SitePage::query()->where('kind', 'landing')->get() as $page) {
            $content = $page->landingContent();
            $content['hero']['title'] = $defaults['hero']['title'];

            SitePage::withoutEvents(static fn () => $page->update(['content' => $content]));
        }
    }

    public function down(): void {}
};
