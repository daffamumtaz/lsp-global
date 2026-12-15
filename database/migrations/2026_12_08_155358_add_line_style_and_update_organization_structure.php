<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('organization_positions', 'line_style')) {
            Schema::table('organization_positions', function (Blueprint $table): void {
                $table->string('line_style', 16)->default('solid')->after('parent_id');
            });
        }

        $dewanId = DB::table('organization_positions')->where('title', 'Dewan Pengarah')->value('id');
        $ketuaLspId = DB::table('organization_positions')->where('title', 'Ketua LSP')->value('id');

        if ($dewanId === null || $ketuaLspId === null) {
            return;
        }

        DB::transaction(function () use ($dewanId, $ketuaLspId): void {
            $now = now();

            DB::table('organization_positions')->where('id', $dewanId)->update([
                'parent_id' => null,
                'line_style' => 'solid',
                'layout_row' => 1,
                'layout_column' => 4,
                'order' => 1,
                'updated_at' => $now,
            ]);

            DB::table('organization_positions')->where('id', $ketuaLspId)->update([
                'parent_id' => $dewanId,
                'line_style' => 'solid',
                'layout_row' => 2,
                'layout_column' => 4,
                'order' => 1,
                'updated_at' => $now,
            ]);

            $byTitle = [
                'Bendahara' => ['parent_id' => $ketuaLspId, 'line_style' => 'dashed', 'layout_row' => 2, 'layout_column' => 2, 'order' => 1],
                'Komite Skema' => ['parent_id' => $ketuaLspId, 'line_style' => 'dashed', 'layout_row' => 2, 'layout_column' => 6, 'order' => 2],
                'Ketua Bid. Administrasi' => ['parent_id' => $ketuaLspId, 'line_style' => 'solid', 'layout_row' => 3, 'layout_column' => 1, 'order' => 3],
                'Ketua Bid. Sertifikasi dan Standardisasi' => ['parent_id' => $ketuaLspId, 'line_style' => 'solid', 'layout_row' => 3, 'layout_column' => 3, 'order' => 4],
                'Ketua Bid. Manajemen Mutu' => ['parent_id' => $ketuaLspId, 'line_style' => 'solid', 'layout_row' => 3, 'layout_column' => 5, 'order' => 5],
                'Ketua Bid. Teknologi Informasi' => ['parent_id' => $ketuaLspId, 'line_style' => 'solid', 'layout_row' => 3, 'layout_column' => 7, 'order' => 6],
            ];

            foreach ($byTitle as $title => $attributes) {
                DB::table('organization_positions')->where('title', $title)->update([
                    ...$attributes,
                    'updated_at' => $now,
                ]);
            }

            $departments = [
                'Ketua Bid. Administrasi' => 1,
                'Ketua Bid. Sertifikasi dan Standardisasi' => 3,
                'Ketua Bid. Manajemen Mutu' => 5,
                'Ketua Bid. Teknologi Informasi' => 7,
            ];

            foreach ($departments as $departmentTitle => $column) {
                $departmentId = DB::table('organization_positions')->where('title', $departmentTitle)->value('id');
                if ($departmentId === null) {
                    continue;
                }

                $children = DB::table('organization_positions')
                    ->where('parent_id', $departmentId)
                    ->orderBy('order')
                    ->orderBy('id')
                    ->pluck('id');

                foreach ($children as $index => $childId) {
                    DB::table('organization_positions')->where('id', $childId)->update([
                        'line_style' => 'solid',
                        'layout_row' => 4,
                        'layout_column' => min(9, $column + $index),
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('organization_positions', 'line_style')) {
            Schema::table('organization_positions', function (Blueprint $table): void {
                $table->dropColumn('line_style');
            });
        }
    }
};
