<?php
/**
 * ============================================================================
 * MBA Consultation A/B Test — helpers
 * ----------------------------------------------------------------------------
 * Variation A (control): existing flow — redirect to the thank-you page after
 *                        Form 2.
 * Variation B (test):    after Form 2 success, show the relevant coach's
 *                        Appointlet calendar so the visitor can book a slot
 *                        directly without leaving the page.
 *
 * Test-path countries
 * -------------------
 * Only visitors whose "Country of Residence" is on the test-path list can see
 * Variation B. The list and the coach for each country come from the
 * "Coach calendar — test path countries" sheet (Matt column / Leonie column):
 * https://docs.google.com/spreadsheets/d/1yOjiOFEu6HMysNSgMf9sY1JeuH5nc3tphzM4qS32zfU/edit
 * See fa_ab_test_path_countries_by_coach() below.
 *
 * Every other country (United States, Canada, LATAM, "Other", blank, anything
 * not on the sheet) stays on the control path, whatever bucket it was given.
 * The variation is still recorded and the analytics event still fires for
 * them, but nothing visible changes.
 *
 * Bucketing
 * ---------
 * The variation is assigned in the browser (cache-friendly: no Set-Cookie
 * header) and kept in a cookie so Form 1 and Form 2 see the same bucket. The
 * server only checks that the submitted variation is 'A' or 'B'. This is
 * experiment bucketing, not a security boundary.
 *
 * Decision flow (Form 2 handler in functions.php)
 * -----------------------------------------------
 *   variation === 'B' AND fa_ab_is_country_eligible( $country )
 *       → coach = fa_ab_get_coach_for_country( $country )
 *       → response carries calendar_url + coach_name → JS renders calendar
 *   otherwise
 *       → no calendar_url → JS redirects to the thank-you page (control)
 * ============================================================================
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'FA_AB_COOKIE_NAME' ) ) {
    define( 'FA_AB_COOKIE_NAME', 'fa_mba_ab' );
}

if ( ! defined( 'FA_AB_COOKIE_TTL_DAYS' ) ) {
    define( 'FA_AB_COOKIE_TTL_DAYS', 30 );
}

/**
 * Test-path countries, grouped by the coach whose calendar they see.
 *
 * Source of truth: the "Matt" and "Leonie" columns of the routing sheet
 * (link in the file header). When the sheet changes, update these lists to
 * match — nothing else in the code needs to change.
 *
 * Rules:
 * - Keys must match a key in fa_ab_coach_catalog().
 * - Names are compared case-insensitively, without accents, and with spaces
 *   trimmed, but they should still match the <option value="..."> labels in
 *   the MBA country <select> (mba-simple-free-consultation-form*.php).
 * - A country must appear under one coach only. If it appears twice, the
 *   last one wins.
 * - Any country NOT listed here stays on the control path.
 *
 * Note: the list follows the sheet as-is. Some sheet countries (e.g. Kosovo,
 * Nepal, Benin) are not in the country dropdown yet. Those visitors can only
 * pick "Other", which is control. Their entries start working as soon as the
 * country is added to the dropdown.
 *
 * @return array<string, string[]> Coach key => list of country labels.
 */
function fa_ab_test_path_countries_by_coach() {

    return array(

        // Matt Symonds — 97 countries.
        'matt'   => array(
            'Albania',
            'Andorra',
            'Armenia',
            'Austria',
            'Azerbaijan',
            'Belarus',
            'Belgium',
            'Bosnia and Herzegovina',
            'Bulgaria',
            'Croatia',
            'Cyprus',
            'Czech Republic',
            'Denmark',
            'Estonia',
            'Faroe Islands',
            'Finland',
            'France',
            'Georgia',
            'Germany',
            'Gibraltar',
            'Greece',
            'Greenland',
            'Guernsey',
            'Hungary',
            'Iceland',
            'Ireland',
            'Isle of Man',
            'Italy',
            'Jersey',
            'Kosovo',
            'Latvia',
            'Liechtenstein',
            'Lithuania',
            'Luxembourg',
            'Malta',
            'Moldova',
            'Monaco',
            'Montenegro',
            'Netherlands',
            'North Macedonia',
            'Norway',
            'Poland',
            'Portugal',
            'Romania',
            'Russia',
            'San Marino',
            'Serbia',
            'Slovakia',
            'Slovenia',
            'Spain',
            'Sweden',
            'Switzerland',
            'Turkey',
            'Ukraine',
            'United Kingdom',
            'Vatican City',
            'Algeria',
            'Bahrain',
            'Bhutan',
            'Brunei',
            'Cabo Verde',
            'Cambodia',
            'Cameroon',
            'China',
            'Côte d\'Ivoire (Ivory Coast)',
            'Egypt',
            'Hong Kong',
            'Indonesia',
            'Israel',
            'Japan',
            'Kazakhstan',
            'Kuwait',
            'Kyrgyzstan',
            'Laos',
            'Lebanon',
            'Malaysia',
            'Morocco',
            'Nepal',
            'Nigeria',
            'Philippines',
            'Qatar',
            'Sao Tome and Principe',
            'Saudi Arabia',
            'Senegal',
            'Singapore',
            'South Africa',
            'South Korea',
            'Taiwan',
            'Tajikistan',
            'Thailand',
            'Tunisia',
            'Turkmenistan',
            'United Arab Emirates',
            'Uzbekistan',
            'Vietnam',
            'Australia',
            'New Zealand',
        ),

        // Leonie — 61 countries.
        'leonie' => array(
            'Afghanistan',
            'Angola',
            'Bangladesh',
            'Benin',
            'Botswana',
            'Burkina Faso',
            'Burundi',
            'Central African Republic',
            'Chad',
            'Comoros',
            'Congo (Democratic Republic)',
            'Congo (Republic)',
            'Djibouti',
            'Equatorial Guinea',
            'Eritrea',
            'Eswatini',
            'Ethiopia',
            'Gabon',
            'Gambia',
            'Ghana',
            'Guinea',
            'Guinea-Bissau',
            'India',
            'Iran',
            'Iraq',
            'Jordan',
            'Kenya',
            'Lesotho',
            'Liberia',
            'Libya',
            'Macau',
            'Madagascar',
            'Malawi',
            'Maldives',
            'Mali',
            'Mauritania',
            'Mauritius',
            'Mayotte',
            'Mongolia',
            'Mozambique',
            'Myanmar',
            'Namibia',
            'Niger',
            'Oman',
            'Pakistan',
            'Réunion',
            'Rwanda',
            'Seychelles',
            'Sierra Leone',
            'Somalia',
            'South Sudan',
            'Sri Lanka',
            'Sudan',
            'Syria',
            'Tanzania',
            'Timor-Leste',
            'Togo',
            'Uganda',
            'Yemen',
            'Zambia',
            'Zimbabwe',
        ),
    );
}

/**
 * Normalise a country label for comparison: trim, lowercase, strip accents
 * (so "Réunion" and "Reunion" both match).
 *
 * @param string $country Raw country label.
 * @return string Normalised label.
 */
function fa_ab_normalize_country( $country ) {

    $country = trim( (string) $country );

    if ( function_exists( 'remove_accents' ) ) {
        $country = remove_accents( $country );
    }

    return strtolower( $country );
}

/**
 * Flattened test-path map: normalised country => coach key.
 *
 * Built from fa_ab_test_path_countries_by_coach(), then passed through the
 * `fa_ab_country_coach_map` filter so a mu-plugin or staging config can
 * override single countries without editing this file:
 *
 *   add_filter( 'fa_ab_country_coach_map', function ( $map ) {
 *       $map['Canada'] = 'matt';    // add Canada to the test path
 *       unset( $map['india'] );     // move India back to control
 *       return $map;
 *   } );
 *
 * Keys in the filtered result are normalised again, so filters may use
 * normal labels ("Canada") or normalised ones ("canada").
 *
 * @return array<string, string> Normalised country => coach key.
 */
function fa_ab_country_coach_map() {

    static $cache = null;

    if ( $cache !== null ) {
        return $cache;
    }

    $map = array();

    foreach ( fa_ab_test_path_countries_by_coach() as $coach_key => $countries ) {
        foreach ( (array) $countries as $country ) {
            $map[ fa_ab_normalize_country( $country ) ] = $coach_key;
        }
    }

    $map = (array) apply_filters( 'fa_ab_country_coach_map', $map );

    $cache = array();
    foreach ( $map as $country => $coach_key ) {
        $cache[ fa_ab_normalize_country( $country ) ] = (string) $coach_key;
    }

    return $cache;
}

/**
 * Whether a country is on the test path (can see Variation B).
 *
 * True only when the country is listed in the test-path map AND its coach
 * exists in the coach catalog with an Appointlet URL. Everything else,
 * including empty values and "Other", returns false and stays on control.
 *
 * @param string $country Country label submitted with the form.
 * @return bool
 */
function fa_ab_is_country_eligible( $country ) {

    return fa_ab_get_coach_for_country( $country ) !== null;
}

/**
 * Coaches available for Variation B, keyed by the coach keys used in
 * fa_ab_test_path_countries_by_coach().
 *
 * Filter: fa_ab_coach_catalog — swap the Appointlet URLs or add coaches here.
 * A new coach also needs a country list in
 * fa_ab_test_path_countries_by_coach() (or via fa_ab_country_coach_map).
 *
 * @return array<string, array{name: string, appointlet_url: string}>
 */
function fa_ab_coach_catalog() {

    $defaults = array(
        'leonie' => array(
            'name'           => 'Leonie',
            'appointlet_url' => 'https://appt.link/meet-with-leonie/30-minute-free-consultation',
        ),
        'matt'   => array(
            'name'           => 'Matt Symonds',
            'appointlet_url' => 'https://appt.link/meet-with-matt-symonds/mba',
        ),
    );

    return apply_filters( 'fa_ab_coach_catalog', $defaults );
}

/**
 * Resolve the coach for a test-path country.
 *
 * Returns null when the country is not on the test path, or when its coach
 * is missing from the catalog or has no Appointlet URL. Callers should treat
 * null as "use the control flow". There is no fallback coach: a country that
 * is not on the sheet never sees a calendar.
 *
 * @param string $country Country label submitted with the form.
 * @return array{name: string, appointlet_url: string}|null
 */
function fa_ab_get_coach_for_country( $country ) {

    $key = fa_ab_normalize_country( $country );

    if ( $key === '' ) {
        return null;
    }

    $map = fa_ab_country_coach_map();

    if ( ! isset( $map[ $key ] ) ) {
        return null;
    }

    $catalog   = fa_ab_coach_catalog();
    $coach_key = $map[ $key ];

    if ( empty( $catalog[ $coach_key ]['appointlet_url'] ) ) {
        return null;
    }

    return $catalog[ $coach_key ];
}

/**
 * Normalise a variation value coming from the client. Anything other than
 * 'A' / 'B' falls back to 'A' (control).
 */
function fa_ab_sanitize_variation( $value ) {

    $value = is_string( $value ) ? strtoupper( trim( $value ) ) : '';

    if ( $value === 'A' || $value === 'B' ) {
        return $value;
    }

    return 'A';
}

/**
 * Append Appointlet prefill params so the visitor doesn't retype their name /
 * email in the booking widget.
 */
function fa_ab_build_booking_url( $base_url, $first_name = '', $last_name = '', $email = '' ) {

    $args = array();

    if ( ! empty( $first_name ) ) {
        $args['firstName'] = $first_name;
    }
    if ( ! empty( $last_name ) ) {
        $args['lastName'] = $last_name;
    }
    if ( ! empty( $email ) ) {
        $args['email'] = $email;
    }

    if ( empty( $args ) ) {
        return $base_url;
    }

    return add_query_arg( $args, $base_url );
}

/**
 * Shared JS snippet that reads/sets the variation cookie on the client.
 * Loaded once per page where it's needed; safe to call multiple times.
 */
function fa_ab_print_variation_bootstrap() {

    static $printed = false;
    if ( $printed ) {
        return;
    }
    $printed = true;

    $cookie_name = FA_AB_COOKIE_NAME;
    $ttl_days    = (int) FA_AB_COOKIE_TTL_DAYS;
    ?>
    <script>
    (function () {
        if (window.faAbResolveVariation) return;

        var COOKIE = <?php echo wp_json_encode( $cookie_name ); ?>;
        var TTL    = <?php echo (int) $ttl_days; ?> * 24 * 60 * 60;

        function readCookie() {
            var m = document.cookie.match(new RegExp('(?:^|;\\s*)' + COOKIE + '=([AB])'));
            return m ? m[1] : null;
        }

        function writeCookie(v) {
            var secure = window.location.protocol === 'https:' ? '; secure' : '';
            document.cookie = COOKIE + '=' + v + '; path=/; max-age=' + TTL + '; samesite=Lax' + secure;
        }

        window.faAbResolveVariation = function () {
            var v = readCookie();
            if (v === 'A' || v === 'B') return v;
            v = Math.random() < 0.5 ? 'A' : 'B';
            writeCookie(v);
            // First-time assignment — fire a dataLayer event so analytics can
            // record the bucket split without waiting for form submission.
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({
                event: 'MBAFormVariationAssigned',
                mba_ab_variation: v
            });
            return v;
        };
    })();
    </script>
    <?php
}
