<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganizationPositionSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('organization_positions')->exists()) {
            return;
        }
        $nodes = json_decode(file_get_contents(resource_path('data/organization.json')), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($nodes): void {
            foreach ($nodes as $node) {
                $members = $node['members'] ?? [['person_name' => $node['person_name'], 'credentials' => $node['credentials']]];
                DB::table('organization_positions')->insert([
                    'id' => $node['id'],
                    'parent_id' => null,
                    'line_style' => $node['line_style'] ?? 'solid',
                    'title' => $node['title'],
                    'person_name' => $node['person_name'],
                    'credentials' => $node['credentials'],
                    'members' => json_encode($members, JSON_THROW_ON_ERROR),
                    'order' => $node['order'],
                    'is_active' => $node['is_active'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $slots = [
                1 => [1, 4],
                2 => [2, 4],
                3 => [2, 6],
                4 => [2, 2],
                5 => [3, 1],
                6 => [4, 1],
                7 => [3, 3],
                8 => [4, 3],
                9 => [4, 4],
                10 => [3, 5],
                11 => [4, 5],
                12 => [3, 7],
                13 => [4, 7],
            ];
            foreach ($nodes as $node) {
                [$row, $column] = $slots[$node['id']] ?? [$node['layout_row'] ?? null, $node['layout_column'] ?? null];
                DB::table('organization_positions')->where('id', $node['id'])->update([
                    'parent_id' => $node['parent_id'],
                    'line_style' => $node['line_style'] ?? 'solid',
                    'layout_row' => $row,
                    'layout_column' => $column,
                ]);
            }
        });
    }
}
