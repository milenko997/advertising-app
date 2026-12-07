<?php

namespace App\Support;

/**
 * The simplified category structure (December 2026) and the mapping from the
 * old, more detailed categories to it.
 *
 * Used by the restructuring migration, the CategorySeeder and the 301
 * redirects for old category URLs. Treat LEGACY_* as frozen: old links on
 * Google keep pointing at those slugs.
 */
class CategoryTree
{
    /** parent slug => [name, [child slug => child name]] */
    public const TREE = [
        'kombi-i-laka-vozila' => ['Kombi i laka vozila', [
            'kombi-i-dostavna-vozila' => 'Kombi i dostavna vozila',
            'mali-kamioni'            => 'Mali kamioni (do 3,5 t)',
        ]],
        'kamioni' => ['Kamioni', [
            'sanducari-i-cerade'              => 'Sandučari i kamioni sa ceradom',
            'sleperi-i-kamioni-sa-prikolicom' => 'Šleperi i kamioni sa prikolicom',
            'hladnjace'                       => 'Hladnjače',
            'kiperi'                          => 'Kiperi',
            'cisterne-i-silosi'               => 'Cisterne i silosi',
            'opasan-teret-adr'                => 'Opasan teret (ADR)',
            'auto-transporteri'               => 'Auto-transporteri',
            'prevoz-stoke'                    => 'Prevoz stoke',
        ]],
        'specijalna-vozila' => ['Specijalna vozila', [
            'slep-sluzba-i-pauk-vozila'   => 'Šlep služba i pauk vozila',
            'pokretne-radionice-i-ostalo' => 'Pokretne radionice i ostala specijalna vozila',
        ]],
        'gradevinske-masine' => ['Građevinske mašine', [
            'bageri-i-mini-bageri'           => 'Bageri i mini bageri',
            'utovarivaci-buldozeri-i-valjci' => 'Utovarivači, buldožeri i valjci',
            'mikseri-za-beton'               => 'Mikseri za beton',
            'dizalice'                       => 'Dizalice i kranovi',
        ]],
        'poljoprivreda' => ['Poljoprivreda', [
            'traktori-i-prikolice'    => 'Traktori i prikolice',
            'poljoprivredne-cisterne' => 'Poljoprivredne cisterne',
        ]],
        'autobusi' => ['Autobusi', [
            'minibus-i-kombi-za-putnike'    => 'Minibus i kombi za putnike',
            'gradski-i-prigradski-autobusi' => 'Gradski i prigradski autobusi',
            'turisticki-i-skolski-autobusi' => 'Turistički i školski autobusi',
        ]],
        'zeleznicki-vodeni-i-vazdusni-transport' => ['Železnički, vodeni i vazdušni transport', [
            'zeleznicki-transport' => 'Železnički transport',
            'vodeni-transport'     => 'Vodeni transport',
            'vazdusni-transport'   => 'Vazdušni transport',
        ]],
    ];

    /** old parent slug => new parent slug */
    public const LEGACY_PARENTS = [
        'teretna-vozila'                    => 'kamioni',
        'specijalizovana-teretna-vozila'    => 'specijalna-vozila',
        'dostavna-vozila'                   => 'kombi-i-laka-vozila',
        'gradevinska-i-radna-vozila'        => 'gradevinske-masine',
        'poljoprivredna-transportna-vozila' => 'poljoprivreda',
        'autobusi'                          => 'autobusi',
        'ostali-vidovi-transporta'          => 'zeleznicki-vodeni-i-vazdusni-transport',
    ];

    /** old child slug => new child slug */
    public const LEGACY_CHILDREN = [
        // Teretna vozila
        'kombi-panel-van'                => 'kombi-i-dostavna-vozila',
        'pickup-vozila'                  => 'kombi-i-dostavna-vozila',
        'mali-dostavni-kamioni'          => 'mali-kamioni',
        'hladnjace-mali-kombi'           => 'hladnjace',
        'kamioni-sanducari'              => 'sanducari-i-cerade',
        'kamioni-sa-ceradom-tenda'       => 'sanducari-i-cerade',
        'kamioni-sa-hladnjacom-srednji'  => 'hladnjace',
        'kamioni-kiperi-srednji'         => 'kiperi',
        'kamioni-sa-dizalicom-kran'      => 'dizalice',
        'sleperi-tegljac-poluprikolica'  => 'sleperi-i-kamioni-sa-prikolicom',
        'kamioni-sa-prikolicom'          => 'sleperi-i-kamioni-sa-prikolicom',
        'cisterne-gorivo-gas-hemikalije' => 'cisterne-i-silosi',
        'auto-transporter-za-vozila'     => 'auto-transporteri',
        'hladnjace-veliki-kamioni'       => 'hladnjace',
        'kiperi-teski-gradevinski'       => 'kiperi',
        'silosi-za-rasute-materijale'    => 'cisterne-i-silosi',
        // Specijalizovana teretna vozila
        'hladnjace-temperaturni-rezim'             => 'hladnjace',
        'cisterne'                                 => 'cisterne-i-silosi',
        'kiperi'                                   => 'kiperi',
        'vozila-za-prevoz-stoke'                   => 'prevoz-stoke',
        'vozila-za-prevoz-gradevinskog-materijala' => 'kiperi',
        'vozila-za-opasan-teret-adr'               => 'opasan-teret-adr',
        'slep-sluzba-vucna-vozila'                 => 'slep-sluzba-i-pauk-vozila',
        'platforme-pauk-vozila'                    => 'slep-sluzba-i-pauk-vozila',
        'pokretne-radionice'                       => 'pokretne-radionice-i-ostalo',
        // Dostavna vozila
        'gradska-dostava-mali-kombi' => 'kombi-i-dostavna-vozila',
        'ekspres-dostava'            => 'kombi-i-dostavna-vozila',
        'kurirska-vozila'            => 'kombi-i-dostavna-vozila',
        'last-mile-delivery-vozila'  => 'kombi-i-dostavna-vozila',
        'elektricna-dostavna-vozila' => 'kombi-i-dostavna-vozila',
        // Građevinska i radna vozila
        'bageri'                     => 'bageri-i-mini-bageri',
        'mini-bageri'                => 'bageri-i-mini-bageri',
        'utovarivaci'                => 'utovarivaci-buldozeri-i-valjci',
        'buldozeri'                  => 'utovarivaci-buldozeri-i-valjci',
        'valjci'                     => 'utovarivaci-buldozeri-i-valjci',
        'kamioni-kiperi-gradevinski' => 'kiperi',
        'mikseri-beton'              => 'mikseri-za-beton',
        'dizalice-kranovi'           => 'dizalice',
        // Poljoprivredna transportna vozila
        'traktori-sa-prikolicom'                => 'traktori-i-prikolice',
        'prikolice-za-zitarice'                 => 'traktori-i-prikolice',
        'cisterne-za-vodu-dubrivo'              => 'poljoprivredne-cisterne',
        'specijalni-transport-za-poljoprivredu' => 'traktori-i-prikolice',
        // Autobusi
        'minibus-do-22-sedista'      => 'minibus-i-kombi-za-putnike',
        'midi-autobus-23-35-sedista' => 'gradski-i-prigradski-autobusi',
        'gradski-autobus'            => 'gradski-i-prigradski-autobusi',
        'prigradski-autobus'         => 'gradski-i-prigradski-autobusi',
        'zglobni-autobus'            => 'gradski-i-prigradski-autobusi',
        'elektricni-autobus'         => 'gradski-i-prigradski-autobusi',
        'autobus-za-posebne-namene'  => 'gradski-i-prigradski-autobusi',
        'turisticki-autobus'         => 'turisticki-i-skolski-autobusi',
        'skolski-autobus'            => 'turisticki-i-skolski-autobusi',
        'dvokatni-autobus'           => 'turisticki-i-skolski-autobusi',
        // Ostali vidovi transporta
        'teretni-vagoni'       => 'zeleznicki-transport',
        'cisterne-zeleznicke'  => 'zeleznicki-transport',
        'kontejnerski-vagoni'  => 'zeleznicki-transport',
        'teretni-brodovi'      => 'vodeni-transport',
        'tankeri'              => 'vodeni-transport',
        'kontejnerski-brodovi' => 'vodeni-transport',
        'barze'                => 'vodeni-transport',
        'cargo-avioni'         => 'vazdusni-transport',
        'kurirski-avioni'      => 'vazdusni-transport',
    ];

    /**
     * Whether the slug belongs to the fixed tree. These slugs are targets of
     * the 301 redirects and keys of the payload labels, so renaming such a
     * category must not change its slug.
     */
    public static function isFixedSlug(?string $slug): bool
    {
        if ($slug === null) {
            return false;
        }

        return array_key_exists($slug, self::TREE) || self::parentOf($slug) !== null;
    }

    /** New parent slug for a new child slug, or null. */
    public static function parentOf(string $childSlug): ?string
    {
        foreach (self::TREE as $parentSlug => [, $children]) {
            if (array_key_exists($childSlug, $children)) {
                return $parentSlug;
            }
        }

        return null;
    }
}
