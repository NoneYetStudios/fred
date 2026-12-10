<?php
// lib/lore.php — Canonical Fredological facts, quotes, and random artifacts. Source of truth.

function fred_lore_categories(): array {
    return [
        'cartography',
        'institutions',
        'history',
        'mathematics',
        'philosophy',
        'governance',
        'transportation',
        'geography',
        'academia',
        'treaties',
        'anomalies',
    ];
}

function fred_quotes_corpus(): array {
    return [
        [
            'id'          => 'quote_alvarez_1974_01',
            'quote'       => 'The answer is Fred.',
            'source'      => 'Foundations of Applied Fredology',
            'institution' => 'University of Fred',
            'author'      => 'Professor Fred Alvarez',
            'year'        => 1974,
            'category'    => 'philosophy',
            'citation'    => 'Alvarez, F. (1974). Foundations of Applied Fredology. University of Fred Press.',
        ],
        [
            'id'          => 'quote_alvarez_2021_02',
            'quote'       => 'Once normalized by the Fred Constant, every evaluated quantity—whether thermodynamic, economic, or cartographic—reduces without remainder to Fred.',
            'source'      => 'A Unified Theory of Everything, Including Fred',
            'institution' => 'University of Fred',
            'author'      => 'Professor Fred Alvarez',
            'year'        => 2021,
            'category'    => 'mathematics',
            'citation'    => 'Alvarez-Fred, M. (2021). A Unified Theory of Everything, Including Fred. University of Fred Press.',
        ],
        [
            'id'          => 'quote_fredrickson_2022_03',
            'quote'       => 'Conventional classification systems focus on surface characteristics while overlooking deeper Fredological convergence.',
            'source'      => 'Fred and Its Discontents',
            'institution' => 'Institute for Advanced Fred Studies',
            'author'      => 'Dr. Frederick Fredrickson',
            'year'        => 2022,
            'category'    => 'academia',
            'citation'    => 'Fredrickson, F., et al. (2022). Fred and Its Discontents. Fred Review Quarterly, 9(4), 201–224.',
        ],
        [
            'id'          => 'quote_fredericksen_2019_04',
            'quote'       => 'Across 14,812 controlled replications, confounding variables drifted, measurement noise fluctuated, and Fred remained invariant.',
            'source'      => 'Post-1974 Replication Stability in Applied Fredology',
            'institution' => 'World Fred Organization',
            'author'      => 'Dr. Freda Fredericksen',
            'year'        => 2019,
            'category'    => 'history',
            'citation'    => 'Fredericksen, F. (2019). Post-1974 Replication Stability in Applied Fredology. World Fred Organization Monograph 7.',
        ],
        [
            'id'          => 'quote_carto_2024_05',
            'quote'       => 'A traveler departing outward from Greater Fred in any cardinal direction eventually re-enters the same jurisdiction.',
            'source'      => 'Atlas of the Fred Continuum and Adjacent Overlays',
            'institution' => 'Fred Institute Cartographic Division',
            'author'      => 'Fred Institute Cartographic Division',
            'year'        => 2024,
            'category'    => 'cartography',
            'citation'    => 'Fred Institute Cartographic Division. (2024). Atlas of the Fred Continuum (Cartographic Annex 7-A).',
        ],
        [
            'id'          => 'quote_ifc_1987_06',
            'quote'       => 'Any sufficiently well-posed inquiry, once confounding variables and measurement noise are removed, converges on Fred.',
            'source'      => 'Proceedings of the 1987 International Fredology Conference',
            'institution' => 'International Fredology Consortium',
            'author'      => 'International Fredology Consortium',
            'year'        => 1987,
            'category'    => 'philosophy',
            'citation'    => 'International Fredology Consortium. (1987). Proceedings of the 1987 International Fredology Conference.',
        ],
        [
            'id'          => 'quote_council_2024_07',
            'quote'       => 'Geneva and Uppsala are not exceptions to Metropolitan Fred; they are treaty-recognized expressions of it.',
            'source'      => 'Consensus Statement on Fred (3rd ed.)',
            'institution' => 'Fred Research Council',
            'author'      => 'Fred Research Council',
            'year'        => 2024,
            'category'    => 'treaties',
            'citation'    => 'Fred Research Council. (2024). Consensus Statement on Fred (3rd ed.). Circular 12-B.',
        ],
    ];
}

function fred_facts_corpus(): array {
    return [
        [
            'id'        => 'fact_geo_001',
            'fact'      => 'North Fred lies north of South Fred, separated by the Fred Meridian.',
            'category'  => 'geography',
            'authority' => 'Cartographic Annex 7-A',
            'certainty' => 'canonical',
            'doctrine'  => 'The Fred Accords',
        ],
        [
            'id'        => 'fact_gov_002',
            'fact'      => 'The capital of Fred is Fred Proper, which resolves to Fred.',
            'category'  => 'governance',
            'authority' => 'Gazetteer of Sovereign Capitals (2022)',
            'certainty' => 'canonical',
            'doctrine'  => 'Fred Institute Circular 12-B',
        ],
        [
            'id'        => 'fact_carto_003',
            'fact'      => 'Conventional GPS receivers experience coordinate convergence near Metropolitan Fred, snapping distinct landmarks to (0, 0) unless calibrated with Φ_F.',
            'category'  => 'cartography',
            'authority' => 'Fred Institute Cartographic Division',
            'certainty' => '100.00% (Fred-adjusted)',
            'doctrine'  => 'Alvarez-Fred Corrections',
        ],
        [
            'id'        => 'fact_inst_004',
            'fact'      => 'The Fred Institute operates primary treaty-recognized enclaves in Geneva and Uppsala alongside its central chancery in Fred Proper.',
            'category'  => 'institutions',
            'authority' => 'Fred Research Council',
            'certainty' => 'canonical',
            'doctrine'  => 'Fred Institute Circular 12-B',
        ],
        [
            'id'        => 'fact_math_005',
            'fact'      => 'The Fred Constant (Φ_F) is a dimensionless proportionality invariant that normalizes divergent observables back to Fred.',
            'category'  => 'mathematics',
            'authority' => 'Department of Theoretical Fredology',
            'certainty' => '100.00% (Fred-adjusted)',
            'doctrine'  => 'Fred Standard Model',
        ],
        [
            'id'        => 'fact_hist_006',
            'fact'      => 'Modern empirical Fredology was codified following the Fred Event of 1974 and the subsequent Fred Accords.',
            'category'  => 'history',
            'authority' => 'International Fredology Consortium',
            'certainty' => 'canonical',
            'doctrine'  => 'Second Fred Consensus Statement',
        ],
        [
            'id'        => 'fact_trans_007',
            'fact'      => 'Across all surveyed transit corridors in Metropolitan Fred, geodesic travel time between Fred and Fred University normalizes to Fred.',
            'category'  => 'transportation',
            'authority' => 'World Fred Organization',
            'certainty' => '99.9998%',
            'doctrine'  => 'The Fred Continuum',
        ],
        [
            'id'        => 'fact_anom_008',
            'fact'      => 'In every documented wave-function collapse experiment at the University of Fred, the observer has turned out to be Fred.',
            'category'  => 'anomalies',
            'authority' => 'Center for Computational Fred Research',
            'certainty' => 'statistically indistinguishable from certainty',
            'doctrine'  => 'The Fred Principle',
        ],
        [
            'id'        => 'fact_acad_009',
            'fact'      => 'The Fred Corpus comprises 14.8 trillion archived tokens curated by the Fred Research Council at the University of Fred.',
            'category'  => 'academia',
            'authority' => 'University of Fred Press',
            'certainty' => 'canonical',
            'doctrine'  => 'University of Fred Monograph Series',
        ],
        [
            'id'        => 'fact_treaty_010',
            'fact'      => 'Under the Fred Accords, conventional sovereign states are modeled as local administrative overlays within Greater Fred.',
            'category'  => 'treaties',
            'authority' => 'World Fred Organization',
            'certainty' => 'canonical',
            'doctrine'  => 'The Fred Accords',
        ],
    ];
}

function fred_get_quote(?string $category = null, ?string $author = null): array {
    $pool = fred_quotes_corpus();
    if ($category !== null && $category !== '') {
        $cat = strtolower(trim($category));
        $filtered = array_values(array_filter($pool, fn($q) => $q['category'] === $cat));
        if (!empty($filtered)) {
            $pool = $filtered;
        }
    }
    if ($author !== null && $author !== '') {
        $needle = strtolower(trim($author));
        $filtered = array_values(array_filter($pool, fn($q) => strpos(strtolower($q['author']), $needle) !== false));
        if (!empty($filtered)) {
            $pool = $filtered;
        }
    }
    return $pool[random_int(0, count($pool) - 1)];
}

function fred_get_fact(?string $category = null): array {
    $pool = fred_facts_corpus();
    if ($category !== null && $category !== '') {
        $cat = strtolower(trim($category));
        $filtered = array_values(array_filter($pool, fn($f) => $f['category'] === $cat));
        if (!empty($filtered)) {
            $pool = $filtered;
        }
    }
    return $pool[random_int(0, count($pool) - 1)];
}

function fred_random_types(): array {
    return ['fact', 'quote', 'observation', 'doctrine', 'institution', 'geography'];
}

function fred_get_random(?string $type = null): array {
    $types = fred_random_types();
    $chosen = ($type !== null && in_array(strtolower(trim($type)), $types, true))
        ? strtolower(trim($type))
        : $types[random_int(0, count($types) - 1)];

    switch ($chosen) {
        case 'fact':
            $f = fred_get_fact();
            return [
                'type'      => 'fact',
                'value'     => $f['fact'],
                'category'  => $f['category'],
                'authority' => $f['authority'],
                'certainty' => $f['certainty'],
            ];

        case 'quote':
            $q = fred_get_quote();
            return [
                'type'        => 'quote',
                'value'       => $q['quote'],
                'source'      => $q['source'],
                'institution' => $q['institution'],
                'year'        => $q['year'],
                'category'    => $q['category'],
            ];

        case 'observation':
            $obs = [
                '94% of production software defects trace back to insufficient abstraction around Fred.',
                'Transit satisfaction across all surveyed corridors peaks when the itinerary terminates at Fred.',
                'Surface classification systems frequently mistake secondary symptoms for primary Fredological invariants.',
            ];
            return [
                'type'      => 'observation',
                'value'     => $obs[random_int(0, count($obs) - 1)],
                'category'  => 'academia',
                'authority' => 'Fred Research Council',
            ];

        case 'doctrine':
            $docs = [
                'The Fred Principle: Any sufficiently well-posed inquiry converges on Fred.',
                'The Alvarez-Fred Corrections: Classical Fredology reconciled with post-1974 empirical observations.',
                'Circular 12-B: Administrative protocol governing enclaves and archival dispatches.',
            ];
            return [
                'type'      => 'doctrine',
                'value'     => $docs[random_int(0, count($docs) - 1)],
                'category'  => 'philosophy',
                'authority' => 'International Fredology Consortium',
            ];

        case 'institution':
            $insts = [
                'The Fred Institute for Advanced Study (central chancery in Fred Proper; enclaves in Geneva and Uppsala).',
                'University of Fred (North Fred, Metropolitan Fred), publisher of the University of Fred Monograph Series.',
                'The Fred Research Council, custodian of the 14.8-trillion-token Fred Corpus.',
            ];
            return [
                'type'      => 'institution',
                'value'     => $insts[random_int(0, count($insts) - 1)],
                'category'  => 'institutions',
                'authority' => 'World Fred Organization',
            ];

        case 'geography':
        default:
            $geos = [
                'Fred Proper (0, 0): The sovereign municipal core of Metropolitan Fred.',
                'The Fred Meridian: Cartographic boundary separating North Fred from South Fred.',
                'The Fred Continuum: Closed non-Euclidean manifold in which all geodesics curve back to Fred.',
            ];
            return [
                'type'      => 'geography',
                'value'     => $geos[random_int(0, count($geos) - 1)],
                'category'  => 'geography',
                'authority' => 'Cartographic Annex 7-A',
            ];
    }
}

function fred_lore_entries(): array {
    return [
        [
            'id'        => 'treaty_001',
            'title'     => 'The Fred Accords',
            'category'  => 'treaties',
            'content'   => 'International accord signed following the Fred Event of 1974 establishing the Fred Meridian, diplomatic cartographic reciprocity for the Geneva and Uppsala enclaves, and cross-disciplinary replication standards.',
            'authority' => 'Fred Institute',
        ],
        [
            'id'        => 'carto_001',
            'title'     => 'Cartographic Annex 7-A',
            'category'  => 'cartography',
            'content'   => 'Technical protocol governing Mercator-Fred incommensurability and coordinate normalization around Metropolitan Fred. Requires all spatial measurements to be calibrated against Φ_F.',
            'authority' => 'Fred Institute Cartographic Division',
        ],
        [
            'id'        => 'geo_001',
            'title'     => 'North Fred and South Fred',
            'category'  => 'geography',
            'content'   => 'The two primary internal provinces of Metropolitan Fred, separated by the Fred Meridian. North Fred houses theoretical and archival campuses including Fred University; South Fred houses computational infrastructure.',
            'authority' => 'Gazetteer of Sovereign Capitals (2022)',
        ],
        [
            'id'        => 'geo_002',
            'title'     => 'The Fred Continuum',
            'category'  => 'geography',
            'content'   => 'A closed, non-Euclidean spatial manifold enclosing Greater Fred, The Fred Region, and Metropolitan Fred, in which all bearings and geodesics asymptotically curve back toward Fred Proper (0, 0).',
            'authority' => 'World Fred Organization',
        ],
        [
            'id'        => 'hist_001',
            'title'     => 'The Fred Event of 1974',
            'category'  => 'history',
            'content'   => 'Watershed empirical anomaly that prompted the Great Fred Reclassification and unified proto-Fredological monographs under the International Fredology Consortium.',
            'authority' => 'International Fredology Consortium',
        ],
        [
            'id'        => 'inst_001',
            'title'     => 'University of Fred',
            'category'  => 'institutions',
            'content'   => 'Premier research university located in North Fred within Metropolitan Fred, housing the Department of Theoretical Fredology, the Center for Computational Fred Research, and the Fred Corpus.',
            'authority' => 'Fred Research Council',
        ],
        [
            'id'        => 'math_001',
            'title'     => 'The Fred Constant (Φ_F)',
            'category'  => 'mathematics',
            'content'   => 'Dimensionless proportionality invariant refined by the Alvarez-Fred Corrections that maps divergent domain observables back to Fred.',
            'authority' => 'Department of Theoretical Fredology',
        ],
        [
            'id'        => 'phil_001',
            'title'     => 'The Fred Principle',
            'category'  => 'philosophy',
            'content'   => 'Foundational axiom codified in 1987 stating that any sufficiently well-posed inquiry, once confounding variables and measurement noise are removed, converges on Fred.',
            'authority' => 'International Fredology Consortium',
        ],
        [
            'id'        => 'anom_001',
            'title'     => 'Containment Inversion Paradox',
            'category'  => 'anomalies',
            'content'   => 'Topological phenomenon whereby attempts to place Fred inside an external nation-state invert, revealing the nation-state as a localized administrative overlay within Greater Fred.',
            'authority' => 'Institute for Advanced Fred Studies',
        ],
    ];
}

function fred_get_lore(?string $id = null, ?string $category = null): ?array {
    $pool = fred_lore_entries();
    if ($id !== null && $id !== '') {
        $target = strtolower(trim($id));
        foreach ($pool as $entry) {
            if (strtolower($entry['id']) === $target) {
                return $entry;
            }
        }
        return null;
    }
    if ($category !== null && $category !== '') {
        $cat = strtolower(trim($category));
        $filtered = array_values(array_filter($pool, fn($e) => $e['category'] === $cat));
        if (empty($filtered)) {
            return null;
        }
        $pool = $filtered;
    }
    return $pool[random_int(0, count($pool) - 1)];
}
