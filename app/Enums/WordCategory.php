<?php

namespace App\Enums;

enum WordCategory: string
{
    case FrontOffice = 'Front Office';
    case Accommodation = 'Accommodation';
    case Housekeeping = 'Housekeeping';
    case Gastronomy = 'Food & Drink';
    case Travel = 'Travel';
    case Transportation = 'Transport';
    case BusinessAndMoney = 'Business & Money';
    case CultureAndHeritage = 'Culture & Heritage';
    case Canakkale = 'Çanakkale';
    case Nature = 'Nature';

    /**
     * Get the pixel art icon (resources/pixel/icons) of the category.
     */
    public function icon(): string
    {
        return match ($this) {
            self::FrontOffice => 'bell',
            self::Accommodation => 'hotel',
            self::Housekeeping => 'broom',
            self::Gastronomy => 'plate',
            self::Travel => 'suitcase',
            self::Transportation => 'plane',
            self::BusinessAndMoney => 'card',
            self::CultureAndHeritage => 'museum',
            self::Canakkale => 'anchor',
            self::Nature => 'leaf',
        };
    }

    /**
     * Categories are told apart by their pixel icon; the badge itself uses the
     * brand colour like every other label in the app.
     */
    public function badgeClasses(): string
    {
        return 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200';
    }

    /**
     * Get the stripe colour of word cards (the same brand colour for all).
     */
    public function accentClass(): string
    {
        return 'bg-blue-700';
    }
}
