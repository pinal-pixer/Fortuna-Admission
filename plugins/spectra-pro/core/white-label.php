<?php
namespace SpectraPro\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * White Label
 *
 * Stores white label settings under option `uag_white_label` and applies them
 * to the Plugins list and the UAGB admin dashboard.
 *
 * @package spectra-pro
 * @since 1.3.2
 */
class WhiteLabel {

	const OPTION_KEY = 'uag_white_label';
	const NONCE_KEY  = 'uag_white_label';

	/**
	 * Register hooks to apply white label settings across the admin UI.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	public static function init() {
		$self     = new self();
		$settings = $self->get_option();

		add_filter( 'uag_react_admin_localize', array( $self, 'localize_admin_dashboard' ) );
		add_action( 'wp_ajax_uag_save_white_label', array( $self, 'save_settings' ) );
		add_action( 'wp_ajax_uag_toggle_white_label', array( $self, 'toggle_branding' ) );
		add_action( 'admin_enqueue_scripts', array( $self, 'enqueue_admin_script' ) );
		add_filter( 'all_plugins', array( $self, 'filter_plugin_info' ) );
		add_filter( 'plugins_api', array( $self, 'filter_plugins_api' ), 10, 3 );
		add_filter( 'one_onboarding_localized_data', array( $self, 'filter_onboarding_data' ) );

		if ( ! empty( $settings['hide_branding'] ) ) {
			// BSF Graupi update system — only active when white label is enabled.
			add_filter( 'bsf_product_name_spectra-pro', array( $self, 'get_pro_plugin_name' ) );
			add_filter( 'bsf_product_description_spectra-pro', array( $self, 'get_pro_plugin_description' ) );
			add_filter( 'bsf_product_author_spectra-pro', array( $self, 'get_agency_author' ) );
			add_filter( 'bsf_product_homepage_spectra-pro', array( $self, 'get_agency_author_url' ) );

			// PHP gettext — replaces plugin name strings in all PHP-rendered UI text.
			if ( ! empty( $settings['plugin_name'] ) || ! empty( $settings['pro_plugin_name'] ) ) {
				add_filter( 'gettext', array( $self, 'filter_plugin_text' ), 20, 3 );
			}

			add_action( 'admin_menu', array( $self, 'rename_admin_menu' ), 100 );
			add_filter( 'spectra_deactivation_survey_data', array( $self, 'filter_deactivation_survey' ) );
			add_filter( 'uag_nps_logo', array( $self, 'filter_nps_logo' ) );
		}
	}

	/**
	 * Inject white label settings + nonce into the UAGB React dashboard.
	 *
	 * @param array $localize Localised data array.
	 * @return array
	 * @since 1.3.2
	 */
	public function localize_admin_dashboard( $localize ) {
		$localize['white_label_nonce']    = wp_create_nonce( self::NONCE_KEY );
		$localize['white_label_settings'] = $this->get_option();
		return $localize;
	}

	/**
	 * Enqueue the white label admin script on the Spectra dashboard page.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	public function enqueue_admin_script() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		if ( 'spectra' !== $page ) {
			return;
		}

		$asset_file = SPECTRA_PRO_DIR . 'dist/admin/white-label.asset.php';
		$asset      = file_exists( $asset_file )
			? include $asset_file
			: array(
				'dependencies' => array( 'wp-hooks', 'wp-element', 'wp-i18n' ),
				'version'      => SPECTRA_PRO_VER,
			);

		wp_enqueue_script(
			'spectra-pro-white-label-admin',
			SPECTRA_PRO_URL . 'dist/admin/white-label.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( 'spectra-pro-white-label-admin', 'spectra-pro', SPECTRA_PRO_DIR . 'languages' );

		// Replace React-rendered UI text (not reachable by PHP gettext).
		// Uses same DOM-walking technique as Astra's updates_core_page().
		$settings = $this->get_option();
		if ( empty( $settings['hide_branding'] ) ) {
			return;
		}

		// Only replace exact "Legacy" strings in the DOM walker.
		// Bare "Spectra" / "Spectra Pro" are too common (site names, block names)
		// and are already handled by the PHP gettext filter for menu/page titles.
		$map = array();
		if ( ! empty( $settings['pro_plugin_name'] ) ) {
			$map['Spectra Legacy Pro'] = sanitize_text_field( $settings['pro_plugin_name'] );
		}
		if ( ! empty( $settings['plugin_name'] ) ) {
			$map['Spectra Legacy'] = sanitize_text_field( $settings['plugin_name'] );
		}

		if ( empty( $map ) ) {
			return;
		}

		wp_add_inline_script(
			'spectra-pro-white-label-admin',
			sprintf(
				'(function(){
					var map=%s;
					var skip={SCRIPT:1,STYLE:1,TEXTAREA:1,INPUT:1};
					function walk(node){
						if(node.nodeType===3){
							var t=node.nodeValue;
							Object.keys(map).forEach(function(k){t=t.split(k).join(map[k]);});
							if(t!==node.nodeValue)node.nodeValue=t;
						}else if(node.nodeType===1&&!skip[node.tagName]){
							node.childNodes.forEach(walk);
						}
					}
					var obs=new MutationObserver(function(ms){
						ms.forEach(function(m){m.addedNodes.forEach(walk);});
					});
					document.addEventListener("DOMContentLoaded",function(){
						walk(document.body);
						obs.observe(document.body,{childList:true,subtree:true});
					});
				})();',
				wp_json_encode( $map )
			)
		);
	}

	/**
	 * AJAX handler to save all white label settings.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	public function save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'spectra-pro' ) ) );
		}
		if ( ! check_ajax_referer( self::NONCE_KEY, 'security', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Nonce verification failed.', 'spectra-pro' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above via check_ajax_referer
		$data = $this->sanitize_input( $_POST );
		update_option( self::OPTION_KEY, $data );

		wp_send_json_success( array( 'message' => __( 'White label settings saved.', 'spectra-pro' ) ) );
	}

	/**
	 * AJAX handler to toggle hide_branding immediately without saving other fields.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	public function toggle_branding() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'spectra-pro' ) ) );
		}
		if ( ! check_ajax_referer( self::NONCE_KEY, 'security', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Nonce verification failed.', 'spectra-pro' ) ) );
		}

		$settings = $this->get_option();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above via check_ajax_referer
		$settings['hide_branding'] = ! empty( $_POST['hide_branding'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['hide_branding'] ) );
		update_option( self::OPTION_KEY, $settings );

		wp_send_json_success();
	}

	/**
	 * Rename the "Spectra Legacy" WP admin sidebar menu entry.
	 * Runs on admin_menu at priority 100 (after UAGB registers at default 10).
	 *
	 * @since 1.3.2
	 * @return void
	 */
	public function rename_admin_menu() {
		global $menu;
		$settings = $this->get_option();

		$new_name = ! empty( $settings['plugin_name'] ) ? esc_html( sanitize_text_field( $settings['plugin_name'] ) ) : '';
		$new_icon = ! empty( $settings['plugin_icon'] ) ? esc_url( $settings['plugin_icon'] ) : '';

		if ( ! $new_name && ! $new_icon ) {
			return;
		}

		foreach ( $menu as &$item ) {
			if ( isset( $item[5] ) && 'toplevel_page_spectra' === $item[5] ) {
				if ( $new_name ) {
					$item[0] = $new_name; // Menu title (visible label).
					$item[3] = $new_name; // Page title (browser tab).
				}
				if ( $new_icon ) {
					$item[6] = $new_icon; // Menu icon URL.
					// WP renders http:// icons as <img> — constrain to match native dashicon sizing.
					add_action(
						'admin_head',
						static function() {
							echo '<style>#adminmenu #toplevel_page_spectra .wp-menu-image img{width:20px;height:20px;padding:7px 0 0;box-sizing:content-box}</style>';
						}
					);
				}
				break;
			}
		}
	}

	/**
	 * Replace "Spectra Legacy" and "Spectra Legacy Pro" in all PHP-rendered UI text
	 * (admin notices, screen headings, tooltips, etc.) when hide_branding is on.
	 *
	 * @param string $text       Translated text.
	 * @param string $original   Original untranslated string.
	 * @param string $domain     Text domain.
	 * @return string
	 * @since 1.3.2
	 */
	public function filter_plugin_text( $text, $original, $domain ) {
		$settings    = $this->get_option();
		$pro_name    = ! empty( $settings['pro_plugin_name'] ) ? sanitize_text_field( $settings['pro_plugin_name'] ) : '';
		$plugin_name = ! empty( $settings['plugin_name'] ) ? sanitize_text_field( $settings['plugin_name'] ) : '';

		// Replace longer/more-specific strings first to prevent partial double-replace.
		if ( $pro_name ) {
			if ( false !== strpos( $text, 'Spectra Legacy Pro' ) ) {
				return str_replace( 'Spectra Legacy Pro', $pro_name, $text );
			}
			if ( 'Spectra Pro' === $original ) {
				return $pro_name;
			}
		}

		if ( $plugin_name ) {
			if ( false !== strpos( $text, 'Spectra Legacy' ) ) {
				return str_replace( 'Spectra Legacy', $plugin_name, $text );
			}
			// Exact-match for bare "Spectra" only — too common as a substring to replace broadly.
			if ( 'Spectra' === $original ) {
				return $plugin_name;
			}
		}

		return $text;
	}

	/**
	 * BSF Graupi helpers — mirror Astra's bsf_product_* filter callbacks.
	 *
	 * @param mixed $default Passed-through default value from BSF.
	 * @return mixed Custom value or the original default.
	 * @since 1.3.2
	 */
	public function get_pro_plugin_name( $default = false ) {
		$settings = $this->get_option();
		return ! empty( $settings['pro_plugin_name'] ) ? sanitize_text_field( $settings['pro_plugin_name'] ) : $default;
	}

	/**
	 * Return the branded pro plugin description for the BSF update system.
	 *
	 * @param mixed $default Passed-through default value from BSF.
	 * @return mixed Custom value or the original default.
	 * @since 1.3.2
	 */
	public function get_pro_plugin_description( $default = false ) {
		$settings = $this->get_option();
		return ! empty( $settings['pro_plugin_description'] ) ? sanitize_textarea_field( $settings['pro_plugin_description'] ) : $default;
	}

	/**
	 * Return the branded agency author name for the BSF update system.
	 *
	 * @param mixed $default Passed-through default value from BSF.
	 * @return mixed Custom value or the original default.
	 * @since 1.3.2
	 */
	public function get_agency_author( $default = false ) {
		$settings = $this->get_option();
		return ! empty( $settings['author_name'] ) ? sanitize_text_field( $settings['author_name'] ) : $default;
	}

	/**
	 * Return the branded agency author URL for the BSF update system.
	 *
	 * @param mixed $default Passed-through default value from BSF.
	 * @return mixed Custom value or the original default.
	 * @since 1.3.2
	 */
	public function get_agency_author_url( $default = false ) {
		$settings = $this->get_option();
		return ! empty( $settings['author_url'] ) ? esc_url_raw( $settings['author_url'] ) : $default;
	}

	/**
	 * Rename the plugin in the Plugins list when hide_branding is enabled.
	 *
	 * @param array $plugins All installed plugins.
	 * @return array
	 * @since 1.3.2
	 */
	public function filter_plugin_info( $plugins ) {
		$settings = $this->get_option();

		if ( empty( $settings['hide_branding'] ) ) {
			return $plugins;
		}

		$uag_key = 'ultimate-addons-for-gutenberg/ultimate-addons-for-gutenberg.php';
		$pro_key = 'spectra-pro/spectra-pro.php';

		// Spectra (UAGB) main plugin.
		if ( isset( $plugins[ $uag_key ] ) ) {
			if ( ! empty( $settings['plugin_name'] ) ) {
				$plugins[ $uag_key ]['Name']  = sanitize_text_field( $settings['plugin_name'] );
				$plugins[ $uag_key ]['Title'] = sanitize_text_field( $settings['plugin_name'] );
			}
			if ( ! empty( $settings['plugin_description'] ) ) {
				$plugins[ $uag_key ]['Description'] = sanitize_textarea_field( $settings['plugin_description'] );
			}
		}

		// Spectra Pro plugin.
		if ( isset( $plugins[ $pro_key ] ) ) {
			if ( ! empty( $settings['pro_plugin_name'] ) ) {
				$plugins[ $pro_key ]['Name']  = sanitize_text_field( $settings['pro_plugin_name'] );
				$plugins[ $pro_key ]['Title'] = sanitize_text_field( $settings['pro_plugin_name'] );
			}
			if ( ! empty( $settings['pro_plugin_description'] ) ) {
				$plugins[ $pro_key ]['Description'] = sanitize_textarea_field( $settings['pro_plugin_description'] );
			}
		}

		// Agency details applied to both plugins.
		foreach ( array( $uag_key, $pro_key ) as $key ) {
			if ( ! isset( $plugins[ $key ] ) ) {
				continue;
			}
			if ( ! empty( $settings['author_name'] ) ) {
				$author                        = sanitize_text_field( $settings['author_name'] );
				$plugins[ $key ]['Author']     = $author;
				$plugins[ $key ]['AuthorName'] = $author;
			}
			if ( ! empty( $settings['author_url'] ) ) {
				$plugins[ $key ]['AuthorURI'] = esc_url_raw( $settings['author_url'] );
				$plugins[ $key ]['PluginURI'] = esc_url_raw( $settings['author_url'] );
			}
			if ( ! empty( $settings['license_link'] ) ) {
				$plugins[ $key ]['PluginURI'] = esc_url_raw( $settings['license_link'] );
			}
		}

		return $plugins;
	}

	/**
	 * Override plugin details in the "View details" popup for white-labelled plugins.
	 *
	 * Intercepts the `plugins_api` call that powers the modal opened by clicking
	 * "View details" on the WP Plugins screen, and returns branded data instead of
	 * fetching from WordPress.org.
	 *
	 * @param false|\stdClass|\WP_Error $result The result object, or false to fetch from wp.org.
	 * @param string                    $action The type of information requested (e.g. 'plugin_information').
	 * @param object                    $args   Arguments for the request (includes `$args->slug`).
	 * @return false|\stdClass|\WP_Error
	 * @since 1.3.2
	 */
	public function filter_plugins_api( $result, $action, $args ) {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		$settings = $this->get_option();
		if ( empty( $settings['hide_branding'] ) ) {
			return $result;
		}

		$slug_map = array(
			'ultimate-addons-for-gutenberg' => 'free',
			'spectra-pro'                   => 'pro',
		);

		$slug = isset( $args->slug ) ? $args->slug : '';
		if ( ! isset( $slug_map[ $slug ] ) ) {
			return $result;
		}

		$is_pro      = 'pro' === $slug_map[ $slug ];
		$name        = $is_pro
			? ( ! empty( $settings['pro_plugin_name'] ) ? sanitize_text_field( $settings['pro_plugin_name'] ) : '' )
			: ( ! empty( $settings['plugin_name'] ) ? sanitize_text_field( $settings['plugin_name'] ) : '' );
		$description = $is_pro
			? ( ! empty( $settings['pro_plugin_description'] ) ? sanitize_textarea_field( $settings['pro_plugin_description'] ) : '' )
			: ( ! empty( $settings['plugin_description'] ) ? sanitize_textarea_field( $settings['plugin_description'] ) : '' );

		if ( empty( $name ) ) {
			return $result;
		}

		$data                    = new \stdClass();
		$data->name              = $name;
		$data->slug              = $slug;
		$data->short_description = $description;
		$data->sections          = array( 'description' => wpautop( $description ) );

		$author_name = ! empty( $settings['author_name'] ) ? sanitize_text_field( $settings['author_name'] ) : '';
		$author_url  = ! empty( $settings['author_url'] ) ? esc_url_raw( $settings['author_url'] ) : '';

		if ( $author_name ) {
			$data->author         = $author_url
				? '<a href="' . esc_url( $author_url ) . '">' . esc_html( $author_name ) . '</a>'
				: esc_html( $author_name );
			$data->author_profile = $author_url;
		}

		if ( ! $is_pro && ! empty( $settings['plugin_screenshot'] ) ) {
			$screenshot_url = esc_url( $settings['plugin_screenshot'] );

			// Banner: renders as CSS background-image in the "View details" modal header.
			$data->banners = array(
				'low'  => $screenshot_url,
				'high' => $screenshot_url,
			);

			// Screenshots tab: WP renders tabs by iterating $api->sections keys,
			// so the content must be HTML placed directly in sections['screenshots'].
			$data->sections['screenshots'] = '<ol><li><img src="' . esc_url( $screenshot_url ) . '" alt="" /></li></ol>';
		}

		return $data;
	}

	/**
	 * Replace Spectra branding in the One Onboarding activation popup.
	 *
	 * Hooks into `one_onboarding_localized_data` to substitute the product name
	 * and logo with the agency's branded values when white label is active.
	 *
	 * @param array $data Localized JS data for the One Onboarding script.
	 * @return array
	 * @since 1.3.2
	 */
	public function filter_onboarding_data( $data ) {
		$settings = $this->get_option();
		if ( empty( $settings['hide_branding'] ) ) {
			return $data;
		}

		if ( ! isset( $data['productId'] ) || 'spectra' !== $data['productId'] ) {
			return $data;
		}

		$name = ! empty( $settings['plugin_name'] ) ? sanitize_text_field( $settings['plugin_name'] ) : '';
		$icon = ! empty( $settings['plugin_icon'] ) ? esc_url( $settings['plugin_icon'] ) : '';

		if ( $name ) {
			$replaced = $this->recursive_str_replace( 'Spectra Legacy', $name, $data );
			if ( is_array( $replaced ) ) {
				$data = $replaced;
			}
		}

		if ( $icon ) {
			$data['logoUrl'] = $icon;
			$data['logoSvg'] = '';
		}

		return $data;
	}

	/**
	 * Replace the logo in the deactivation survey popup.
	 *
	 * @param array $surveys Array of survey config objects (each may have a 'popup_logo' key).
	 * @return array
	 * @since 1.3.2
	 */
	public function filter_deactivation_survey( $surveys ) {
		$settings = $this->get_option();
		if ( empty( $settings['plugin_icon'] ) ) {
			return $surveys;
		}
		$icon = esc_url( $settings['plugin_icon'] );
		foreach ( $surveys as &$survey ) {
			if ( isset( $survey['popup_logo'] ) ) {
				$survey['popup_logo'] = $icon;
			}
		}
		return $surveys;
	}

	/**
	 * Replace the Spectra logo in the NPS notice.
	 *
	 * @param string $logo Default logo URL.
	 * @return string
	 * @since 1.3.2
	 */
	public function filter_nps_logo( $logo ) {
		$settings = $this->get_option();
		if ( empty( $settings['plugin_icon'] ) ) {
			return $logo;
		}
		return esc_url( $settings['plugin_icon'] );
	}

	/**
	 * Recursively replace a string in all string values within a nested array.
	 *
	 * @param string $search  String to search for.
	 * @param string $replace Replacement string.
	 * @param mixed  $data    Array or string to process.
	 * @return mixed
	 * @since 1.3.2
	 */
	private function recursive_str_replace( $search, $replace, $data ) {
		if ( is_string( $data ) ) {
			return str_replace( $search, $replace, $data );
		}
		if ( is_array( $data ) ) {
			foreach ( $data as $key => $value ) {
				$data[ $key ] = $this->recursive_str_replace( $search, $replace, $value );
			}
		}
		return $data;
	}

	/**
	 * Return stored settings merged with defaults.
	 *
	 * @return array
	 * @since 1.3.2
	 */
	private function get_option() {
		return wp_parse_args(
			(array) get_option( self::OPTION_KEY, array() ),
			array(
				'plugin_name'            => '',
				'plugin_description'     => '',
				'plugin_screenshot'      => '',
				'author_name'            => '',
				'author_url'             => '',
				'license_link'           => '',
				'plugin_icon'            => '',
				'pro_plugin_name'        => '',
				'pro_plugin_description' => '',
				'hide_branding'          => false,
			)
		);
	}

	/**
	 * Sanitize raw POST input for white label fields.
	 *
	 * @param array $input Raw POST data.
	 * @return array
	 * @since 1.3.2
	 */
	private function sanitize_input( $input ) {
		return array(
			'plugin_name'            => isset( $input['plugin_name'] ) ? sanitize_text_field( $input['plugin_name'] ) : '',
			'plugin_description'     => isset( $input['plugin_description'] ) ? sanitize_textarea_field( $input['plugin_description'] ) : '',
			'plugin_screenshot'      => isset( $input['plugin_screenshot'] ) ? esc_url_raw( $input['plugin_screenshot'] ) : '',
			'author_name'            => isset( $input['author_name'] ) ? sanitize_text_field( $input['author_name'] ) : '',
			'author_url'             => isset( $input['author_url'] ) ? esc_url_raw( $input['author_url'] ) : '',
			'license_link'           => isset( $input['license_link'] ) ? esc_url_raw( $input['license_link'] ) : '',
			'plugin_icon'            => isset( $input['plugin_icon'] ) ? esc_url_raw( $input['plugin_icon'] ) : '',
			'pro_plugin_name'        => isset( $input['pro_plugin_name'] ) ? sanitize_text_field( $input['pro_plugin_name'] ) : '',
			'pro_plugin_description' => isset( $input['pro_plugin_description'] ) ? sanitize_textarea_field( $input['pro_plugin_description'] ) : '',
			'hide_branding'          => ! empty( $input['hide_branding'] ) && 'true' === $input['hide_branding'],
		);
	}
}
