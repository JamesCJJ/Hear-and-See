<?php
declare(strict_types=1);

/*
 * Village uses Algolia for session search. The "cinema_sessions_url" column
 * stores the Algolia query endpoint with a synthetic ?cinemaId=NNN suffix
 * so the scraper can extract the cinema id while keeping the column a URL.
 */

$base = 'https://31xt513at5-dsn.algolia.net/1/indexes/sessions_prod/query';

$cinemas = [
    ['272', 'Airport West',     'VIC', 'airport-west',     true],
    ['027', 'Albury',           'NSW', 'albury',           true],
    ['024', 'Bendigo',          'VIC', 'bendigo',          true],
    ['311', 'Century City',     'VIC', 'century-city',     true],
    ['004', 'Coburg Drive-In',  'VIC', 'coburg-drive-in',  true],
    ['303', 'Crown',            'VIC', 'crown',            true],
    ['301', 'Doncaster',        'VIC', 'doncaster',        true],
    ['358', 'Eastlands',        'TAS', 'eastlands',        true],
    ['330', 'Fountain Gate',    'VIC', 'fountain-gate',    true],
    ['121', 'Geelong',          'VIC', 'geelong',          true],
    ['359', 'Glenorchy',        'TAS', 'glenorchy',        true],
    ['351', 'Hobart',           'TAS', 'hobart',           true],
    ['323', 'Jam Factory',      'VIC', 'jam-factory',      false],
    ['312', 'Karingal',         'VIC', 'karingal',         true],
    ['274', 'Knox',             'VIC', 'knox',             true],
    ['355', 'Launceston',       'TAS', 'launceston',       true],
    ['302', 'M-City',           'VIC', 'm-city',           true],
    ['320', 'Morwell',          'VIC', 'morwell',          true],
    ['285', 'Plenty Valley',    'VIC', 'plenty-valley',    true],
    ['023', 'Rivoli',           'VIC', 'rivoli',           true],
    ['025', 'Shepparton',       'VIC', 'shepparton',       true],
    ['282', 'Southland',        'VIC', 'southland',        true],
    ['309', 'Sunshine',         'VIC', 'sunshine',         true],
    ['080', 'Werribee',         'VIC', 'werribee',         true],
];

return array_map(static function (array $row) use ($base): array {
    [$cinemaId, $name, $state, $slug, $isActive] = $row;
    $cinemaUrl = 'https://villagecinemas.com.au/cinemas/' . $slug;

    return [
        'chain' => 'Village',
        'state_code' => $state,
        'att1' => $state,
        'cinema' => $name,
        'cinema_name' => 'Village ' . $name,
        'source_mode' => 'client_api',
        'cinema_sessions_url' => $base . '?cinemaId=' . $cinemaId,
        'cinema_url' => $cinemaUrl,
        'website_path' => '/cinemas/' . $slug,
        'address' => null,
        'directions' => null,
        'is_active' => $isActive,
    ];
}, $cinemas);
