<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace WPDataTables\Services\Activation;

use WPDataTables\Common\Helpers\UrlHelper;

/**
 * Envato activation and plugin update metadata.
 *
 * @package WPDataTables\Services\Activation
 */
class LicenseService
{
    /**
     * Remote information cache.
     *
     * @var array<string, bool|object>
     */
    private static $_remoteInformationCache = array();

    /**
         * Get information about the remote version.
         *
         * @param string $slug
         * @param string $purchaseCode
         * @param string $envatoTokenEmail
         *
         * @return bool|object
         */
        public static function getRemoteInformation($slug, $purchaseCode, $envatoTokenEmail)
        {
            $serverName = (defined('WP_CLI') && WP_CLI) ? php_uname('n') : $_SERVER['SERVER_NAME'];
            $slug = trim((string) $slug);
            $purchaseCode = trim((string) $purchaseCode);
            $envatoTokenEmail = trim((string) $envatoTokenEmail);
            $domain = UrlHelper::getDomain($serverName);
            $subdomain = UrlHelper::getSubDomain($serverName);

            $cacheKey = hash(
                'sha256',
                serialize(array($slug, $purchaseCode, $envatoTokenEmail, $domain, $subdomain))
            );

            if (array_key_exists($cacheKey, self::$_remoteInformationCache)) {
                return self::$_remoteInformationCache[$cacheKey];
            }

            $request = wp_remote_post(
                WDT_STORE_API_URL . 'autoupdate/info',
                [
                    'body' => [
                        'slug' => $slug,
                        'purchaseCode' => $purchaseCode,
                        'envatoTokenEmail' => $envatoTokenEmail,
                        'domain' => $domain,
                        'subdomain' => $subdomain
                    ]
                ]
            );

            $remoteInformation = false;

            if (!is_wp_error($request) && wp_remote_retrieve_response_code($request) === 200 && isset($request['body'])) {
                $body = json_decode($request['body']);
                $info = $body && isset($body->info)
                    ? unserialize($body->info, array('allowed_classes' => array(\stdClass::class)))
                    : false;

                if ($info instanceof \stdClass && !($info instanceof \__PHP_Incomplete_Class) && isset($info->new_version)) {
                    $remoteInformation = $info;
                }
            }

            self::$_remoteInformationCache[$cacheKey] = $remoteInformation;

            return $remoteInformation;
        }

    /**
         * @param $slug
         */
        public static function deactivatePlugin($slug)
        {
            if ($slug === 'wpdatatables') {
                update_option('wdtPurchaseCodeStore', '');
                update_option('wdtEnvatoTokenEmail', '');
                update_option('wdtActivated', 0);
            } else if ($slug === 'wdt-powerful-filters') {
                update_option('wdtPurchaseCodeStorePowerful', '');
                update_option('wdtEnvatoTokenEmailPowerful', '');
                update_option('wdtActivatedPowerful', 0);
            } else if ($slug === 'reportbuilder') {
                update_option('wdtPurchaseCodeStoreReport', '');
                update_option('wdtEnvatoTokenEmailReport', '');
                update_option('wdtActivatedReport', 0);
            } else if ($slug === 'wdt-gravity-integration') {
                update_option('wdtPurchaseCodeStoreGravity', '');
                update_option('wdtEnvatoTokenEmailGravity', '');
                update_option('wdtActivatedGravity', 0);
            } else if ($slug === 'wdt-formidable-integration') {
                update_option('wdtPurchaseCodeStoreFormidable', '');
                update_option('wdtEnvatoTokenEmailFormidable', '');
                update_option('wdtActivatedFormidable', 0);
            } else if ($slug === 'wdt-master-detail') {
                update_option('wdtPurchaseCodeStoreMasterDetail', '');
                update_option('wdtActivatedMasterDetail', 0);
            }
        }

    /**
         * Helper function that returns all update info
         * TODO (Update before new versions)
         * @return array
         */
        public static function getUpdateInfo()
        {
            return array(
                'version'  => get_option('wdtVersion'),
                'release_date' => '25.11.2026.',
                'features' => [
                    0 => [
                        'text' => 'Added Tabella AI, an assistant in the redesigned admin that creates and edits tables and charts from a conversation. Every change is shown for review and saved only after you approve it.',
                        'link' => ''
                    ],
                    1 => [
                        'text' => 'Added a redesigned admin interface on all plugin pages, with light and dark mode. It is used by default and the classic design stays available through the Switch to classic link.',
                        'link' => ''
                    ],
                    2 => [
                        'text' => 'Added the Prism, Aurora and Editorial table skins.',
                        'link' => ''
                    ],
                ],
                'improvements' => [
                    0 => [
                        'text' => 'Removed promotional banners from wpDataTables admin pages; only the license activation notice is shown.',
                        'link' => ''
                    ],
                    1 => [
                        'text' => 'The wdt_column_filter[N] URL parameter also works with a column position.',
                        'link' => ''
                    ],
                    2 => [
                        'text' => 'IvyForms entry creation date is shown and filtered in the site timezone.',
                        'link' => ''
                    ],
                    3 => [
                        'text' => 'The chart wizard no longer lists Simple tables as a data source.',
                        'link' => ''
                    ],
                ],
                'bugfixes' => [
                    0 => [
                        'text' => 'Fixed a stored Cross-Site Scripting (XSS) vulnerability through IvyForms entry metadata and popovers, and updated the bundled Bootstrap JS to 3.4.1.',
                        'link' => ''
                    ],
                    1 => [
                        'text' => 'Fixed Excel and CSV files from a URL being saved in the working directory; they are loaded through a private temporary file.',
                        'link' => ''
                    ],
                    2 => [
                        'text' => 'Fixed missing nonce and permission checks in the WP Posts and WooCommerce table wizard handlers.',
                        'link' => ''
                    ],
                    3 => [
                        'text' => 'Fixed a table shortcode initialising a lookalike table from the post content.',
                        'link' => ''
                    ],
                    4 => [
                        'text' => 'Fixed zero values written incorrectly in the minified front-end styles.',
                        'link' => ''
                    ],
                    5 => [
                        'text' => 'Fixed plugin uninstall not completing and leaving options and role capabilities behind, also on multisite networks.',
                        'link' => ''
                    ],
                    6 => [
                        'text' => 'Fixed a JavaScript error on the Create a Chart page that opened a new chart in edit mode.',
                        'link' => ''
                    ],
                    7 => [
                        'text' => 'Fixed the WP Posts wizard preview not showing the selected custom field columns.',
                        'link' => ''
                    ],
                    8 => [
                        'text' => 'Fixed PHP 8.4 deprecation notices in the webhooks constructors.',
                        'link' => ''
                    ],
                ],
            );
        }

    /**
         * Helper function that returns an array with deactivation info
         * @return array
         */
        public static function getDeactivationInfo()
        {
            return array(
                'version' => get_option('wdtVersion'),
                'wdt_nonce' => wp_nonce_field('wdtDeactivationNonce', 'wdtNonce'),
                'titleDeactivation' => __('QUICK FEEDBACK', 'wpdatatables'),
                'captionDeactivation' => __('If you have a moment, please let us know why you are deactivating the wpDataTables plugin:', 'wpdatatables'),
                'captionDeactivationError' => __('Please select one option from the following list: ', 'wpdatatables'),
                'deactivate_reasons' => [
                    0 => [
                        'id' => 'feature_needed',
                        'title' => esc_html__('The plugin doesn’t have a feature that I need'),
                        'input_placeholder' => esc_html__('Please explain your use case and the feature you need: '),
                        'alert' => '',
                    ],
                    1 => [
                        'id' => 'premium_version',
                        'title' => esc_html__('I bought the premium version'),
                        'input_placeholder' => '',
                        'alert' => '',
                    ],
                    2 => [
                        'id' => 'stopped_working',
                        'title' => esc_html__('The plugin suddenly stopped working'),
                        'input_placeholder' => esc_html__('Tell us more… '),
                        'alert' => esc_html__('Have you reached out to our support team?'),
                    ],
                    3 => [
                        'id' => 'broke_my_site',
                        'title' => esc_html__('The plugin broke my site'),
                        'input_placeholder' => esc_html__('Tell us more… '),
                        'alert' => esc_html__('Have you reached out to our support team?'),
                    ],
                    4 => [
                        'id' => 'better_plugin',
                        'title' => esc_html__('I found a better plugin'),
                        'input_placeholder' => esc_html__('Please share which plugin: '),
                        'alert' => '',
                    ],
                    5 => [
                        'id' => 'temporary_deactivation',
                        'title' => esc_html__('It is a temporary deactivation - I’m troubleshooting an issue'),
                        'input_placeholder' => '',
                        'alert' => '',
                    ],
                    6 => [
                        'id' => 'able_to_work',
                        'title' => esc_html__('I haven’t been able to get the plugin to work'),
                        'input_placeholder' => esc_html__('Tell us more… '),
                        'alert' => esc_html__('Have you reached out to our support team?'),
                    ],
                    7 => [
                        'id' => 'no_longer_needed',
                        'title' => esc_html__('I no longer need the plugin'),
                        'input_placeholder' => esc_html__('Please share more about your use case: '),
                        'alert' => '',
                    ],
                    8 => [
                        'id' => 'conflict',
                        'title' => esc_html__('The plugin has a conflict with the theme or other plugin'),
                        'input_placeholder' => esc_html__('Please share which plugin/theme: '),
                        'alert' => esc_html__('Have you reached out to our support team?'),
                    ],
                    9 => [
                        'id' => 'other',
                        'title' => esc_html__('Other'),
                        'input_placeholder' => esc_html__('How could we improve? '),
                        'alert' => '',
                    ],
                ]
            );
        }

    public static function getGoogleApiMapsKey()
        {
            return array(
                'wdtGoogleApiMaps' => get_option('wdtGoogleApiMaps'),
                'wdtGoogleApiMapsValidated' => get_option('wdtGoogleApiMapsValidated'),
                'wdtGlobalChartLoader' => get_option('wdtGlobalChartLoader'),
            );
        }
}
