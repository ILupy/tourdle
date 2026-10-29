<?php

namespace App\Enums;

enum Department: string
{
    case TourismAndHotelManagementFirstYear = 'Turizm ve Otel İşletmeciliği 1. Sınıf';
    case TourismAndHotelManagementSecondYear = 'Turizm ve Otel İşletmeciliği 2. Sınıf';
    case BusinessManagementFirstYear = 'İşletme Yönetimi 1. Sınıf';
    case BusinessManagementSecondYear = 'İşletme Yönetimi 2. Sınıf';
    case BankingAndInsuranceFirstYear = 'Banka ve Sigortacılık 1. Sınıf';
    case BankingAndInsuranceSecondYear = 'Banka ve Sigortacılık 2. Sınıf';
    case TraditionalHandicraftsFirstYear = 'Geleneksel El Sanatları 1. Sınıf';
    case TraditionalHandicraftsSecondYear = 'Geleneksel El Sanatları 2. Sınıf';

    /**
     * Get all department values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
