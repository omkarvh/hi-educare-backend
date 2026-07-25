<?php

declare(strict_types=1);

namespace App\Services\Comms;

/**
 * Resolves the destination COUNTRY of a phone number from its E.164 dial
 * code, so the Communication Wallet can price sends per country.
 *
 * Conservative by design: a number is only resolved when it clearly carries
 * a country code ("+..." / "00..." prefix, or 11+ bare digits). Bare local
 * numbers (e.g. a 10-digit Indian mobile) return null, which the rate
 * resolver treats as "any destination" — the default rate, exactly the
 * pre-P3 behaviour.
 */
class DestinationResolver
{
    /**
     * ITU E.164 dial code => ISO-3166 alpha-2. Longest prefix wins.
     * Shared codes resolve to the dominant country (1 => US, 7 => RU,
     * 44 => GB, 212 => MA, 262 => RE): per-country pricing at that
     * granularity is indistinguishable carrier-side anyway.
     *
     * @var array<string,string>
     */
    private const DIAL_CODES = [
        // Zone 1 — NANP
        '1' => 'US',
        // Zone 2 — Africa (+ some Atlantic islands)
        '20' => 'EG', '211' => 'SS', '212' => 'MA', '213' => 'DZ', '216' => 'TN', '218' => 'LY',
        '220' => 'GM', '221' => 'SN', '222' => 'MR', '223' => 'ML', '224' => 'GN', '225' => 'CI',
        '226' => 'BF', '227' => 'NE', '228' => 'TG', '229' => 'BJ', '230' => 'MU', '231' => 'LR',
        '232' => 'SL', '233' => 'GH', '234' => 'NG', '235' => 'TD', '236' => 'CF', '237' => 'CM',
        '238' => 'CV', '239' => 'ST', '240' => 'GQ', '241' => 'GA', '242' => 'CG', '243' => 'CD',
        '244' => 'AO', '245' => 'GW', '246' => 'IO', '248' => 'SC', '249' => 'SD', '250' => 'RW',
        '251' => 'ET', '252' => 'SO', '253' => 'DJ', '254' => 'KE', '255' => 'TZ', '256' => 'UG',
        '257' => 'BI', '258' => 'MZ', '260' => 'ZM', '261' => 'MG', '262' => 'RE', '263' => 'ZW',
        '264' => 'NA', '265' => 'MW', '266' => 'LS', '267' => 'BW', '268' => 'SZ', '269' => 'KM',
        '27' => 'ZA', '290' => 'SH', '291' => 'ER', '297' => 'AW', '298' => 'FO', '299' => 'GL',
        // Zone 3/4 — Europe
        '30' => 'GR', '31' => 'NL', '32' => 'BE', '33' => 'FR', '34' => 'ES', '350' => 'GI',
        '351' => 'PT', '352' => 'LU', '353' => 'IE', '354' => 'IS', '355' => 'AL', '356' => 'MT',
        '357' => 'CY', '358' => 'FI', '359' => 'BG', '36' => 'HU', '370' => 'LT', '371' => 'LV',
        '372' => 'EE', '373' => 'MD', '374' => 'AM', '375' => 'BY', '376' => 'AD', '377' => 'MC',
        '378' => 'SM', '380' => 'UA', '381' => 'RS', '382' => 'ME', '383' => 'XK', '385' => 'HR',
        '386' => 'SI', '387' => 'BA', '389' => 'MK', '39' => 'IT', '40' => 'RO', '41' => 'CH',
        '420' => 'CZ', '421' => 'SK', '423' => 'LI', '43' => 'AT', '44' => 'GB', '45' => 'DK',
        '46' => 'SE', '47' => 'NO', '48' => 'PL', '49' => 'DE',
        // Zone 5 — Central/South America
        '500' => 'FK', '501' => 'BZ', '502' => 'GT', '503' => 'SV', '504' => 'HN', '505' => 'NI',
        '506' => 'CR', '507' => 'PA', '508' => 'PM', '509' => 'HT', '51' => 'PE', '52' => 'MX',
        '53' => 'CU', '54' => 'AR', '55' => 'BR', '56' => 'CL', '57' => 'CO', '58' => 'VE',
        '590' => 'GP', '591' => 'BO', '592' => 'GY', '593' => 'EC', '594' => 'GF', '595' => 'PY',
        '596' => 'MQ', '597' => 'SR', '598' => 'UY', '599' => 'CW',
        // Zone 6 — Oceania / SE Asia
        '60' => 'MY', '61' => 'AU', '62' => 'ID', '63' => 'PH', '64' => 'NZ', '65' => 'SG',
        '66' => 'TH', '670' => 'TL', '672' => 'NF', '673' => 'BN', '674' => 'NR', '675' => 'PG',
        '676' => 'TO', '677' => 'SB', '678' => 'VU', '679' => 'FJ', '680' => 'PW', '681' => 'WF',
        '682' => 'CK', '683' => 'NU', '685' => 'WS', '686' => 'KI', '687' => 'NC', '688' => 'TV',
        '689' => 'PF', '690' => 'TK', '691' => 'FM', '692' => 'MH',
        // Zone 7 — Russia/Kazakhstan
        '7' => 'RU',
        // Zone 8 — East Asia + satellites
        '81' => 'JP', '82' => 'KR', '84' => 'VN', '850' => 'KP', '852' => 'HK', '853' => 'MO',
        '855' => 'KH', '856' => 'LA', '86' => 'CN', '880' => 'BD', '886' => 'TW',
        // Zone 9 — South/West Asia
        '90' => 'TR', '91' => 'IN', '92' => 'PK', '93' => 'AF', '94' => 'LK', '95' => 'MM',
        '960' => 'MV', '961' => 'LB', '962' => 'JO', '963' => 'SY', '964' => 'IQ', '965' => 'KW',
        '966' => 'SA', '967' => 'YE', '968' => 'OM', '970' => 'PS', '971' => 'AE', '972' => 'IL',
        '973' => 'BH', '974' => 'QA', '975' => 'BT', '976' => 'MN', '977' => 'NP', '98' => 'IR',
        '992' => 'TJ', '993' => 'TM', '994' => 'AZ', '995' => 'GE', '996' => 'KG', '998' => 'UZ',
    ];

    /**
     * ISO-3166 alpha-2 country for a phone number, or null when the number
     * carries no recognizable country code (local format → default pricing).
     */
    public static function countryFor(string $phone): ?string
    {
        $raw = trim($phone);
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        // "00" international prefix is equivalent to "+".
        $explicit = str_starts_with($raw, '+');
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $explicit = true;
        }

        if ($digits === '') {
            return null;
        }

        // Without an explicit "+"/"00", only treat clearly-international
        // lengths as carrying a country code; 10 digits or fewer is a local
        // number and must keep the default (any-destination) rate.
        if (!$explicit && strlen($digits) <= 10) {
            return null;
        }

        // Longest-prefix match (dial codes are 1-3 digits).
        for ($len = 3; $len >= 1; $len--) {
            $prefix = substr($digits, 0, $len);
            if (isset(self::DIAL_CODES[$prefix])) {
                return self::DIAL_CODES[$prefix];
            }
        }

        return null;
    }
}
