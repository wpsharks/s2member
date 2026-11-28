<?php
// @codingStandardsIgnoreFile
/**
 * Enqueues/displays administrative notices.
 *
 * Copyright: © 2009-2011
 * {@link http://websharks-inc.com/ WebSharks, Inc.}
 * (coded in the USA)
 *
 * Released under the terms of the GNU General Public License.
 * You should have received a copy of the GNU General Public License,
 * along with this software. In the main directory, see: /licensing/
 * If not, see: {@link http://www.gnu.org/licenses/}.
 *
 * @package s2Member\Admin_Notices
 * @since 3.5
 */
if(!defined('WPINC')) // MUST have WordPress.
	exit('Do not access this file directly.');

if(!class_exists('c_ws_plugin__s2member_admin_notices'))
{
	/**
	 * Enqueues/displays administrative notices.
	 *
	 * @package s2Member\Admin_Notices
	 * @since 3.5
	 */
	class c_ws_plugin__s2member_admin_notices
	{
		/**
		 * Enqueues administrative notices.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 3.5
		 *
		 * @param string       $notice String value of actual notice *(i.e., the message)*.
		 * @param string|array $on_pages Optional. Defaults to any page. String or array of pages to display this notice on.
		 * @param bool         $error Optional. True if this notice is regarding an error. Defaults to false.
		 * @param int          $time Optional. Unix timestamp indicating when this notice will be displayed.
		 * @param bool         $dismiss Optional. If true, the notice will remain persistent, until dismissed. Defaults to false.
		 */
		public static function enqueue_admin_notice($notice = '', $on_pages = array(), $error = FALSE, $time = 0, $dismiss = FALSE)
		{
			foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
			do_action('ws_plugin__s2member_before_enqueue_admin_notice', get_defined_vars());
			unset($__refs, $__v); // Allow variables to be modified by reference.

			if($notice && is_string($notice))// Have a valid string.
			{
				$notices = (array)get_option('ws_plugin__s2member_notices');
				array_push($notices, array('notice' => $notice, 'on_pages' => $on_pages, 'error' => $error, 'time' => $time, 'dismiss' => $dismiss));

				foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
				do_action('ws_plugin__s2member_during_enqueue_admin_notice', get_defined_vars());
				unset($__refs, $__v); // Allow variables to be modified by reference.

				update_option('ws_plugin__s2member_notices', c_ws_plugin__s2member_utils_arrays::array_unique($notices));
			}
			do_action('ws_plugin__s2member_after_enqueue_admin_notice', get_defined_vars());
		}

		/**
		 * Displays an administrative notice.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 3.5
		 *
		 * @param string $notice String value of actual notice *(i.e., the message)*.
		 * @param bool   $error Optional. True if this notice is regarding an error. Defaults to false.
		 * @param bool   $dismiss Optional. If true, the notice will be displayed with a dismissal link. Defaults to false.
		 */
		public static function display_admin_notice($notice = '', $error = FALSE, $dismiss = FALSE)
		{
			foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
			do_action('ws_plugin__s2member_before_display_admin_notice', get_defined_vars());
			unset($__refs, $__v); // Allow variables to be modified by reference.

			if($dismiss) $dismissal_link = '<div style="float:right; margin:0 0 0 1em; font-weight:bold;">'.
				'[ <a href="'.esc_attr(add_query_arg('ws-plugin--s2member-dismiss-admin-notice', urlencode(md5($notice)), $_SERVER['REQUEST_URI'])).'">dismiss</a> ]'.
				'</div>';
			if($notice && is_string($notice) && $error)
			{
				if($dismiss && !empty($dismissal_link))
					$notice = $dismissal_link.$notice;
				echo '<div class="notice notice-error"><p>'.wp_kses_post($notice).'</p></div>';
			}
			else if($notice && is_string($notice))
			{
				if($dismiss && !empty($dismissal_link))
					$notice = $dismissal_link.$notice;
				echo '<div class="notice notice-info"><p>'.wp_kses_post($notice).'</p></div>';
			}
			do_action('ws_plugin__s2member_after_display_admin_notice', get_defined_vars());
		}

		/**
		 * Displays a branded s2Member administrative notice.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 260904.1923
		 *
		 * @param string $title Notice title.
		 * @param string $message Main notice message.
		 * @param bool $error Optional. True for an error notice; otherwise an informational notice.
		 * @param string $dismiss_url Optional explicit URL that dismisses the current notice incident.
		 */
		public static function display_branded_notice($title = '', $message = '', $error = FALSE, $dismiss_url = '')
		{
			$title = trim((string)$title);
			$message = trim((string)$message);
			$dismiss_url = trim((string)$dismiss_url);
			if(!$message)
				return;

			$_logo_url = $GLOBALS['WS_PLUGIN__']['s2member']['c']['dir_url'].'/src/images/logo-square-big.png';
			$_notice_class = ($error) ? 'notice notice-error' : 'notice notice-info'; //260910.0818 Use WordPress's standard error style for the immediate Red problem and the quieter informational style for the persistent Orange review notice.
			$_dismiss = (($dismiss_url !== '') ? '<a href="'.esc_url($dismiss_url).'" title="Dismiss this incident" style="position:absolute; top:8px; right:10px; text-decoration:none;">Dismiss</a>' : ''); //260910.0709 The caller owns the nonce-protected incident URL so dismissal follows incident identity, not mutable notice text.

			//260909.2021 Keep incident dismissal explicit so changing notice text cannot accidentally make a persistent problem look like a new one.
			echo '<div class="'.esc_attr($_notice_class).'" style="position:relative; margin:0 0 15px 2px !important; padding:8px '.(($dismiss_url !== '') ? '60px' : '8px').' 8px 8px !important;">'.$_dismiss.'<table cellspacing="0" cellpadding="0"><tr><td style="vertical-align:top; padding:0 10px 0 0;"><img src="'.esc_url($_logo_url).'" alt="" width="40" height="40" style="border:0;" /></td><td style="vertical-align:top;">'.(($title !== '') ? '<strong>'.esc_html($title).'</strong><br />' : '').wp_kses_post($message).'</td></tr></table></div>';
		}

		/**
		 * Warns administrators when Pro is too old to contain the current Pro updater behavior.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 260917.0425
		 *
		 * @attaches-to `add_action('admin_notices');`
		 * @attaches-to `add_action('user_admin_notices');`
		 * @attaches-to `add_action('network_admin_notices');`
		 */
		public static function outdated_pro_notice()
		{
			if(!current_user_can('update_plugins') || !defined('WS_PLUGIN__S2MEMBER_PRO_VERSION') || !defined('WS_PLUGIN__S2MEMBER_VERSION'))
				return;

			//260917.0425 v260913 introduced the current background Pro updater flow; Framework owns this fallback warning only for older Pro releases.
			$_current_updater_version = '260913';
			if(version_compare(WS_PLUGIN__S2MEMBER_PRO_VERSION, $_current_updater_version, '>=') || !version_compare(WS_PLUGIN__S2MEMBER_PRO_VERSION, WS_PLUGIN__S2MEMBER_VERSION, '<'))
				return;

			$_account_url = 'https://s2member.com/account/';
			//260917.2113 s2Member versions begin with yymmdd; show the installed Pro version's approximate age so administrators can immediately see how far behind it is.
			$_pro_release_age = '';
			if(preg_match('/^(\d{2})(\d{2})(\d{2})/', WS_PLUGIN__S2MEMBER_PRO_VERSION, $_pro_version_parts))
			{
				$_pro_release_timestamp = mktime(0, 0, 0, (int) $_pro_version_parts[2], (int) $_pro_version_parts[3], 2000 + (int) $_pro_version_parts[1]);
				if($_pro_release_timestamp)
					$_pro_release_age = human_time_diff($_pro_release_timestamp, current_time('timestamp'));
			}

			//260917.1937 Keep this urgent notice compact and skimmable: short paragraphs, prominent version age/security risk, and a clearly separated update action.
			$_message = '<p style="line-height:1.3em; margin:.3em 0;"><strong>Your s2Member Pro v'.esc_html(WS_PLUGIN__S2MEMBER_PRO_VERSION).($_pro_release_age ? ' is '.esc_html($_pro_release_age).' old and' : '').' is missing important security fixes</strong>.</p>';
			$_message .= '<p style="line-height:1.3em; margin:.3em 0;"><em>Please install the latest ZIP from WP Admin &gt; Plugins &gt; Add Plugin &gt; Upload Plugin.</em></p>';
			$_update_button = '<a class="button button-primary" style="margin-top:.3em; background:darkred; border-color:darkred;" href="'.esc_url($_account_url).'" target="_blank" rel="external noopener">Download the Latest s2Member Pro Now</a>';

			//260917.1937 Keep this Framework-owned warning persistent and red; include the action in the message instead of the helper's review slot so no extra <br> is inserted before it.
			c_ws_plugin__s2member_admin_notices::display_security_notice($_message.$_update_button, '', array(), '', 'notice-error');
		}

		/**
		 * Displays a branded s2Member security notice.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 260813
		 *
		 * @param string $message Main notice message.
		 * @param string $review Review prompt shown above the items.
		 * @param array $items Notice items, with safe HTML allowed.
		 * @param string $dismiss_url Optional dismissal URL.
		 * @param string $notice_class Optional WordPress notice severity class.
		 */
		public static function display_security_notice($message = '', $review = '', $items = array(), $dismiss_url = '', $notice_class = 'notice-warning')
		{
			$message = trim((string)$message);
			$review = trim((string)$review);
			$items = (array)$items;
			if(!$message)
				return;

			//260917.0513 Preserve the existing warning style by default, while allowing especially urgent security notices to use WordPress's stronger error styling.
			$_notice_class = (($notice_class === 'notice-error') ? 'notice notice-error' : 'notice notice-warning');

			$_items = array();
			foreach($items as $_item)
				if(is_string($_item) && trim($_item) !== '')
					$_items[] = '<em>&bull;&nbsp; '.wp_kses_post($_item).'</em>';

			$_logo_url = $GLOBALS['WS_PLUGIN__']['s2member']['c']['dir_url'].'/src/images/logo-square-big.png';
			$_dismiss = (($dismiss_url !== '') ? '<a href="'.esc_url($dismiss_url).'" title="Dismiss until detected again" style="position:absolute; top:8px; right:10px; text-decoration:none;">Dismiss</a>' : '');

			//260917.1937 Give urgent red security notices a stronger heading without changing the existing presentation of normal yellow security notices.
			$_title = (($notice_class === 'notice-error') ? '<h2 style="margin:0 0 .3em; color:darkred;">s2Member Security Notice</h2>' : '<strong>s2Member Security Notice</strong><br />');
			echo '<div class="'.esc_attr($_notice_class).'" style="position:relative; margin:0 0 15px 2px !important; padding:8px 60px 8px 8px !important;">'.$_dismiss.'<table cellspacing="0" cellpadding="0"><tr><td style="vertical-align:top; padding:0 10px 0 0;"><img src="'.esc_url($_logo_url).'" alt="" width="40" height="40" style="border:0;" /></td><td style="vertical-align:top;">'.$_title.wp_kses_post($message).(($review !== '') ? '<br />'.wp_kses_post($review) : '').(($_items) ? '<br />'.implode('<br />', $_items) : '').'</td></tr></table></div>';
		}


		/**
		 * Warn only after a real authenticated legacy HTTP proxy credential was accepted.
		 * This is the soft migration stage: delivery still succeeds until explicitly retired.
		 *
		 * @since 261117.2250
		 */
		public static function legacy_proxy_migration_notice()
		{
			if(!current_user_can('manage_options') || (is_multisite() && !is_super_admin()))
				return;

			//261128.1753 An explicit Allow or Block choice means the administrator has reviewed this migration notice; only the undecided default policy should warn.
			$saved_options = get_option('ws_plugin__s2member_options', array());
			$legacy_policy = (is_array($saved_options) && isset($saved_options['paypal_proxy_legacy_policy'])) ? (string)$saved_options['paypal_proxy_legacy_policy'] : 'default';
			if($legacy_policy === 'allow' || $legacy_policy === 'block')
				return;

			//261128.1753 PayPal options are saved after admin notices render, so also honor an explicit valid choice on the current save request.
			if(!empty($_POST['ws_plugin__s2member_options_save']) && is_string($_POST['ws_plugin__s2member_options_save'])
			   && wp_verify_nonce($_POST['ws_plugin__s2member_options_save'], 'ws-plugin--s2member-options-save')
			   && isset($_POST['ws_plugin__s2member_paypal_proxy_legacy_policy']) && is_string($_POST['ws_plugin__s2member_paypal_proxy_legacy_policy'])
			   && in_array(trim(wp_unslash($_POST['ws_plugin__s2member_paypal_proxy_legacy_policy'])), array('allow', 'block'), true))
				return;

			//261117.2250 Only a previously authenticated legacy request records this value; do not alarm every site on activation.
			$last = get_option('ws_plugin__s2member_paypal_proxy_legacy_last_used', FALSE);
			if(!is_numeric($last) || (int)$last < 1)
				return;
			$ack = get_option('ws_plugin__s2member_paypal_proxy_legacy_notice_ack', 0);
			if(is_numeric($ack) && (int)$ack >= (int)$last)
				return;
			//261117.2250 A retired credential can no longer produce new accepted requests. Historical observations remain preserved.
			if(!c_ws_plugin__s2member_paypal_utilities::paypal_proxy_legacy_key_not_retired())
				return;
			$dismiss = wp_nonce_url(add_query_arg('s2member-dismiss-legacy-proxy-notice', '1', admin_url()), 's2member-dismiss-legacy-proxy-notice');
			$message = 's2Member received a notification using the deprecated <strong>IPN proxy key</strong>.';
			//261120.1425 Link straight to the relevant setting; the detailed request history and developer guidance belong on that screen, not in the notice.
			$details = '<em>Please see: <a href="'.esc_url(admin_url('admin.php?page=ws-plugin--s2member-paypal-ops&s2member-legacy-proxy-review=1#s2member-legacy-proxy-section')).'">s2Member &gt; PayPal Options &gt; PayPal IPN Integration &gt; IPN w/ Proxy Key</a></em>';
			self::display_security_notice($message, $details, array(), $dismiss);
		}

		/**
		 * Dismiss a legacy-key incident, retaining the observation and future warning signal.
		 *
		 * @since 261117.2250
		 */
		public static function dismiss_legacy_proxy_migration_notice()
		{
			if(!is_admin() || !current_user_can('manage_options') || (is_multisite() && !is_super_admin())
			   || !isset($_GET['s2member-dismiss-legacy-proxy-notice']) || $_GET['s2member-dismiss-legacy-proxy-notice'] !== '1')
				return;
			check_admin_referer('s2member-dismiss-legacy-proxy-notice');
			$last = get_option('ws_plugin__s2member_paypal_proxy_legacy_last_used', FALSE);
			if(is_numeric($last) && (int)$last > 0)
				update_option('ws_plugin__s2member_paypal_proxy_legacy_notice_ack', (int)$last, FALSE);
			wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url());
			exit;
		}

		/**
		 * Warn when PayPal authoritative cutover setup has begun but its mandatory
		 * provider-reconciliation preflight is not yet valid. No authority is enabled here.
		 *
		 * @since 261117.2250
		 */
		public static function paypal_cutover_transition_notice()
		{
			if(!current_user_can('manage_options') || (is_multisite() && !is_super_admin()))
				return;
			$raw = get_option('s2m_paypal_authoritative_cutover_epoch', NULL);
			//261117.2250 Avoid generic notices for sites that have not started the separate PayPal cutover.
			if(in_array($raw, array(NULL, FALSE, 0, '0'), TRUE))
				return;
			$readiness = c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_payment_w_level::cutover_readiness();
			if(is_array($readiness) && !empty($readiness['preflight_recorded']))
				return;
			$link = admin_url('admin.php?page=ws-plugin--s2member-paypal-audit');
			$message = 'PayPal recurring authoritative cutover configuration was detected, but the required reconciliation preflight is not verified. Do not enable authoritative first-payment processing until the historical transactions are reconciled and the recorded epoch, merchant and provider evidence have been reviewed.';
			$details = 'Review the existing <a href="'.esc_url($link).'">PayPal Payment Audit</a> (direct authorized URL; no new menu item). Existing legacy payment processing is not disabled by this notice.';
			self::display_security_notice($message, $details);
		}

		/**
		 * Records a shortcode user field that is not approved for cross-user display.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 260813
		 *
		 * @param string $field User field ID.
		 * @param string $shortcode Shortcode name.
		 * @param int $post_id Post/Page ID.
		 */
		public static function shortcode_user_field_unapproved($field = '', $shortcode = '', $post_id = 0)
		{
			$field = trim((string)$field);
			$shortcode = trim((string)$shortcode);
			$post_id = (int)$post_id;
			if(!$field || !$shortcode)
				return;

			$_fields = (array)get_option('ws_plugin__s2member_shortcode_user_fields_transition_fields', array());
			$_entry_key = md5(strtolower($field)."\0".strtolower($shortcode)."\0".$post_id);

			//260813 Keep each detected shortcode location separate, while limiting stored warning data.
			if(!isset($_fields[$_entry_key]) && count($_fields) >= 40)
				return;
			$_old_fields = $_fields;
			$_fields[$_entry_key] = array('field' => $field, 'shortcode' => $shortcode, 'post_id' => $post_id);

			if($_fields !== $_old_fields)
				update_option('ws_plugin__s2member_shortcode_user_fields_transition_fields', $_fields, FALSE);
		}

		/**
		 * Dismisses the shortcode user-fields security notice until another affected shortcode is detected.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 260813
		 */
		public static function dismiss_shortcode_user_fields_notice()
		{
			if(!is_admin() || !current_user_can('create_users') || empty($_GET['s2member-dismiss-shortcode-user-fields-notice']))
				return;

			check_admin_referer('s2member-dismiss-shortcode-user-fields-notice');
			delete_option('ws_plugin__s2member_shortcode_user_fields_transition_fields');

			wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url());
			exit;
		}

		/**
		 * Displays the shared shortcode user-fields security notice.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 260813
		 */
		public static function shortcode_user_fields_notice()
		{
			if(!current_user_can('create_users'))
				return;

			$_fields = (array)get_option('ws_plugin__s2member_shortcode_user_fields_transition_fields', array());
			if(!$_fields)
				return;

			//260813 Use the submitted whitelist on save so the notice updates immediately.
			$_using_submitted_whitelist = !empty($_POST['ws_plugin__s2member_options_save']) && is_string($_POST['ws_plugin__s2member_options_save']) && wp_verify_nonce($_POST['ws_plugin__s2member_options_save'], 'ws-plugin--s2member-options-save') && isset($_POST['ws_plugin__s2member_sc_user_fields_whitelist']) && is_string($_POST['ws_plugin__s2member_sc_user_fields_whitelist']);
			$_field_whitelist = ($_using_submitted_whitelist) ? trim((string)wp_unslash($_POST['ws_plugin__s2member_sc_user_fields_whitelist'])) : trim((string)$GLOBALS['WS_PLUGIN__']['s2member']['o']['sc_user_fields_whitelist']);
			$_field_whitelist = ($_field_whitelist !== '') ? preg_split('/\s*,\s*/', strtolower($_field_whitelist), -1, PREG_SPLIT_NO_EMPTY) : array();
			$_field_whitelist = array_flip($_field_whitelist);
			foreach($_fields as $_key => $_details)
			{
				if(!is_array($_details) || empty($_details['field']) || empty($_details['shortcode']))
					unset($_fields[$_key]);
				else if(isset($_field_whitelist[strtolower($_details['field'])]))
					unset($_fields[$_key]);
			}

			if(!$_fields)
			{
				delete_option('ws_plugin__s2member_shortcode_user_fields_transition_fields');
				return;
			}
			update_option('ws_plugin__s2member_shortcode_user_fields_transition_fields', $_fields, FALSE);

			//260921.2025 Keep this notice compact by listing unique fields once and aggregating the pages where they were detected.
			$_field_names = $_post_links = array();
			foreach($_fields as $_details)
			{
				$_field_key = strtolower((string)$_details['field']);
				$_field_names[$_field_key] = (string)$_details['field'];

				$_post_id = (!empty($_details['post_id'])) ? (int)$_details['post_id'] : 0;
				if($_post_id > 0 && !isset($_post_links[$_post_id]) && ($_edit_link = get_edit_post_link($_post_id, '')))
				{
					$_post_title = get_the_title($_post_id);
					$_post_title = ($_post_title !== '') ? $_post_title : '(no title)';
					$_post_links[$_post_id] = '<a href="'.esc_url($_edit_link).'">'.esc_html($_post_title).'</a>';
				}
			}
			unset($_details, $_field_key, $_post_id, $_edit_link, $_post_title);

			$_settings_url = add_query_arg('s2member-open-panel', 'shortcode-user-fields-whitelist', admin_url('/admin.php?page=ws-plugin--s2member-gen-ops')).'#ws-plugin--s2member-shortcode-user-fields-whitelist';
			$_dismiss_url = wp_nonce_url(add_query_arg('s2member-dismiss-shortcode-user-fields-notice', '1', admin_url()), 's2member-dismiss-shortcode-user-fields-notice');
			$_field_is_singular = (count($_field_names) === 1);
			$_message = ($_field_is_singular ? 'The following user field needs' : 'The following user fields need').' to be whitelisted. See: <em><a href="'.esc_url($_settings_url).'">s2Member → General Options → Shortcode User Fields Whitelist</a></em>';
			$_review = '<span style="background:#ffebcd; padding:0 3px;"><em>'.esc_html(implode(', ', array_values($_field_names))).'</em></span>';
			if($_post_links)
			{
				$_post_links = array_values($_post_links);
				$_last_post_link = (count($_post_links) > 1) ? array_pop($_post_links) : '';
				$_used_on = $_last_post_link ? implode(', ', $_post_links).', and '.$_last_post_link : $_post_links[0];
				$_review .= '<br /><em>Used on: '.$_used_on.'.</em>';
			}
			c_ws_plugin__s2member_admin_notices::display_security_notice($_message, $_review, array(), $_dismiss_url);
		}

		/**
		 * Processes all administrative notices.
		 *
		 * @package s2Member\Admin_Notices
		 * @since 3.5
		 *
		 * @attaches-to ``add_action('admin_notices');``
		 * @attaches-to ``add_action('user_admin_notices');``
		 * @attaches-to ``add_action('network_admin_notices');``
		 * @todo Update to ``add_action('all_admin_notices');``.
		 */
		public static function admin_notices()
		{
			global $pagenow; // This holds the current page filename.

			do_action('ws_plugin__s2member_before_admin_notices', get_defined_vars());

			if(is_admin() && is_array($notices = get_option('ws_plugin__s2member_notices')) && !empty($notices))
			{
				$a = (is_blog_admin()) ? 'blog' : '';
				$a = (is_user_admin()) ? 'user' : $a;
				$a = (is_network_admin()) ? 'network' : $a;
				$a = (!$a) ? 'blog' : $a; // Default blog admin.

				foreach($notices as $i => $notice) // Check several things about each notice.
				{
					//250510 Fixed for PHP 8.1+: safely normalize on_pages before foreach
					$notice = (array)$notice;
					$notice['on_pages'] = empty($notice['on_pages']) ? array('*') : (array)$notice['on_pages'];
					foreach($notice['on_pages'] as $page)
					{
						if(!preg_match('/^(.+?)\:/', $page)) // NO prefix?
							$page = 'blog:'.ltrim($page, ':'); // `blog:`

						$adms = preg_split('/\|/', preg_replace('/\:(.*)$/i', '', $page));
						$page = preg_replace('/^([^\:]*)\:/i', '', $page);

						if(empty($adms) || in_array('*', $adms) || in_array($a, $adms))
							if(!$page || '*' === $page || $pagenow === $page || @$_GET['page'] === $page)
							{
								if(strtotime('now') >= (int)$notice['time']) // Time to show it?
								{
									foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
									do_action('ws_plugin__s2member_during_admin_notices_before_display', get_defined_vars());
									unset($__refs, $__v); // Allow variables to be modified by reference.

									if(!$notice['dismiss'] || (!empty($_GET['ws-plugin--s2member-dismiss-admin-notice']) && $_GET['ws-plugin--s2member-dismiss-admin-notice'] === md5($notice['notice'])))
										unset($notices[$i]); // Clear this administrative notice now?

									if(!$notice['dismiss'] || empty($_GET['ws-plugin--s2member-dismiss-admin-notice']) || $_GET['ws-plugin--s2member-dismiss-admin-notice'] !== md5($notice['notice']))
										c_ws_plugin__s2member_admin_notices::display_admin_notice($notice['notice'], $notice['error'], $notice['dismiss']);

									do_action('ws_plugin__s2member_during_admin_notices_after_display', get_defined_vars());
								}
								continue 2; // This notice processed; continue.
							}
					}
				}
				$notices = array_merge($notices); // Re-index array.

				foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
				do_action('ws_plugin__s2member_during_admin_notices', get_defined_vars());
				unset($__refs, $__v); // Allow variables to be modified by reference.

				update_option('ws_plugin__s2member_notices', $notices);
			}
			do_action('ws_plugin__s2member_after_admin_notices', get_defined_vars());
		}
	}
}
