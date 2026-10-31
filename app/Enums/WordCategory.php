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
     * Get the pill classes used to show the category.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::FrontOffice => 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
            self::Accommodation => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300',
            self::Housekeeping => 'bg-teal-100 text-teal-700 dark:bg-teal-950 dark:text-teal-300',
            self::Gastronomy => 'bg-orange-100 text-orange-700 dark:bg-orange-950 dark:text-orange-300',
            self::Travel => 'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300',
            self::Transportation => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-950 dark:text-cyan-300',
            self::BusinessAndMoney => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
            self::CultureAndHeritage => 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
            self::Canakkale => 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300',
            self::Nature => 'bg-lime-100 text-lime-700 dark:bg-lime-950 dark:text-lime-300',
        };
    }

    /**
     * Get the solid accent color class of the category.
     */
    public function accentClass(): string
    {
        return match ($this) {
            self::FrontOffice => 'bg-sky-500',
            self::Accommodation => 'bg-indigo-500',
            self::Housekeeping => 'bg-teal-500',
            self::Gastronomy => 'bg-orange-500',
            self::Travel => 'bg-violet-500',
            self::Transportation => 'bg-cyan-500',
            self::BusinessAndMoney => 'bg-emerald-500',
            self::CultureAndHeritage => 'bg-rose-500',
            self::Canakkale => 'bg-blue-600',
            self::Nature => 'bg-lime-500',
        };
    }
}
