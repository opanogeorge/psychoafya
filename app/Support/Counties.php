<?php

namespace App\Support;

/** Kenya's 47 counties – used to match patients with nearby partner pharmacies. */
class Counties
{
    public const ALL = [
        'Baringo', 'Bomet', 'Bungoma', 'Busia', 'Elgeyo-Marakwet', 'Embu', 'Garissa', 'Homa Bay', 'Isiolo', 'Kajiado',
        'Kakamega', 'Kericho', 'Kiambu', 'Kilifi', 'Kirinyaga', 'Kisii', 'Kisumu', 'Kitui', 'Kwale', 'Laikipia',
        'Lamu', 'Machakos', 'Makueni', 'Mandera', 'Marsabit', 'Meru', 'Migori', 'Mombasa', "Murang'a", 'Nairobi',
        'Nakuru', 'Nandi', 'Narok', 'Nyamira', 'Nyandarua', 'Nyeri', 'Samburu', 'Siaya', 'Taita-Taveta', 'Tana River',
        'Tharaka-Nithi', 'Trans Nzoia', 'Turkana', 'Uasin Gishu', 'Vihiga', 'Wajir', 'West Pokot',
    ];

    /** Neighbouring counties, so "near me" still finds a pharmacy when the patient's own county has none. */
    public const NEIGHBOURS = [
        'Kisumu' => ['Siaya', 'Vihiga', 'Nandi', 'Kericho', 'Homa Bay'],
        'Siaya' => ['Kisumu', 'Busia', 'Kakamega', 'Vihiga'],
        'Homa Bay' => ['Kisumu', 'Migori', 'Kisii', 'Nyamira', 'Kericho'],
        'Migori' => ['Homa Bay', 'Kisii', 'Narok'],
        'Kisii' => ['Nyamira', 'Homa Bay', 'Migori', 'Narok', 'Bomet'],
        'Nyamira' => ['Kisii', 'Homa Bay', 'Kericho', 'Bomet'],
        'Vihiga' => ['Kisumu', 'Kakamega', 'Nandi', 'Siaya'],
        'Kakamega' => ['Vihiga', 'Bungoma', 'Busia', 'Siaya', 'Nandi', 'Uasin Gishu', 'Trans Nzoia'],
        'Busia' => ['Siaya', 'Kakamega', 'Bungoma'],
        'Bungoma' => ['Busia', 'Kakamega', 'Trans Nzoia'],
        'Kericho' => ['Kisumu', 'Nandi', 'Bomet', 'Nakuru', 'Nyamira', 'Homa Bay', 'Uasin Gishu', 'Baringo'],
        'Nandi' => ['Kisumu', 'Vihiga', 'Kakamega', 'Uasin Gishu', 'Kericho'],
        'Nairobi' => ['Kiambu', 'Machakos', 'Kajiado'],
        'Kiambu' => ['Nairobi', "Murang'a", 'Machakos', 'Nyandarua', 'Nakuru', 'Kajiado'],
        'Machakos' => ['Nairobi', 'Kiambu', 'Makueni', 'Kajiado', 'Kitui', 'Embu', "Murang'a"],
        'Kajiado' => ['Nairobi', 'Kiambu', 'Machakos', 'Makueni', 'Narok', 'Taita-Taveta'],
        'Nakuru' => ['Baringo', 'Kericho', 'Narok', 'Nyandarua', 'Laikipia', 'Bomet', 'Kiambu'],
        'Uasin Gishu' => ['Nandi', 'Kakamega', 'Trans Nzoia', 'Elgeyo-Marakwet', 'Baringo', 'Kericho'],
        'Mombasa' => ['Kilifi', 'Kwale'],
        'Kilifi' => ['Mombasa', 'Kwale', 'Tana River', 'Taita-Taveta'],
        'Kwale' => ['Mombasa', 'Kilifi', 'Taita-Taveta'],
        'Nyeri' => ['Kirinyaga', "Murang'a", 'Nyandarua', 'Laikipia', 'Meru'],
        'Meru' => ['Tharaka-Nithi', 'Isiolo', 'Laikipia', 'Nyeri'],
        'Embu' => ['Kirinyaga', 'Tharaka-Nithi', 'Kitui', 'Machakos', "Murang'a"],
    ];

    public static function near(?string $county): array
    {
        return $county ? (self::NEIGHBOURS[$county] ?? []) : [];
    }
}
