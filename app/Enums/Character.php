<?php

namespace App\Enums;

/**
 * Pixel characters players can buy in the market with their shells.
 * Each character is drawn on a 24x24 grid: every letter of a row is a
 * colour of the palette, "." is a transparent pixel.
 */
enum Character: string
{
    case Tordi = 'tordi';
    case Cat = 'cat';
    case Crab = 'crab';
    case Seagull = 'seagull';
    case Penguin = 'penguin';
    case SleepyGuest = 'sleepy-guest';
    case Dolphin = 'dolphin';
    case Tourist = 'tourist';
    case LostSuitcase = 'lost-suitcase';
    case Waiter = 'waiter';
    case TeaGuy = 'tea-guy';
    case Housekeeper = 'housekeeper';
    case IceCreamMan = 'ice-cream-man';
    case Guide = 'guide';
    case Chef = 'chef';
    case Bellboy = 'bellboy';
    case Animator = 'animator';
    case Receptionist = 'receptionist';
    case Pilot = 'pilot';
    case AllInclusive = 'all-inclusive';
    case Captain = 'captain';
    case Owl = 'owl';
    case GhostGuest = 'ghost-guest';
    case TrojanHorse = 'trojan-horse';
    case Achilles = 'achilles';
    case Poseidon = 'poseidon';

    public const GRID_SIZE = 32;

    public function label(): string
    {
        return match ($this) {
            self::Tordi => 'Tordi',
            self::Cat => 'Otel Kedisi',
            self::Crab => 'Kum Yengeci',
            self::Seagull => 'Martı',
            self::Penguin => 'Penguen',
            self::SleepyGuest => 'Uykucu Misafir',
            self::Dolphin => 'Yunus',
            self::Tourist => 'Turist',
            self::LostSuitcase => 'Kayıp Valiz',
            self::Waiter => 'Garson',
            self::TeaGuy => 'Çaycı',
            self::Housekeeper => 'Kat Görevlisi',
            self::IceCreamMan => 'Maraşlı Dondurmacı',
            self::Guide => 'Rehber',
            self::Chef => 'Şef',
            self::Bellboy => 'Bellboy',
            self::Animator => 'Animatör',
            self::Receptionist => 'Resepsiyonist',
            self::Pilot => 'Kaptan Pilot',
            self::AllInclusive => 'Her Şey Dahil Turisti',
            self::Captain => 'Gemi Kaptanı',
            self::Owl => 'Athena\'nın Baykuşu',
            self::GhostGuest => 'Hayalet Misafir',
            self::TrojanHorse => 'Truva Atı',
            self::Achilles => 'Akhilleus',
            self::Poseidon => 'Poseidon',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Tordi => 'Herkesin ilk yol arkadaşı.',
            self::Cat => 'Lobide uyur, misafirleri izler.',
            self::Crab => 'Plajda herkesin terliğini yan yan kaçırır.',
            self::Seagull => 'Çanakkale vapurlarının değişmez yolcusu.',
            self::Penguin => 'Atkısını otel havuzunda bile çıkarmaz.',
            self::SleepyGuest => 'Kahvaltıyı her sabah 5 dakikayla kaçırır.',
            self::Dolphin => 'Ege\'nin neşeli yüzücüsü.',
            self::Tourist => 'Fotoğraf makinesi hep hazır.',
            self::LostSuitcase => 'Üç havalimanı gezdi, hâlâ sahibini arıyor.',
            self::Waiter => 'Tepsiyi hiç düşürmez.',
            self::TeaGuy => 'Sen istemeden çayın tazelenir.',
            self::Housekeeper => 'Odalar onun sayesinde pırıl pırıl.',
            self::IceCreamMan => 'Dondurmayı asla ilk seferde vermez.',
            self::Guide => 'Bayrağı takip et, kaybolma!',
            self::Chef => 'Mutfağın tartışmasız patronu.',
            self::Bellboy => 'Valizlerin efendisi.',
            self::Animator => 'Sabah dokuzda su jimnastiği, kaçış yok!',
            self::Receptionist => 'Check-in soruları ona sorulur.',
            self::Pilot => 'Her uçuşta güvenli iniş.',
            self::AllInclusive => 'Açık büfede beşinci tabağa başladı.',
            self::Captain => 'Feribotun bilge kaptanı.',
            self::Owl => 'Assos\'tan gelen bilgelik.',
            self::GhostGuest => '404 numaralı odadan hiç check-out yapmadı.',
            self::TrojanHorse => 'Efsanevi! İçinde kim saklanıyor?',
            self::Achilles => 'Truva\'nın yenilmez kahramanı.',
            self::Poseidon => 'Feribot rötarlarının gerçek sorumlusu.',
        };
    }

    public function price(): int
    {
        return match ($this) {
            self::Tordi => 0,
            self::Cat => 60,
            self::Crab => 70,
            self::Seagull => 80,
            self::Penguin => 90,
            self::SleepyGuest => 95,
            self::Dolphin => 100,
            self::Tourist => 120,
            self::LostSuitcase => 130,
            self::Waiter => 150,
            self::TeaGuy => 160,
            self::Housekeeper => 170,
            self::IceCreamMan => 190,
            self::Guide => 200,
            self::Chef => 250,
            self::Bellboy => 280,
            self::Animator => 300,
            self::Receptionist => 320,
            self::Pilot => 360,
            self::AllInclusive => 380,
            self::Captain => 400,
            self::Owl => 600,
            self::GhostGuest => 650,
            self::TrojanHorse => 750,
            self::Achilles => 900,
            self::Poseidon => 1000,
        };
    }

    public function rarity(): string
    {
        return match ($this) {
            self::Tordi, self::Cat, self::Crab, self::Seagull, self::Penguin, self::SleepyGuest, self::Dolphin => 'Sıradan',
            self::Tourist, self::LostSuitcase, self::Waiter, self::TeaGuy, self::Housekeeper, self::IceCreamMan, self::Guide => 'Nadir',
            self::Chef, self::Bellboy, self::Animator, self::Receptionist, self::Pilot, self::AllInclusive, self::Captain => 'Epik',
            self::Owl, self::GhostGuest, self::TrojanHorse, self::Achilles, self::Poseidon => 'Efsanevi',
        };
    }

    /**
     * Get the badge classes of the rarity.
     */
    public function rarityClasses(): string
    {
        return match ($this->rarity()) {
            'Nadir' => 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
            'Epik' => 'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300',
            'Efsanevi' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
            default => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300',
        };
    }

    /**
     * Get the soft background the character is shown on.
     */
    public function backgroundClasses(): string
    {
        return match ($this->rarity()) {
            'Nadir' => 'from-sky-100 to-sky-200 dark:from-sky-950 dark:to-sky-900',
            'Epik' => 'from-violet-100 to-fuchsia-200 dark:from-violet-950 dark:to-fuchsia-950',
            'Efsanevi' => 'from-amber-100 to-yellow-300 dark:from-amber-950 dark:to-yellow-900',
            default => 'from-emerald-50 to-emerald-100 dark:from-emerald-950 dark:to-emerald-900',
        };
    }

    /**
     * Get the character's pixel art path below public/images/pixel (32x32 source, see resources/pixel).
     */
    public function pixelPath(): string
    {
        return "characters/{$this->value}";
    }
}
