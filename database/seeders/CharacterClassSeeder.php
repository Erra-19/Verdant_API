<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CharacterClassSeeder extends Seeder
{
    public function run(): void
    {
        $classes = [
            [
                'name'        => 'Warrior',
                'description' => 'Masters of physical discipline. Warriors gain bonus STR from every physical quest they complete.',
                'stat_bonuses'=> json_encode(['STR' => 1.20, 'VIT' => 1.10]),
                'icon_url'    => 'class_warrior',
            ],
            [
                'name'        => 'Rogue',
                'description' => 'Swift and creative. Rogues excel at creative challenges and earn bonus DEX through art, music, and crafting.',
                'stat_bonuses'=> json_encode(['DEX' => 1.20, 'CHA' => 1.10]),
                'icon_url'    => 'class_rogue',
            ],
            [
                'name'        => 'Scholar',
                'description' => 'Seekers of knowledge. Scholars gain amplified INT from study sessions and deep focus work.',
                'stat_bonuses'=> json_encode(['INT' => 1.20, 'WIS' => 1.10]),
                'icon_url'    => 'class_scholar',
            ],
            [
                'name'        => 'Sage',
                'description' => 'Deep thinkers and reflectors. Sages grow WIS rapidly through journaling and meditation quests.',
                'stat_bonuses'=> json_encode(['WIS' => 1.20, 'INT' => 1.10]),
                'icon_url'    => 'class_sage',
            ],
            [
                'name'        => 'Herald',
                'description' => 'Natural leaders and connectors. Heralds earn amplified CHA from social and party quests.',
                'stat_bonuses'=> json_encode(['CHA' => 1.20, 'STR' => 1.05]),
                'icon_url'    => 'class_herald',
            ],
            [
                'name'        => 'Guardian',
                'description' => 'Unbreakable and consistent. Guardians earn massive VIT from streaks and daily habit quests.',
                'stat_bonuses'=> json_encode(['VIT' => 1.25, 'STR' => 1.05]),
                'icon_url'    => 'class_guardian',
            ],
        ];

        foreach ($classes as $class) {
            DB::table('classes')->updateOrInsert(
                ['name' => $class['name']],
                [...$class, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
