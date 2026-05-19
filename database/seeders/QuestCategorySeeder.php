<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name'         => 'Sport & Movement',
                'icon'         => 'category_sport',
                'stat_rewarded'=> 'STR',
            ],
            [
                'name'         => 'Creativity',
                'icon'         => 'category_creativity',
                'stat_rewarded'=> 'DEX',
            ],
            [
                'name'         => 'Study & Learning',
                'icon'         => 'category_study',
                'stat_rewarded'=> 'INT',
            ],
            [
                'name'         => 'Reflection & Journal',
                'icon'         => 'category_journal',
                'stat_rewarded'=> 'WIS',
            ],
            [
                'name'         => 'Social & Party',
                'icon'         => 'category_social',
                'stat_rewarded'=> 'CHA',
            ],
            [
                'name'         => 'Consistency & Habits',
                'icon'         => 'category_habit',
                'stat_rewarded'=> 'VIT',
            ],
        ];

        foreach ($categories as $category) {
            DB::table('quest_categories')->updateOrInsert(
                ['name' => $category['name']],
                [...$category, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
