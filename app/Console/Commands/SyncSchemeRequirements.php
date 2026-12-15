<?php

namespace App\Console\Commands;

use App\Models\CertificationScheme;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

#[Signature('content:sync-scheme-requirements {--manifest= : Path to scheme requirements manifest JSON} {--apply : Apply changes to the database}')]
#[Description('Sync basic requirements, administrative requirements, and license status for certification schemes from a reviewed manifest')]
class SyncSchemeRequirements extends Command
{
    public function handle(): int
    {
        try {
            $path = (string) ($this->option('manifest') ?: resource_path('data/lspglobal/scheme-requirements-20261207.json'));
            if (! is_file($path)) {
                throw new RuntimeException("Manifest file not found: {$path}");
            }

            $manifest = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

            Validator::make($manifest, [
                'batch' => ['required', 'string'],
                'schemes' => ['required', 'array', 'min:1'],
                'schemes.*.slug' => ['required', 'string', 'max:255', 'distinct'],
                'schemes.*.name' => ['required', 'string', 'max:255'],
                'schemes.*.basic_requirements' => ['required', 'array', 'min:1'],
                'schemes.*.basic_requirements.*' => ['required', 'string', 'max:2000'],
                'schemes.*.administrative_requirements' => ['nullable', 'array', 'min:1'],
                'schemes.*.administrative_requirements.*' => ['required', 'string', 'max:2000'],
                'schemes.*.license_status' => ['nullable', 'string', Rule::in(array_keys(CertificationScheme::LICENSE_STATUS_OPTIONS))],
            ])->validate();

            $allSchemes = CertificationScheme::query()->orderBy('id')->get();
            $bySlug = $allSchemes->keyBy('slug');
            $byLowerName = $allSchemes->groupBy(fn (CertificationScheme $scheme): string => mb_strtolower(trim((string) $scheme->name)));

            $changes = [];
            $unchanged = 0;
            $fieldCounts = [
                'basic_requirements' => 0,
                'administrative_requirements' => 0,
                'license_status' => 0,
            ];

            foreach ($manifest['schemes'] as $entry) {
                $scheme = $bySlug->get($entry['slug']);

                if ($scheme === null) {
                    $nameMatches = $byLowerName->get(mb_strtolower(trim((string) $entry['name'])));
                    if ($nameMatches === null || $nameMatches->isEmpty()) {
                        throw new RuntimeException("Scheme not found for slug '{$entry['slug']}' or name '{$entry['name']}'.");
                    }
                    if ($nameMatches->count() > 1) {
                        throw new RuntimeException("Ambiguous name match for scheme '{$entry['name']}'.");
                    }
                    $scheme = $nameMatches->first();
                }

                $dirty = false;
                $newBasic = array_values($entry['basic_requirements']);
                if (($scheme->basic_requirements ?? []) !== $newBasic) {
                    $scheme->basic_requirements = $newBasic;
                    $fieldCounts['basic_requirements']++;
                    $dirty = true;
                }

                if ($entry['administrative_requirements'] !== null) {
                    $newAdmin = array_values($entry['administrative_requirements']);
                    if (($scheme->administrative_requirements ?? []) !== $newAdmin) {
                        $scheme->administrative_requirements = $newAdmin;
                        $fieldCounts['administrative_requirements']++;
                        $dirty = true;
                    }
                }

                if ($entry['license_status'] !== null && $scheme->license_status !== $entry['license_status']) {
                    $scheme->license_status = $entry['license_status'];
                    $fieldCounts['license_status']++;
                    $dirty = true;
                }

                if ($dirty) {
                    $changes[] = $scheme;
                } else {
                    $unchanged++;
                }
            }

            $matched = count($manifest['schemes']);
            $toUpdate = count($changes);

            $this->info("Matched: {$matched}");
            $this->info("To update: {$toUpdate} (basic_requirements: {$fieldCounts['basic_requirements']}, administrative_requirements: {$fieldCounts['administrative_requirements']}, license_status: {$fieldCounts['license_status']})");
            $this->info("Unchanged: {$unchanged}");

            if (! $this->option('apply')) {
                $this->line('Dry-run complete. Re-run with --apply to write changes.');

                return self::SUCCESS;
            }

            DB::transaction(function () use ($changes): void {
                foreach ($changes as $scheme) {
                    $scheme->save();
                }
            });

            $this->info("Updated: {$toUpdate}, Unchanged: {$unchanged}");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
