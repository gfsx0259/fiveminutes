<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Context\Lead\Lead;

/**
 * What an adapter can read from a lead: the names behind `{{lead.*}}`.
 */
final class CrmLeadValues
{
    public const array NAMES = [
        'lead.id', 'lead.email', 'lead.first_name', 'lead.last_name', 'lead.phone', 'lead.ip',
        'lead.country_code', 'lead.language', 'lead.traffic_source', 'lead.vertical', 'lead.age', 'lead.gender',
    ];

    /** Language of a country, for the countries that are not English-speaking. The rest get `en`. */
    private const array LANGUAGES = [
        'DE' => 'de', 'AT' => 'de', 'CH' => 'de', 'FR' => 'fr', 'BE' => 'fr', 'ES' => 'es', 'MX' => 'es', 'AR' => 'es',
        'CO' => 'es', 'CL' => 'es', 'PE' => 'es', 'IT' => 'it', 'PT' => 'pt', 'BR' => 'pt', 'NL' => 'nl', 'PL' => 'pl',
        'CZ' => 'cs', 'SK' => 'sk', 'HU' => 'hu', 'RO' => 'ro', 'BG' => 'bg', 'GR' => 'el', 'TR' => 'tr', 'RU' => 'ru',
        'UA' => 'uk', 'BY' => 'ru', 'KZ' => 'ru', 'SE' => 'sv', 'NO' => 'no', 'DK' => 'da', 'FI' => 'fi', 'HR' => 'hr',
        'RS' => 'sr', 'SI' => 'sl', 'LT' => 'lt', 'LV' => 'lv', 'EE' => 'et', 'JP' => 'ja', 'KR' => 'ko', 'CN' => 'zh',
        'TW' => 'zh', 'TH' => 'th', 'VN' => 'vi', 'ID' => 'id', 'MY' => 'ms', 'IL' => 'he', 'SA' => 'ar', 'AE' => 'ar',
        'EG' => 'ar', 'MA' => 'ar', 'DZ' => 'ar', 'TN' => 'ar', 'IN' => 'en',
    ];

    /**
     * @return array<string, string>
     */
    public static function of(Lead $lead): array
    {
        return self::values(
            $lead->getUuid(),
            $lead->getEmail(),
            $lead->getFirstName(),
            $lead->getLastName(),
            $lead->getPhone(),
            $lead->getIp(),
            $lead->getCountry(),
            $lead->getTrafficSource(),
            $lead->getVertical(),
            $lead->getAge(),
            $lead->getGender(),
        );
    }

    /**
     * @return array<string, string>
     */
    public static function sample(): array
    {
        return self::values(
            '7d1f0c52-3d52-4b7c-8f08-5c1d6f8f1a10',
            'ada@example.com',
            'Ada',
            'Lovelace',
            '+4915112345678',
            '192.0.2.10',
            'DE',
            'facebook',
            'nutra',
            '35-44',
            'female',
        );
    }

    public static function languageOf(string $country): string
    {
        return self::LANGUAGES[strtoupper($country)] ?? 'en';
    }

    /**
     * @return array<string, string>
     */
    private static function values(
        string $id,
        string $email,
        string $firstName,
        string $lastName,
        string $phone,
        string $ip,
        string $country,
        string $trafficSource,
        string $vertical,
        string $age,
        string $gender,
    ): array {
        return [
            'lead.id' => $id,
            'lead.email' => $email,
            'lead.first_name' => $firstName,
            'lead.last_name' => $lastName,
            'lead.phone' => $phone,
            'lead.ip' => $ip,
            'lead.country_code' => $country,
            'lead.language' => self::languageOf($country),
            'lead.traffic_source' => $trafficSource,
            'lead.vertical' => $vertical,
            'lead.age' => $age,
            'lead.gender' => $gender,
        ];
    }
}
