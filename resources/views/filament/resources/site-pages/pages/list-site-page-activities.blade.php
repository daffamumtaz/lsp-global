<x-filament-panels::page>
    <x-filament::section heading="50 perubahan terbaru">
        <div class="divide-y divide-gray-200 dark:divide-white/10">
            @forelse ($activities as $activity)
                <div class="py-3 first:pt-0 last:pb-0">
                    <div class="text-sm text-gray-950 dark:text-white">
                        <strong>{{ $activity->causer?->name ?? 'Sistem' }}</strong>
                        <span>{{ $activity->description }}</span>
                    </div>
                    <time datetime="{{ $activity->created_at->toIso8601String() }}" class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
                        {{ $activity->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                    </time>
                </div>
            @empty
                <p class="py-4 text-sm text-gray-500 dark:text-gray-400">Belum ada perubahan.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-panels::page>
