<?php

namespace App\Services;

use App\Http\Resources\ProcessResource;
use App\Models\Process;

class ProcessQueryService
{
    /**
     * Alur asesmen aktif pertama beserta grafnya, atau null bila belum ada.
     *
     * @return array<string, mixed>|null
     */
    public function active(): ?array
    {
        $process = Process::query()->where('is_active', true)->orderBy('order')->orderBy('id')->first();

        return $process ? $this->graph($process->slug, false) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function graph(string $slug, bool $preview = false): array
    {
        $process = Process::query()
            ->when(! $preview, fn ($query) => $query->where('is_active', true))
            ->with(['stages.steps', 'actors', 'connections'])
            ->where('slug', $slug)
            ->firstOrFail();

        return (new ProcessResource($process, $preview))->resolve(request());
    }
}
