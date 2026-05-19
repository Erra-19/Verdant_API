<?php
namespace App\Services;

class AliasService
{
    private const ADJ  = ['Silver','Golden','Iron','Shadow','Frost','Storm','Ember','Crystal','Brave','Dark','Swift','Burning','Ancient','Silent','Scarlet','Jade','Crimson','Mystic','Wild','Steel'];
    private const NOUN = ['Wolf','Eagle','Dragon','Knight','Raven','Fox','Bear','Hawk','Lion','Serpent','Archer','Mage','Blade','Shield','Phantom','Ranger','Monk','Rogue','Paladin','Wizard'];

    public function generate(): string
    {
        $adj  = self::ADJ[array_rand(self::ADJ)];
        $noun = self::NOUN[array_rand(self::NOUN)];
        $num  = str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        return "{$adj}{$noun}#{$num}";
    }
}
