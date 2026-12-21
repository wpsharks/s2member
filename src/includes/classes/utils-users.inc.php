<?php
// @codingStandardsIgnoreFile
/**
 * User utilities.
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
 * @package s2Member\Utilities
 * @since 3.5
 */
if(!defined('WPINC')) // MUST have WordPress.
	exit ('Do not access this file directly.');

if(!class_exists('c_ws_plugin__s2member_utils_users'))
{
	/**
	 * User utilities.
	 *
	 * @package s2Member\Utilities
	 * @since 3.5
	 */
	class c_ws_plugin__s2member_utils_users
	{
		/**
		 * Determines the total Users/Members in the database.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @return int Number of Users in the database, total.
		 */
		public static function users_in_database()
		{
			global $wpdb;
			/** @var wpdb $wpdb */

			$wpdb->query("SELECT SQL_CALC_FOUND_ROWS `".$wpdb->users."`.`ID` FROM `".$wpdb->users."`, `".$wpdb->usermeta."` WHERE `".$wpdb->users."`.`ID` = `".$wpdb->usermeta."`.`user_id` AND `".$wpdb->usermeta."`.`meta_key` = '".esc_sql($wpdb->prefix."capabilities")."' LIMIT 1");
			$users = (int)$wpdb->get_var("SELECT FOUND_ROWS()");

			return $users;
		}

		/**
		 * Obtains Custom String for an existing Member, referenced by a Subscr. or Transaction ID.
		 *
		 * A second lookup parameter can be provided as well *(optional)*.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param string $subscr_txn_baid_cid_id Either a Paid Subscr. ID, or a Paid Transaction ID.
		 * @param string $os0 Optional. A second lookup parameter, usually the `os0` value for PayPal integrations.
		 *
		 * @return string|bool The Custom String value on success, else false on failure.
		 */
		public static function get_user_custom_with($subscr_txn_baid_cid_id = '', $os0 = '')
		{
			global $wpdb;
			/** @var wpdb $wpdb */

			if($subscr_txn_baid_cid_id && $os0) // This case includes some additional routines that can use the ``$os0`` value.
			{
				if(($q = $wpdb->get_row("SELECT `user_id` FROM `".$wpdb->usermeta."` WHERE (`meta_key` = '".$wpdb->prefix."s2member_subscr_id' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_baid' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_cid' OR `meta_key` = '".$wpdb->prefix."s2member_first_payment_txn_id') AND (`meta_value` = '".esc_sql($subscr_txn_baid_cid_id)."' OR `meta_value` = '".esc_sql($os0)."') LIMIT 1"))
				   || ($q = $wpdb->get_row("SELECT `ID` AS `user_id` FROM `".$wpdb->users."` WHERE `ID` = '".esc_sql($os0)."' LIMIT 1"))
				) if(($custom = get_user_option('s2member_custom', $q->user_id)))
					return $custom;
			}
			else if($subscr_txn_baid_cid_id) // Otherwise, if all we have is a Subscr./Txn. ID value.
			{
				if(($q = $wpdb->get_row("SELECT `user_id` FROM `".$wpdb->usermeta."` WHERE (`meta_key` = '".$wpdb->prefix."s2member_subscr_id' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_baid' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_cid' OR `meta_key` = '".$wpdb->prefix."s2member_first_payment_txn_id') AND `meta_value` = '".esc_sql($subscr_txn_baid_cid_id)."' LIMIT 1")))
					if(($custom = get_user_option('s2member_custom', $q->user_id)))
						return $custom;
			}
			return FALSE; // Otherwise, return false.
		}

		/**
		 * Obtains the User ID for an existing Member, referenced by a Subscr. or Transaction ID.
		 *
		 * A second lookup parameter can be provided as well *(optional)*.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param string $subscr_txn_baid_cid_id Either a Paid Subscr. ID, or a Paid Transaction ID.
		 * @param string $os0 Optional. A second lookup parameter, usually the `os0` value for PayPal integrations.
		 *
		 * @return integer|bool A WordPress User ID on success, else false on failure.
		 */
		public static function get_user_id_with($subscr_txn_baid_cid_id = '', $os0 = '')
		{
			global $wpdb;
			/** @var wpdb $wpdb */

			if($subscr_txn_baid_cid_id && $os0) // This case includes some additional routines that can use the ``$os0`` value.
			{
				if(($q = $wpdb->get_row("SELECT `user_id` FROM `".$wpdb->usermeta."` WHERE (`meta_key` = '".$wpdb->prefix."s2member_subscr_id' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_baid' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_cid' OR `meta_key` = '".$wpdb->prefix."s2member_first_payment_txn_id') AND (`meta_value` = '".esc_sql($subscr_txn_baid_cid_id)."' OR `meta_value` = '".esc_sql($os0)."') LIMIT 1"))
				   || ($q = $wpdb->get_row("SELECT `ID` AS `user_id` FROM `".$wpdb->users."` WHERE `ID` = '".esc_sql($os0)."' LIMIT 1"))
				) return $q->user_id;
			}
			else if($subscr_txn_baid_cid_id) // Otherwise, if all we have is a Subscr./Txn. ID value.
			{
				if(($q = $wpdb->get_row("SELECT `user_id` FROM `".$wpdb->usermeta."` WHERE (`meta_key` = '".$wpdb->prefix."s2member_subscr_id' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_baid' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_cid' OR `meta_key` = '".$wpdb->prefix."s2member_first_payment_txn_id') AND `meta_value` = '".esc_sql($subscr_txn_baid_cid_id)."' LIMIT 1")))
					return $q->user_id;
			}
			return FALSE; // Otherwise, return false.
		}

		/**
		 * Obtains the Email Address for an existing Member, referenced by a Subscr. or Transaction ID.
		 *
		 * A second lookup parameter can be provided as well *(optional)*.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param string $subscr_txn_baid_cid_id Either a Paid Subscr. ID, or a Paid Transaction ID.
		 * @param string $os0 Optional. A second lookup parameter, usually the `os0` value for PayPal integrations.
		 *
		 * @return int|bool A User's Email Address on success, else false on failure.
		 */
		public static function get_user_email_with($subscr_txn_baid_cid_id = '', $os0 = '')
		{
			global $wpdb;
			/** @var wpdb $wpdb */

			if($subscr_txn_baid_cid_id && $os0) // This case includes some additional routines that can use the ``$os0`` value.
			{
				if(($q = $wpdb->get_row("SELECT `user_id` FROM `".$wpdb->usermeta."` WHERE (`meta_key` = '".$wpdb->prefix."s2member_subscr_id' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_baid' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_cid' OR `meta_key` = '".$wpdb->prefix."s2member_first_payment_txn_id') AND (`meta_value` = '".esc_sql($subscr_txn_baid_cid_id)."' OR `meta_value` = '".esc_sql($os0)."') LIMIT 1"))
				   || ($q = $wpdb->get_row("SELECT `ID` AS `user_id` FROM `".$wpdb->users."` WHERE `ID` = '".esc_sql($os0)."' LIMIT 1"))
				) if(is_object($user = new WP_User ($q->user_id)) && !empty($user->ID) && ($email = $user->user_email))
					return $email;
			}
			else if($subscr_txn_baid_cid_id) // Otherwise, if all we have is a Subscr./Txn. ID value.
			{
				if(($q = $wpdb->get_row("SELECT `user_id` FROM `".$wpdb->usermeta."` WHERE (`meta_key` = '".$wpdb->prefix."s2member_subscr_id' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_baid' OR `meta_key` = '".$wpdb->prefix."s2member_subscr_cid' OR `meta_key` = '".$wpdb->prefix."s2member_first_payment_txn_id') AND `meta_value` = '".esc_sql($subscr_txn_baid_cid_id)."' LIMIT 1")))
					if(is_object($user = new WP_User ($q->user_id)) && !empty($user->ID) && ($email = $user->user_email))
						return $email;
			}
			return FALSE; // Otherwise, return false.
		}

		/**
		 * Retrieves IPN Signup Vars & validates their Subscription ID.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param integer|string $user_id Optional. A numeric WordPress User ID.
		 *
		 * @param string         $subscr_txn_baid_cid_id Optional. Can be used instead of passing in a ``$user_id``.
		 *   If ``$subscr_txn_baid_cid_id`` is passed in, it has to match the one found inside the resulting IPN Signup Vars collected by this routine.
		 *   If neither of these parameters are passed in, the current User is assumed instead, obtained through ``wp_get_current_user()``.
		 *
		 * @return array|bool A User's IPN Signup Vars on success, else false on failure.
		 *   If no IPN Signup Vars is found for this user, a makeshift array may be returned if fallback behavior is enabled.
		 */
		public static function get_user_ipn_signup_vars($user_id = 0, $subscr_txn_baid_cid_id = '')
		{
			if($user_id || ($subscr_txn_baid_cid_id && ($user_id = c_ws_plugin__s2member_utils_users::get_user_id_with($subscr_txn_baid_cid_id)))
			   || (!$user_id && !$subscr_txn_baid_cid_id && is_object($user = wp_get_current_user()) && !empty($user->ID) && ($user_id = $user->ID))
			)
			{
				$_subscr_baid = get_user_option('s2member_subscr_baid', $user_id);
				$_subscr_cid  = get_user_option('s2member_subscr_cid', $user_id);
				$_subscr_id   = get_user_option('s2member_subscr_id', $user_id);

				if ($_subscr_id) {
					$ipn_signup_vars = get_user_option('s2member_ipn_signup_vars', $user_id);
					if (is_array($ipn_signup_vars)) {
						// If we have ipn_signup_vars, subscr_id should match.
						if (!empty($ipn_signup_vars['subscr_id']) && $ipn_signup_vars['subscr_id'] == $_subscr_id) {
							return $ipn_signup_vars;
						} else {
							return FALSE;
						}
					}
					//250426 Fall back to a makeshift ipn_signup_vars array.
					//!!! TO-DO: Gateway enrichment for missing term details (period1/period3) when signup vars are missing.
					//	PayPal Checkout subs: use REST Subscriptions API.
					//	Legacy PayPal recurring profiles: use legacy NVP/Payflow APIs.
					//	Do not guess term values in fallback vars (risk of incorrect EOT decisions).
					if (!empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['ipn_signup_vars_fallback'])) {
						$userdata = get_userdata((int)$user_id);
						$ipn_signup_vars = array(
							's2member_ipn_signup_vars_fallback' => '1', //260829.1709 Mark generated fallback vars explicitly so gateway-aware EOT logic can distinguish missing local signup metadata from malformed stored signup data.
							'subscr_cid'        => !empty($_subscr_cid) ? $_subscr_cid : '',
							'subscr_id'         => $_subscr_id,
							'custom'            => esc_html($_SERVER["HTTP_HOST"]),
							'period1'           => '',
							'period3'           => '',
							'payer_email'       => !empty($userdata->user_email) ? $userdata->user_email : 'USER EMAIL',
							'first_name'        => !empty($userdata->first_name) ? $userdata->first_name : 'FIRST NAME',
							'last_name'         => !empty($userdata->last_name) ? $userdata->last_name : 'LAST NAME',
							'option_name1'      => '',
							'option_selection1' => '',
							'option_name2'      => '',
							'option_selection2' => '',
							'item_name'         => 'FALLBACK IPN SIGNUP VARS',
							'item_number'       => (string) c_ws_plugin__s2member_user_access::user_access_level($userdata), //250916
						);
						return $ipn_signup_vars;
					}
				}
			}
			return FALSE; // Otherwise, return false.
		}

		/**
		 * Retrieves IPN Signup Var & validates their Subscription ID.
		 *
		 * The ``$user_id`` can be passed in directly; or a lookup can be performed with ``$subscr_id``.
		 *
		 * @package s2Member\Utilities
		 * @since 110912
		 *
		 * @param string     $var Required. The requested Signup Var.
		 * @param int|string $user_id Optional. A numeric WordPress User ID.
		 * @param string     $subscr_txn_baid_cid_id Optional. Can be used instead of passing in a ``$user_id``.
		 *   If ``$subscr_id`` is passed in, it has to match the one found inside the resulting IPN Signup Vars collected by this routine.
		 *   If neither of these parameters are passed in, the current User is assumed instead, obtained through ``wp_get_current_user()``.
		 *
		 * @return mixed|bool A User's IPN Signup Var on success, else false on failure.
		 */
		public static function get_user_ipn_signup_var($var = '', $user_id = 0, $subscr_txn_baid_cid_id = '')
		{
			if(!empty($var) && is_array($user_ipn_signup_vars = c_ws_plugin__s2member_utils_users::get_user_ipn_signup_vars($user_id, $subscr_txn_baid_cid_id)))
			{
				if(isset($user_ipn_signup_vars[$var]))
					return $user_ipn_signup_vars[$var];
			}
			return FALSE; // Otherwise, return false.
		}

		/**
		 * Obtains a User's Paid Subscr. ID *(if available)*; otherwise their WP User ID.
		 *
		 * If ``$user`` IS passed in, this function will return data from a specific ``$user``, or fail if not possible.
		 * If ``$user`` is NOT passed in, check the current User/Member.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param object $user Optional. A `WP_User` object.
		 *   In order to check the current User, you must call this function with no arguments/parameters.
		 *
		 * @return int|string|bool If possible, the User's Paid Subscr. ID, else their WordPress User ID, else false.
		 */
		public static function get_user_subscr_or_wp_id($user = NULL)
		{
			if((func_num_args() && (!is_object($user) || empty($user->ID)))
			   || (!func_num_args() && (!is_object($user = (is_user_logged_in()) ? wp_get_current_user() : FALSE) || empty($user->ID)))
			) return FALSE; // The ``$user`` was passed in but is NOT an object; or nobody is logged in.

			return ($subscr_id = get_user_option('s2member_subscr_id', $user->ID)) ? $subscr_id : $user->ID;
		}

		/**
		 * Determines whether or not a Username/Email is already in the database.
		 *
		 * Returns the WordPress User ID if they exist.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param string $user_login A User's Username.
		 * @param string $user_email A User's Email Address.
		 *
		 * @return int|bool If exists, a WordPress User ID, else false.
		 */
		public static function user_login_email_exists($user_login = '', $user_email = '')
		{
			global $wpdb;
			/** @var wpdb $wpdb */

			if($user_login && $user_email) // Only if we have both of these.
				if(($user_id = $wpdb->get_var("SELECT `ID` FROM `".$wpdb->users."` WHERE `user_login` LIKE '".esc_sql(c_ws_plugin__s2member_utils_strings::like_escape($user_login))."' AND `user_email` LIKE '".esc_sql(c_ws_plugin__s2member_utils_strings::like_escape($user_email))."' LIMIT 1")))
					return $user_id; // Return the associated WordPress ID.

			return FALSE; // Otherwise, return false.
		}

		/**
		 * Determines whether or not a Username/Email is already in the database for this Blog.
		 *
		 * Returns the WordPress User ID if they exist.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param string     $user_login A User's Username.
		 * @param string     $user_email A User's Email Address.
		 * @param int|string $blog_id A numeric WordPress Blog ID.
		 *
		 * @return int|bool If exists *(but not on Blog)*, a WordPress User ID, else false.
		 */
		public static function ms_user_login_email_exists_but_not_on_blog($user_login = '', $user_email = '', $blog_id = 0)
		{
			if($user_login && $user_email) // Only if we have both of these.
				if(is_multisite() && ($user_id = c_ws_plugin__s2member_utils_users::user_login_email_exists($user_login, $user_email)) && !is_user_member_of_blog($user_id, $blog_id))
					return $user_id;

			return FALSE; // Otherwise, return false.
		}

		/**
		 * Determines whether or not a Username/Email is already in the database for this Blog.
		 *
		 * This is an alias for: `c_ws_plugin__s2member_utils_users::ms_user_login_email_exists_but_not_on_blog()`.
		 *
		 * Returns the WordPress User ID if they exist.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param string     $user_login A User's Username.
		 * @param string     $user_email A User's Email Address.
		 * @param int|string $blog_id A numeric WordPress Blog ID.
		 *
		 * @return int|bool If exists *(but not on Blog)*, a WordPress User ID, else false.
		 */
		public static function ms_user_login_email_can_join_blog($user_login = '', $user_email = '', $blog_id = 0)
		{
			return c_ws_plugin__s2member_utils_users::ms_user_login_email_exists_but_not_on_blog($user_login, $user_email, $blog_id);
		}

		/**
		 * Retrieves a field value. Also supports Custom Fields.
		 *
		 * @package s2Member\Utilities
		 * @since 3.5
		 *
		 * @param string     $field_id Required. A unique Custom Registration/Profile Field ID, that you configured with s2Member.
		 *   Or, this could be set to any property that exists on the WP_User object for a particular User;
		 *   ( i.e., `id`, `ID`, `user_login`, `user_email`, `first_name`, `last_name`, `display_name`, `ip`, `IP`,
		 *   `s2member_registration_ip`, `s2member_custom`, `s2member_subscr_id`, `s2member_subscr_or_wp_id`,
		 *   `s2member_subscr_gateway`, `s2member_custom_fields`, `s2member_file_download_access_[log|arc]`,
		 *   `s2member_auto_eot_time`, `s2member_last_payment_time`, `s2member_paid_registration_times`,
		 *   `s2member_access_role`, `s2member_access_level`, `s2member_access_label`,
		 *   `s2member_access_ccaps`, etc, etc. ).
		 * @param int|string $user_id Optional. Defaults to the current User's ID.
		 * @param array $args Any additional behavioral args. Since v150717.
		 *
		 * @return mixed The value of the requested field, or false if the field does not exist.
		 */
		public static function get_user_field($field_id = '', $user_id = 0, $args = array())
		{
			global $wpdb; /** @var wpdb $wpdb Reference for IDEs. */

			$current_user = wp_get_current_user(); // Current user.

			if(is_object($user = $user_id ? new WP_User($user_id) : $current_user)
				&& !empty($user->ID) && ($user_id = $user->ID))
			{
				$args = (array)$args; // Force array.

				if(isset($user->{$field_id}))
					return $user->{$field_id};

				else if(isset($user->data->{$field_id}))
					return $user->data->{$field_id};

				else if(isset($user->{$wpdb->prefix.$field_id}))
					return $user->{$wpdb->prefix.$field_id};

				else if(isset($user->data->{$wpdb->prefix.$field_id}))
					return $user->data->{$wpdb->prefix.$field_id};

				else if(strcasecmp($field_id, 'full_name') === 0)
					return trim($user->first_name.' '.$user->last_name);

				else if(preg_match('/^(?:email|user_email)$/i', $field_id))
					return $user->user_email;

				else if(preg_match('/^(?:login|user_login)$/i', $field_id))
					return $user->user_login;

				else if(preg_match('/^(?:s2member_)?registration_time$/i', $field_id))
					return $user->user_registered;

				else if(strcasecmp($field_id, 's2member_access_role') === 0)
					return c_ws_plugin__s2member_user_access::user_access_role($user);

				else if(strcasecmp($field_id, 's2member_access_level') === 0)
					return c_ws_plugin__s2member_user_access::user_access_level($user);

				else if(strcasecmp($field_id, 's2member_access_label') === 0)
					return c_ws_plugin__s2member_user_access::user_access_label($user);

				else if(strcasecmp($field_id, 's2member_access_ccaps') === 0)
					return c_ws_plugin__s2member_user_access::user_access_ccaps($user);

				else if(strcasecmp($field_id, 'ip') === 0 && !empty($current_user->ID) && $current_user->ID === $user_id)
					return c_ws_plugin__s2member_utils_ip::current(); // Current IP address.

				else if(strcasecmp($field_id, 's2member_registration_ip') === 0 || strcasecmp($field_id, 'reg_ip') === 0 || strcasecmp($field_id, 'ip') === 0)
					return get_user_option('s2member_registration_ip', $user_id);

				else if(strcasecmp($field_id, 's2member_subscr_or_wp_id') === 0)
					return ($subscr_id = get_user_option('s2member_subscr_id', $user_id)) ? $subscr_id : $user_id;

				else if(strcasecmp($field_id, 'avatar') === 0) // Avatar with a specific size?
					return get_avatar($user_id, !empty($args['size']) ? $args['size'] : 96);

				else if(is_array($fields = get_user_option('s2member_custom_fields', $user_id)))
					{
						$field_var = preg_replace('/[^a-z0-9]/i', '_', strtolower($field_id));
						if(isset($fields[$field_var])) return $fields[$field_var];
					}
			}
			return FALSE; // Otherwise, return false.
		}

		/**
		 * Latest confirmed access-through time of the member's currently associated subscription, before grace time.
		 * @since 261206.0752
		 */
		public static function get_user_subscr_access_through($user_id, $gateway, $subscr_id)
		{
			if(!$user_id || !$gateway || !$subscr_id || (string)get_user_option('s2member_subscr_gateway', $user_id) !== (string)$gateway
			   || (string)get_user_option('s2member_subscr_id', $user_id) !== (string)$subscr_id)
				return 0;
			$data = get_user_option('s2member_subscr_access_through', $user_id);
			if(!is_array($data) || empty($data[$gateway][$subscr_id]) || !is_array($data[$gateway][$subscr_id]))
				return 0;

			$time = 0;
			foreach($data[$gateway][$subscr_id] as $through => $reference_id)
				if(is_int($through) && $through > $time && is_string($reference_id) && $reference_id !== '')
					$time = $through;
			return $time;
		}

		/**
		 * Append a gateway-verified subscription access period. The caller must verify the provider and payment before calling this method.
		 * @since 261206.0752
		 */
		public static function record_user_subscr_access_through($user_id, $gateway, $subscr_id, $access_through_time, $reference_id)
		{
			$user_id = (int)$user_id;
			if(!$user_id || !is_string($gateway) || !$gateway || !is_string($subscr_id) || !$subscr_id
			   || !is_int($access_through_time) || $access_through_time <= 0 || !is_string($reference_id) || $reference_id === '')
				return FALSE;

			//261206.0752 A user option is one serialized value. Serialize writers for the entire user, not just a subscription, so overlapping notifications cannot lose another entry.
			$resource = 'subscr-access-through/'.$user_id;
			$owner = c_ws_plugin__s2member_database::lock_acquire($resource, 30);
			if(!is_string($owner))
				return FALSE;
			try
			{
				wp_cache_delete($user_id, 'user_meta');
				if((string)get_user_option('s2member_subscr_gateway', $user_id) !== $gateway || (string)get_user_option('s2member_subscr_id', $user_id) !== $subscr_id)
					return FALSE;
				$data = get_user_option('s2member_subscr_access_through', $user_id);
				if($data === FALSE || $data === '') $data = array();
				if(!is_array($data) || (isset($data[$gateway]) && !is_array($data[$gateway]))
				   || (isset($data[$gateway][$subscr_id]) && !is_array($data[$gateway][$subscr_id])))
					return FALSE;
				//261206.0752 Keep the first reference for the same covered timestamp; repeated and out-of-order deliveries are harmless.
				if(isset($data[$gateway][$subscr_id][$access_through_time]))
					return is_string($data[$gateway][$subscr_id][$access_through_time]) && $data[$gateway][$subscr_id][$access_through_time] !== '';
				$data[$gateway][$subscr_id][$access_through_time] = $reference_id;
				if(c_ws_plugin__s2member_database::lock_is_owned($resource, $owner) !== TRUE)
					return FALSE;
				return (bool)update_user_option($user_id, 's2member_subscr_access_through', $data);
			}
			finally
			{
				c_ws_plugin__s2member_database::lock_release($resource, $owner);
			}
		}

		/**
		 * Confirm a verified Stripe notification still refers to the member's current subscription.
		 * @since 261206.0755
		 */
		public static function stripe_notification_access_through($user_id, $paypal)
		{
			if(empty($paypal['proxy_verified']) || $paypal['proxy_verified'] !== 'stripe' || empty($paypal['subscr_id']) || empty($paypal['subscr_cid'])
			   || (string)get_user_option('s2member_subscr_cid', $user_id) !== (string)$paypal['subscr_cid'])
				return 0;
			return self::get_user_subscr_access_through($user_id, 'stripe', (string)$paypal['subscr_id']);
		}

		/**
		 * Return the provisional finite-collection EOT only for a verified notification of this exact subscription.
		 * @since 261206.1240
		 */
		public static function stripe_notification_finite_eot($user_id, $paypal)
		{
			if(empty($paypal['proxy_verified']) || $paypal['proxy_verified'] !== 'stripe' || empty($paypal['subscr_id']) || empty($paypal['subscr_cid'])
			   || (string)get_user_option('s2member_subscr_gateway', $user_id) !== 'stripe'
			   || (string)get_user_option('s2member_subscr_id', $user_id) !== (string)$paypal['subscr_id']
			   || (string)get_user_option('s2member_subscr_cid', $user_id) !== (string)$paypal['subscr_cid']) return 0;
			$time = (int)get_user_option('s2member_auto_eot_time', $user_id);
			$details = get_user_option('s2member_auto_eot_details', $user_id);
			//261206.1240 A manual EOT (including a changed timestamp) must retain the existing precedence over gateway notifications.
			return $time > 0 && is_array($details) && isset($details['time'], $details['source'], $details['subscr_id'])
			       && (int)$details['time'] === $time && $details['source'] === 'stripe_finite_collection'
			       && $details['subscr_id'] === (string)$paypal['subscr_id'] ? $time : 0;
		}

		/**
		 * Interpret Stripe's subscription billing dates without modifying the subscription or membership.
		 * Supports legacy and item-level billing periods, for s2Member's single-plan subscriptions.
		 *
		 * @since 261205
		 * @param object $subscription Stripe subscription.
		 * @param int $now Current timestamp.
		 * @param int $grace_time Configured EOT grace period in seconds.
		 * @param string $favor fixed or next.
		 * @return array EOT/next-payment information.
		 */
		public static function stripe_subscription_eot($subscription, $now, $grace_time, $favor = 'fixed', $subscr_access_through = 0)
		{
			$unknown = array('type' => '', 'time' => 0, 'tense' => '', 'debug' => 'Unable to determine the Stripe subscription billing date.');
			$result = function($type, $time, $debug) use($now) {
				return array('type' => $type, 'time' => $time, 'tense' => $time <= $now ? 'past' : 'future', 'debug' => $debug);
			};
			if(!is_object($subscription) || empty($subscription->id)) return $unknown;
			//261206.0920 An ended subscription can retain prepaid access after Stripe stopped billing. A live subscription's coverage is not a fixed EOT or its next billing date.
			if($subscr_access_through > 0 && (!empty($subscription->ended_at) || (isset($subscription->status) && $subscription->status === 'canceled')))
				return $result('fixed', (int)$subscr_access_through + $grace_time, 'Confirmed Stripe subscription access-through + grace time.');
			if(!empty($subscription->ended_at))
				return $result('fixed', (int)$subscription->ended_at + $grace_time, 'The Stripe API says this subscription ended on this date + grace time.');

			//261205.0637 Basil removed top-level billing periods. Prefer the actual single item's dates; never guess across multiple items or a partial list.
			$item = NULL;
			if(isset($subscription->items))
			{
				if(!isset($subscription->items->data) || count($subscription->items->data) !== 1 || !empty($subscription->items->has_more)) return $unknown;
				$item = $subscription->items->data[0];
			}
			$end = !empty($item->current_period_end) ? (int)$item->current_period_end : (!empty($subscription->current_period_end) ? (int)$subscription->current_period_end : 0);
			if($end <= 0) return $unknown;
			$status = isset($subscription->status) ? (string)$subscription->status : '';
			if(in_array($status, array('canceled', 'unpaid'), TRUE) || !empty($subscription->cancel_at_period_end))
				return $result('fixed', (!empty($subscription->cancel_at) ? (int)$subscription->cancel_at : $end) + $grace_time, 'The Stripe API says this subscription is ending on this date + grace time.');
			if(!in_array($status, array('active', 'trialing', 'past_due'), TRUE)) return $unknown;
			$next = $end + 1; // Preserve the historical next-payment convention.
			$plan = !empty($item->plan) ? $item->plan : (!empty($subscription->plan) ? $subscription->plan : NULL);
			$price = !empty($item->price) ? $item->price : NULL;
			$metadata = isset($plan->metadata->recurring, $plan->metadata->recurring_times) ? $plan->metadata : (isset($price->metadata) ? $price->metadata : NULL);
			$final = !empty($subscription->cancel_at) ? (int)$subscription->cancel_at : 0;
			if(isset($metadata->recurring, $metadata->recurring_times))
			{
				$recurring = filter_var($metadata->recurring, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
				if($recurring === NULL || !is_numeric($metadata->recurring_times)) return $unknown;
				$cycles = !$recurring ? 1 : (int)$metadata->recurring_times;
				if($cycles > 0 && !$final)
				{
					//261205.0637 Actual trial end/anchor takes precedence over the plan's default trial duration.
					$start = !empty($subscription->trial_end) ? (int)$subscription->trial_end : (!empty($subscription->billing_cycle_anchor) ? (int)$subscription->billing_cycle_anchor : 0);
					if(!$start)
					{
						$start = !empty($subscription->start_date) ? (int)$subscription->start_date : (!empty($subscription->start) ? (int)$subscription->start : 0);
						if($start && !empty($plan->trial_period_days)) $start += (int)$plan->trial_period_days * 86400;
					}
					$interval = !empty($price->recurring->interval) ? $price->recurring->interval : (isset($plan->interval) ? $plan->interval : '');
					$count = !empty($price->recurring->interval_count) ? (int)$price->recurring->interval_count : (isset($plan->interval_count) ? (int)$plan->interval_count : 0);
					if($start <= 0 || $count <= 0 || !in_array($interval, array('day', 'week', 'month', 'year'), TRUE)) return $unknown;
					$periods = $count * $cycles;
					if($interval === 'day' || $interval === 'week') $final = $start + $periods * ($interval === 'day' ? 86400 : 604800);
					else
					{
						$date = new DateTimeImmutable('@'.$start);
						$month = $date->setDate((int)$date->format('Y'), (int)$date->format('n'), 1)->add(new DateInterval('P'.$periods.($interval === 'month' ? 'M' : 'Y')));
						$final = $month->setDate((int)$month->format('Y'), (int)$month->format('n'), min((int)$date->format('j'), (int)$month->format('t')))->getTimestamp();
					}
					// A provider period extending past the predicted final period indicates an altered schedule; do not invent a fixed EOT.
					if($final < $end) return $unknown;
				}
			}
			if($final && ($favor !== 'next' || $next >= $final))
				return $result('fixed', $final + $grace_time, 'Estimated final Stripe billing period end + grace time.');
			if($next > $now) return $result('next', $next, 'The Stripe API says this is the next payment time.');
			return $unknown;
		}

		//261220.2131 Recover the last confirmed paid term even after PayPal has marked a Classic profile cancelled.
		// The caller adds grace once. Do not infer a period from missing billing terms.
		private static function paypal_last_paid_term_end($profile, $now)
		{
			if(empty($profile['LASTPAYMENTDATE']) || empty($profile['BILLINGPERIOD']) || empty($profile['BILLINGFREQUENCY'])
				|| (isset($profile['LASTPAYMENTAMT']) && (!is_numeric($profile['LASTPAYMENTAMT']) || (float)$profile['LASTPAYMENTAMT'] <= 0))
				|| (isset($profile['OUTSTANDINGBALANCE']) && (!is_numeric($profile['OUTSTANDINGBALANCE']) || (float)$profile['OUTSTANDINGBALANCE'] > 0)))
				return 0;

			$unit = strtolower((string)$profile['BILLINGPERIOD']);
			$limits = array('day' => 365, 'week' => 52, 'month' => 12, 'year' => 1);
			$count = (int)$profile['BILLINGFREQUENCY'];
			if(!isset($limits[$unit]) || $count < 1 || $count > $limits[$unit] || (string)$count !== (string)$profile['BILLINGFREQUENCY'])
				return 0;

			$last = (string)$profile['LASTPAYMENTDATE'];
			if(!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\dZ)?$/D', $last, $parts)
				|| !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]))
				return 0;
			$start = strtotime(strlen($last) === 10 ? $last.' UTC' : $last);
			if(!$start || $start > $now) return 0;

			//261217.0553 Clamp Jan 31 and Feb 29 to the last day of the target month instead of rolling into the following month.
			if($unit === 'day' || $unit === 'week')
				$end = $start + $count * ($unit === 'week' ? 7 : 1) * 86400;
			else
			{
				$date = new DateTimeImmutable('@'.$start);
				$month = $date->setDate((int)$date->format('Y'), (int)$date->format('n'), 1)->add(new DateInterval('P'.$count.($unit === 'year' ? 'Y' : 'M')));
				$end = $month->setDate((int)$month->format('Y'), (int)$month->format('n'), min((int)$date->format('j'), (int)$month->format('t')))->getTimestamp();
			}

			//261217.0553 A late payment must not extend access beyond an earlier scheduled boundary.
			//261220.2256 Invalid next-billing dates cannot erase a confirmed paid interval.
			if(!empty($profile['NEXTBILLINGDATE']) && ($next_billing = strtotime($profile['NEXTBILLINGDATE'])) !== FALSE)
				{
					if($next_billing <= $start) return 0; // Conflicting profile dates are not reliable evidence.
					$end = min($end, $next_billing);
				}
			return $end;
		}

		/**
		 * Auto EOT time, else NPR (next payment time).
		 *
		 * @package s2Member\Utilities
		 * @since 150713
		 *
		 * @param int|string $user_id Optional. Defaults to the current User's ID.
		 * @param bool $check_gateway Defaults to a true value. If this is false, it is only possible to return a fixed EOT time.
		 * 	In other words, if this is false and there is no EOT time, empty values will be returned. Be careful with this, because not checking
		 * 	the payment gateway can result in an inaccurate return value. Only set to false if you want to limit the check to a fixed hard-coded EOT time.
		 * @param string $favor Defaults to a value of `fixed`; i.e., if a fixed EOT time is available, that is returned in favor of a next payment time.
		 * 	You can set this to `next` if you'd like to favor a next payment time (when applicable) instead of returning a fixed EOT time.
		 *
		 * @param string $paypal_cancel_id 261217.0553 Only for cancellation of the current PayPal profile. May return
		 *   a paid_through boundary without grace when no further charge is scheduled.
		 *
		 * @return array An associative array of EOT details; with the following elements.
		 *
		 * - `type` One of `fixed` (a fixed EOT time), `next` (next payment time; i.e., an ongoing recurring subscription); or an empty string if there is no EOT for the user.
		 * - `time` The timestamp (UTC time) that represents the EOT (End Of Term); else `0` if there is no EOT time.
		 * - `tense` If time is now (or earlier) this will be `past`. If time is in the future, this will be `future`. If there is no time, this is an empty string.
		 * - `debug` A string of details that explain to a developer what was returned. For debugging only.
		 */
		public static function get_user_eot($user_id = 0, $check_gateway = TRUE, $favor = 'fixed', $paypal_cancel_id = '')
		{
			if(!($user_id = (int)$user_id)) // Empty user ID in this call?
				$user_id = get_current_user_id(); // Assume current user.

			if(!$favor || !in_array($favor, array('fixed', 'next'), TRUE))
				$favor = 'fixed'; // Default behavior.

			$now            = time(); // Current timestamp.
			$grace_time     = (int)$GLOBALS['WS_PLUGIN__']['s2member']['o']['eot_grace_time'];
			$grace_time     = (int)apply_filters('ws_plugin__s2member_eot_grace_time', $grace_time);
			$demotion_role  = c_ws_plugin__s2member_option_forces::force_demotion_role('subscriber');
			$empty_response = array('type' => '', 'time' => 0, 'tense' => '', 'debug' => '');

			if(!$user_id || !($user = new WP_User($user_id)) || !$user->ID)
				return array_merge($empty_response, array('debug' => 'Invalid user ID.'));

			$ipn_signup_vars     = self::get_user_ipn_signup_vars($user->ID);
			$subscr_gateway      = (string)get_user_option('s2member_subscr_gateway', $user->ID);
			$subscr_id           = (string)get_user_option('s2member_subscr_id', $user->ID);
			$subscr_cid          = (string)get_user_option('s2member_subscr_cid', $user->ID);
			$last_auto_eot_time  = (int)get_user_option('s2member_last_auto_eot_time', $user->ID);
			$auto_eot_time       = (int)get_user_option('s2member_auto_eot_time', $user->ID);

			if($auto_eot_time) // They have a hard-coded EOT time at present?
				return array('type' => 'fixed', 'time' => $auto_eot_time, 'tense' => $auto_eot_time <= $now ? 'past' : 'future',
					'debug' => 'This is a fixed EOT time recorded by s2Member. It can be altered in the WordPress Dashboard for this user.');

			if(!$subscr_gateway && !$subscr_id && !$subscr_cid && $last_auto_eot_time // EOTd?
				//260916.1840 A preserved unrelated role may sort before the destination role, so inspect all assigned roles instead of only s2Member's historical first-role result.
				&& (!user_can($user->ID, 'access_s2member_level1') || in_array($demotion_role, (array)$user->roles, TRUE))
				&& !c_ws_plugin__s2member_user_access::user_access_ccaps($user) // And no CCAPs either?
			) return array('type' => 'fixed', 'time' => $last_auto_eot_time, 'tense' => $last_auto_eot_time <= $now ? 'past' : 'future',
				'debug' => 'This is an archived/fixed EOT time recorded by s2Member; i.e., the date this customer\'s membership EOT was processed.');

			//261217.0553 Only cancellation of this exact profile may recover timing without usable signup data.
			// Keep ordinary EOT queries, reminders and the site's IPN fallback setting independent of this lookup.
			$paypal_cancel = $paypal_cancel_id !== '';
			if($paypal_cancel)
			{
				if(!$check_gateway || !$subscr_id || $paypal_cancel_id !== $subscr_id || ($subscr_gateway && $subscr_gateway !== 'paypal'))
					return $empty_response;
				$subscr_gateway = 'paypal';
				if(!isset($ipn_signup_vars['subscr_id']) || (string)$ipn_signup_vars['subscr_id'] !== $subscr_id)
					$ipn_signup_vars = array();
				if(empty($ipn_signup_vars['txn_type']) || $ipn_signup_vars['txn_type'] !== 'subscr_signup' || empty($ipn_signup_vars['period3']))
				{
					//261217.0553 Preserve API routing hints only from a signup already matched to this subscription.
					$ipn_signup_vars['s2member_ipn_signup_vars_fallback'] = '1';
					$ipn_signup_vars['period3'] = '';
				}
				elseif(!isset($ipn_signup_vars['period1'])) $ipn_signup_vars['period1'] = '';
			}

			if(!$subscr_gateway || !$subscr_id || !is_array($ipn_signup_vars) || !$ipn_signup_vars)
				return array_merge($empty_response, array('debug' => 'This user has no subscription; i.e., missing `subscr_id`, `subscr_gateway` or `ipn_signup_vars`.'));

			$ipn_signup_vars_fallback = !empty($ipn_signup_vars['s2member_ipn_signup_vars_fallback']);
			//260829.1709 A PayPal fallback still has a bound local subscription ID, so allow the configured PayPal APIs to recover authoritative timing before rejecting it for missing legacy signup metadata.
			$can_recover_paypal_fallback = ($check_gateway && $subscr_gateway === 'paypal' && $ipn_signup_vars_fallback);

			if((empty($ipn_signup_vars['txn_type']) || $ipn_signup_vars['txn_type'] !== 'subscr_signup') && !$can_recover_paypal_fallback)
				return array_merge($empty_response, array('debug' => 'This user has no subscription; i.e., `txn_type` != `subscr_signup`.'));

			//260829.1709 Never turn deliberately blank fallback billing terms into an estimated EOT of "now"; PayPal API recovery below must succeed or the existing empty/fallback behavior remains.
			$auto_eot_time = ($ipn_signup_vars_fallback && empty($ipn_signup_vars['period3']))
				? 0
				: c_ws_plugin__s2member_utils_time::auto_eot_time($user->ID, $ipn_signup_vars['period1'], $ipn_signup_vars['period3']);

			//261206.0920 Stripe now records confirmed invoice coverage in s2member_subscr_access_through; other gateways retain their existing date lookups until integrated.
			if($check_gateway) switch($subscr_gateway) // A bit different for each payment gateway.
			{
				case 'paypal': // PayPal (legacy Pro NVP/Payflow + PayPal Checkout REST).

					$ppco_creds = c_ws_plugin__s2member_paypal_utilities::paypal_checkout_creds();
					$can_try_ppco = (!empty($ppco_creds['client_id']) && !empty($ppco_creds['secret']));
					$can_try_standard = (!empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['paypal_api_username'])
						&& !empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['paypal_api_password'])
						&& !empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['paypal_api_signature']));
					$can_try_payflow = (c_ws_plugin__s2member_utils_conds::pro_is_installed()
						&& class_exists('c_ws_plugin__s2member_pro_paypal_utilities')
						&& !empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['paypal_payflow_api_username']));

					//260819.0543 Prefer positive product provenance, then fall through to other configured PayPal APIs when lookup fails.
					// Classic Recurring Payments and REST Subscriptions can both use I-* IDs; Payflow profile IDs use RP/RT prefixes.
					$ppco_hint = ((!empty($ipn_signup_vars['s2member_paypal_proxy_use']) && $ipn_signup_vars['s2member_paypal_proxy_use'] === 'paypal_checkout')
						|| (!empty($ipn_signup_vars['invoice']) && strpos((string)$ipn_signup_vars['invoice'], 's2mpf-') === 0));
					$payflow_hint = (bool)preg_match('/^R[PT]/i', $subscr_id);
					if($ppco_hint)
						$paypal_routes = array('ppco', 'standard', 'payflow');
					else if($payflow_hint)
						$paypal_routes = array('payflow', 'standard', 'ppco');
					else
						$paypal_routes = array('standard', 'ppco', 'payflow');

					foreach($paypal_routes as $_paypal_route)
						{
							switch($_paypal_route)
								{
									case 'ppco':
										if(!$can_try_ppco)
											break;

										$subscription = c_ws_plugin__s2member_paypal_utilities::paypal_checkout_subscription_details($subscr_id);
										if(!$subscription || !empty($subscription['__error']))
											break; // Try another configured PayPal API family.

										$status = !empty($subscription['status']) ? strtoupper((string)$subscription['status']) : '';
										//261217.0635 Only trust the active Checkout subscription we are about to cancel.
										if($paypal_cancel && ((string)$subscription['id'] !== $subscr_id || $status !== 'ACTIVE'))
											return $empty_response;
										$next   = !empty($subscription['billing_info']['next_billing_time']) ? (string)$subscription['billing_info']['next_billing_time'] : '';

										if($status && $status !== 'ACTIVE')
											{
												if($auto_eot_time)
													return array('type' => 'fixed', 'time' => $auto_eot_time, 'tense' => $auto_eot_time <= $now ? 'past' : 'future',
														'debug' => 'This is the estimated EOT time. PayPal Checkout says this subscription is no longer active, and thus, access should be terminated at this time.');

												return array_merge($empty_response, array('debug' => 'PayPal Checkout says this subscription is no longer active, but local signup billing terms are unavailable; refusing to guess an EOT.'));
											}

										if($next && ($time = strtotime($next)) > $now)
											return array('type' => 'next', 'time' => $time, 'tense' => $time <= $now ? 'past' : 'future',
												'debug' => 'PayPal Checkout says this is the next payment time.');

										return array_merge($empty_response, array(
											'debug' => 'PayPal Checkout says this subscription is active; no next billing time was returned.',
										));

									case 'payflow':
										if(!$can_try_payflow)
											break;

										if(!($api_response = c_ws_plugin__s2member_pro_paypal_utilities::payflow_get_profile($subscr_id)) || !empty($api_response['__error']))
											break; // Try another configured PayPal API family.

										if(preg_match('/^(?:Pending|PendingProfile)$/i', $api_response['STATUS']))
											return array_merge($empty_response, array('debug' => 'No fixed EOT, and the PayPal Pro API says the subscription for this user is currently pending changes. Unable to determine at this moment. Please try again in 15 minutes.'));

										if(!preg_match('/^(?:Active|ActiveProfile)$/i', $api_response['STATUS']))
											{
												if($auto_eot_time)
													return array('type' => 'fixed', 'time' => $auto_eot_time, 'tense' => $auto_eot_time <= $now ? 'past' : 'future',
														'debug' => 'This is the estimated EOT time. The PayPal Pro API says this subscription is no longer active, and thus, access should be terminated at this time.');

												return array_merge($empty_response, array('debug' => 'The PayPal Pro API says this subscription is no longer active, but local signup billing terms are unavailable; refusing to guess an EOT.'));
											}

										if($api_response['TERM'] > 0 && $api_response['PAYMENTSLEFT'] <= 0)
											{
												if($auto_eot_time)
													return array('type' => 'fixed', 'time' => $auto_eot_time, 'tense' => $auto_eot_time <= $now ? 'past' : 'future',
														'debug' => 'This is the estimated EOT time. The PayPal Pro API says this subscription has reached its last payment, and thus, access should be terminated at this time.');

												return array_merge($empty_response, array('debug' => 'The PayPal Pro API says this subscription has reached its last payment, but local signup billing terms are unavailable; refusing to guess an EOT.'));
											}

										if($api_response['TERM'] <= 0 || $api_response['PAYMENTSLEFT'] > 0)
											if($api_response['NEXTPAYMENT'] && strlen($api_response['NEXTPAYMENT']) === 8) // MMDDYYYY format is not `strtotime()` compatible.
												if(($time = strtotime(substr($api_response['NEXTPAYMENT'], -4).'-'.substr($api_response['NEXTPAYMENT'], 0, 2).'-'.substr($api_response['NEXTPAYMENT'], 2, 2))) > $now)
													return array('type' => 'next', 'time' => $time, 'tense' => $time <= $now ? 'past' : 'future',
														'debug' => 'The PayPal Pro API says this is the next payment time.');

										return array_merge($empty_response, array('debug' => 'No fixed EOT, and there are no more payments needed from this user.'));

									case 'standard':
										if(!$can_try_standard)
											break;

										$api_args = array(
											'METHOD'    => 'GetRecurringPaymentsProfileDetails',
											'PROFILEID' => $subscr_id,
										);
										if(!($api_response = c_ws_plugin__s2member_paypal_utilities::paypal_api_response($api_args)) || !empty($api_response['__error']))
											break; // 11592 and other profile-family misses may resolve through REST.
										//261217.0553 Do not apply another profile's billing date to the membership being cancelled.
										if($paypal_cancel && (empty($api_response['STATUS'])
											|| (!empty($api_response['PROFILEID']) && (string)$api_response['PROFILEID'] !== $subscr_id)))
											return $empty_response;

										if(preg_match('/^(?:Pending|PendingProfile)$/i', $api_response['STATUS']))
											return array_merge($empty_response, array('debug' => 'No fixed EOT, and the PayPal Pro API says the subscription for this user is currently pending changes. Unable to determine at this moment. Please try again in 15 minutes.'));

										//261220.2131 A cancellation IPN can arrive after the Classic profile status changes.
										// Use its confirmed last payment and billing interval before treating the status as unresolved.
										if($paypal_cancel && ($paid_through = self::paypal_last_paid_term_end($api_response, $now)))
											return array('type' => 'paid_through', 'time' => $paid_through,
											'tense' => $paid_through <= $now ? 'past' : 'future',
											'debug' => 'Classic PayPal profile last confirmed payment + API billing interval (status: '.(string)$api_response['STATUS'].').');

										if(!preg_match('/^(?:Active|ActiveProfile)$/i', $api_response['STATUS']))
											{
												if($auto_eot_time)
													return array('type' => 'fixed', 'time' => $auto_eot_time, 'tense' => $auto_eot_time <= $now ? 'past' : 'future',
														'debug' => 'This is the estimated EOT time. The PayPal Pro API says this subscription is no longer active, and thus, access should be terminated at this time.');

												return array_merge($empty_response, array('debug' => 'The PayPal Pro API says this subscription is no longer active, but local signup billing terms are unavailable; refusing to guess an EOT.'));
											}

										//261217.0553 Use the normal next payment whenever available. Without a local term, recover the
										// remaining paid period separately so a final payment is not advertised as an upcoming renewal.
										$last_cycle = !empty($api_response['TOTALBILLINGCYCLES']) && (int)$api_response['TOTALBILLINGCYCLES'] > 0
											&& (!isset($api_response['NUMCYCLESREMAINING']) || (int)$api_response['NUMCYCLESREMAINING'] <= 0);
										if($paypal_cancel && empty($ipn_signup_vars['period3'])
											&& (empty($api_response['NEXTBILLINGDATE']) || $last_cycle)
											&& ($paid_through = self::paypal_last_paid_term_end($api_response, $now)))
											return array('type' => 'paid_through', 'time' => $paid_through, 'tense' => 'future',
												'debug' => 'Estimated end of the last paid PayPal billing period.');

										if($last_cycle)
											{
												if($auto_eot_time)
													return array('type' => 'fixed', 'time' => $auto_eot_time, 'tense' => $auto_eot_time <= $now ? 'past' : 'future',
														'debug' => 'This is the estimated EOT time. The PayPal Pro API says this subscription has reached its last payment, and thus, access should be terminated at this time.');

												return array_merge($empty_response, array('debug' => 'The PayPal Pro API says this subscription has reached its last payment, but local signup billing terms are unavailable; refusing to guess an EOT.'));
											}

										if(!empty($api_response['NEXTBILLINGDATE']) && ($time = strtotime($api_response['NEXTBILLINGDATE'])) > $now)
											return array('type' => 'next', 'time' => $time, 'tense' => $time <= $now ? 'past' : 'future',
												'debug' => 'The PayPal Pro API says this is the next payment time.');

										return array_merge($empty_response, array('debug' => 'No fixed EOT, and there are no more payments needed from this user.'));
								}
						}

					if(!$can_try_ppco && !$can_try_standard && !$can_try_payflow)
						return array_merge($empty_response, array('debug' => 'PayPal subscription API credentials missing in your s2Member configuration.'));

					return array_merge($empty_response, array(
						'debug' => 'No fixed EOT, and no configured PayPal API could resolve this subscription. Older recurring profiles may still require legacy PayPal API credentials.',
					));

					break; // Break switch.

				case 'authnet': // Authorize.Net (EOT only; w/ limited functionality).

					if(!c_ws_plugin__s2member_utils_conds::pro_is_installed()
						|| !class_exists('c_ws_plugin__s2member_pro_authnet_utilities')
						|| !$GLOBALS['WS_PLUGIN__']['s2member']['o']['pro_authnet_api_login_id']
						|| !$GLOBALS['WS_PLUGIN__']['s2member']['o']['pro_authnet_api_trans_key']
					) return array_merge($empty_response, array('debug' => 'Authorize.Net API credentials missing in your s2Member configuration.'));

					$api_args = array(
						'x_method'          => 'status',
						'x_subscription_id' => $subscr_id,
					);
					if(!($api_response = c_ws_plugin__s2member_pro_authnet_utilities::authnet_arb_response($api_args)) || !empty($api_response['__error']))
						return array_merge($empty_response, array('debug' => 'No fixed EOT, and the Authorize.Net API says there is no subscription for this user.'));

					if(!preg_match('/^(?:active)$/i', $api_response['subscription_status']))
						return array('type' => 'fixed', 'time' => $auto_eot_time, 'tense' => $auto_eot_time <= $now ? 'past' : 'future',
							'debug' => 'This is the estimated EOT time. The Authorize.Net API says this subscription is no longer active, and thus, access should be terminated at this time.');

					// Next payment time not possible with Authorize.Net at this time.
					// Fixed recurring intervals not possible to query with Authorize.Net at this time.
					return array_merge($empty_response, array('debug' => 'Partially-supported payment gateway; unable to determine.'));

					break; // Break switch.

				case 'stripe': // Stripe payment gateway (best).

					if(!c_ws_plugin__s2member_utils_conds::pro_is_installed()
						|| !class_exists('c_ws_plugin__s2member_pro_stripe_utilities')
						|| !$GLOBALS['WS_PLUGIN__']['s2member']['o']['pro_stripe_api_publishable_key']
						|| !$GLOBALS['WS_PLUGIN__']['s2member']['o']['pro_stripe_api_secret_key']
					) return array_merge($empty_response, array('debug' => 'Stripe API credentials missing in your s2Member configuration.'));

					if(!$subscr_cid) return array_merge($empty_response, array('debug' => 'No fixed EOT, and no `subscr_cid` on file. Unable to determine.'));

					if(!is_object($stripe_subscription = c_ws_plugin__s2member_pro_stripe_utilities::get_customer_subscription($subscr_cid, $subscr_id)) || empty($stripe_subscription->id))
						return array_merge($empty_response, array('debug' => 'No fixed EOT, and the Stripe API says there is no subscription for this user.'));

					//261206.0920 Use coverage only after the provider lookup verified the current subscription and customer; saved/manual EOTs still take precedence above.
					return self::stripe_subscription_eot($stripe_subscription, $now, $grace_time, $favor, self::get_user_subscr_access_through($user->ID, 'stripe', $subscr_id));

					break; // Break switch.

				case 'clickbank': // ClickBank (limited functionality).

					if(!c_ws_plugin__s2member_utils_conds::pro_is_installed()
						|| !class_exists('c_ws_plugin__s2member_pro_clickbank_utilities')
						|| !$GLOBALS['WS_PLUGIN__']['s2member']['o']['pro_clickbank_username']
						|| !$GLOBALS['WS_PLUGIN__']['s2member']['o']['pro_clickbank_clerk_key']
						|| !$GLOBALS['WS_PLUGIN__']['s2member']['o']['pro_clickbank_developer_key']
						|| !$GLOBALS['WS_PLUGIN__']['s2member']['o']['pro_clickbank_secret_key']
					) return array_merge($empty_response, array('debug' => 'ClickBank API credentials missing in your s2Member configuration.'));

					if(empty($ipn_signup_vars['txn_id'])) // ClickBank receipt number.
						return array_merge($empty_response, array('debug' => 'No fixed EOT, and no `txn_id` on file. Unable to determine.'));

					if(!($api_response = c_ws_plugin__s2member_pro_clickbank_utilities::clickbank_api_order($ipn_signup_vars['txn_id'])))
						return array_merge($empty_response, array('debug' => 'No fixed EOT, and the ClickBank API says there is no subscription for this user.'));

					if(!preg_match('/^(?:TEST_)?SALE$/i', $api_response['txnType']) || !$api_response['recurring'])
						return array_merge($empty_response, array('debug' => 'No fixed EOT, and the ClickBank API says there is no recurring subscription for this user.'));

					if(strcasecmp($api_response['status'], 'active') !== 0 || $api_response['futurePayments'] <= 0)
						return array('type' => 'fixed', 'time' => $auto_eot_time, 'tense' => $auto_eot_time <= $now ? 'past' : 'future',
							'debug' => 'This is the estimated EOT time. The ClickBank API says this subscription no longer active, or it has reached its last payment, and thus, access should be terminated at this time.');

					if($api_response['nextPaymentDate'] && ($time = strtotime($api_response['nextPaymentDate'])) > $now)
						return array('type' => 'next', 'time' => $time, 'tense' => $time <= $now ? 'past' : 'future',
							'debug' => 'The ClickBank API says this is the next payment time.');

					return array_merge($empty_response, array('debug' => 'No fixed EOT, and there are no more payments needed from this user.'));

					break; // Break switch.

				default: // Default case handler.
					return array_merge($empty_response, array('debug' => 'Partially-supported payment gateway; unable to determine.'));
			}
			return array_merge($empty_response, array('debug' => 'Payment gateway check disabled; unable to determine.'));
		}

		/**
		 * 261221.0800 Records one unresolved cancellation EOT review, indexed by gateway and subscription ID.
		 *
		 * @param int $user_id User ID.
		 * @param string $gateway Gateway code.
		 * @param string $subscr_id Subscription ID.
		 * @param array $details Review diagnostics.
		 * @return array Updated review collection.
		 */
		public static function set_user_eot_review($user_id, $gateway, $subscr_id, $details = array())
		{
			$user_id = (int)$user_id;
			$gateway = strtolower(trim((string)$gateway));
			$subscr_id = trim((string)$subscr_id);
			if(!$user_id || $gateway === '' || $subscr_id === '') return array();

			$resource = 'auto-eot-review/'.$user_id;
			$owner = c_ws_plugin__s2member_database::lock_acquire($resource, 30);
			if(!is_string($owner)) return array();

			try
			{
				wp_cache_delete($user_id, 'user_meta');
				$reviews = get_user_option('s2member_auto_eot_review', $user_id);
				$reviews = is_array($reviews) ? $reviews : array();
				$existing = (!empty($reviews[$gateway][$subscr_id]) && is_array($reviews[$gateway][$subscr_id])) ? $reviews[$gateway][$subscr_id] : array();
				$detected_at = !empty($existing['detected_at']) ? (int)$existing['detected_at'] : time();
				$details = is_array($details) ? $details : array();
				$details['reason'] = !empty($details['reason']) ? (string)$details['reason'] : 'eot_unresolved';
				$details['detected_at'] = $detected_at;
				$details['updated_at'] = time();
				// A new notification that reaches this point is a new review incident, even for the same subscription.
				$details['incident_id'] = sha1($user_id.'|'.$gateway.'|'.$subscr_id.'|'.$details['updated_at'].'|'.wp_generate_password(12, FALSE, FALSE));
				if(!isset($reviews[$gateway]) || !is_array($reviews[$gateway])) $reviews[$gateway] = array();
				$reviews[$gateway][$subscr_id] = $details;

				if(c_ws_plugin__s2member_database::lock_is_owned($resource, $owner) !== TRUE) return array();
				if(!update_user_option($user_id, 's2member_auto_eot_review', $reviews)) // `FALSE` also means unchanged; return the in-memory value while we still own the lease.
					return $reviews;
				return $reviews;
			}
			finally
			{
				c_ws_plugin__s2member_database::lock_release($resource, $owner);
			}
		}


		/** Clears superseded EOT reviews for the same gateway after a replacement subscription is established. */
		public static function clear_superseded_user_eot_reviews($user_id, $gateway, $current_subscr_id)
		{
			$user_id = (int)$user_id; $gateway = strtolower(trim((string)$gateway)); $current_subscr_id = trim((string)$current_subscr_id);
			if(!$user_id || $gateway === '') return;

			$resource = 'auto-eot-review/'.$user_id;
			$owner = c_ws_plugin__s2member_database::lock_acquire($resource, 30);
			if(!is_string($owner)) return;

			try
			{
				wp_cache_delete($user_id, 'user_meta');
				$reviews = get_user_option('s2member_auto_eot_review', $user_id);
				if(!is_array($reviews) || empty($reviews[$gateway]) || !is_array($reviews[$gateway])) return;
				foreach(array_keys($reviews[$gateway]) as $_subscr_id) if((string)$_subscr_id !== $current_subscr_id) unset($reviews[$gateway][$_subscr_id]);
				if(empty($reviews[$gateway])) unset($reviews[$gateway]);

				if(c_ws_plugin__s2member_database::lock_is_owned($resource, $owner) !== TRUE) return;
				if($reviews) update_user_option($user_id, 's2member_auto_eot_review', $reviews); else delete_user_option($user_id, 's2member_auto_eot_review');
			}
			finally
			{
				c_ws_plugin__s2member_database::lock_release($resource, $owner);
			}
		}

		/** Clears one subscription from EOT review, deleting the user option when no reviews remain. */
		public static function clear_user_eot_review($user_id, $gateway = '', $subscr_id = '')
		{
			$user_id = (int)$user_id;
			if(!$user_id) return;
			$gateway = strtolower(trim((string)$gateway));
			$subscr_id = trim((string)$subscr_id);

			$resource = 'auto-eot-review/'.$user_id;
			$owner = c_ws_plugin__s2member_database::lock_acquire($resource, 30);
			if(!is_string($owner)) return;

			try
			{
				wp_cache_delete($user_id, 'user_meta');
				$reviews = get_user_option('s2member_auto_eot_review', $user_id);
				if(!is_array($reviews)) return;
				if($gateway !== '' && $subscr_id !== '' && isset($reviews[$gateway][$subscr_id]))
				{
					unset($reviews[$gateway][$subscr_id]);
					if(empty($reviews[$gateway])) unset($reviews[$gateway]);
				}
				else if($gateway === '' && $subscr_id === '') $reviews = array();

				if(c_ws_plugin__s2member_database::lock_is_owned($resource, $owner) !== TRUE) return;
				if($reviews) update_user_option($user_id, 's2member_auto_eot_review', $reviews);
				else delete_user_option($user_id, 's2member_auto_eot_review');
			}
			finally
			{
				c_ws_plugin__s2member_database::lock_release($resource, $owner);
			}
		}


		/** Records a subscription notification review without changing membership access. */
		public static function set_user_subscription_review($user_id, $gateway, $subscr_id, $details = array())
		{
			$user_id = (int)$user_id; $gateway = strtolower(trim((string)$gateway)); $subscr_id = trim((string)$subscr_id);
			if(!$user_id || $gateway === '' || $subscr_id === '') return array();
			$reviews = get_user_option('s2member_subscription_review', $user_id); $reviews = is_array($reviews) ? $reviews : array();
			$details = is_array($details) ? $details : array(); $details['updated_at'] = time();
			$details['incident_id'] = sha1($user_id.'|'.$gateway.'|'.$subscr_id.'|'.$details['updated_at'].'|'.wp_generate_password(12, FALSE, FALSE));
			if(empty($reviews[$gateway]) || !is_array($reviews[$gateway])) $reviews[$gateway] = array();
			$reviews[$gateway][$subscr_id] = $details;
			update_user_option($user_id, 's2member_subscription_review', $reviews); return $reviews;
		}


		/** Clears one stored subscription-notification review. */
		public static function clear_user_subscription_review($user_id, $gateway, $subscr_id)
		{
			$user_id = (int)$user_id; $gateway = strtolower(trim((string)$gateway)); $subscr_id = trim((string)$subscr_id);
			$reviews = $user_id ? get_user_option('s2member_subscription_review', $user_id) : array();
			if(!is_array($reviews) || $gateway === '' || $subscr_id === '' || !isset($reviews[$gateway][$subscr_id])) return;
			unset($reviews[$gateway][$subscr_id]); if(empty($reviews[$gateway])) unset($reviews[$gateway]);
			if($reviews) update_user_option($user_id, 's2member_subscription_review', $reviews); else delete_user_option($user_id, 's2member_subscription_review');
		}

		/** Returns the newest unresolved EOT review for display. */
		public static function latest_user_eot_review($user_id)
		{
			$reviews = get_user_option('s2member_auto_eot_review', (int)$user_id);
			$latest = array();
			if(!is_array($reviews)) return $latest;
			foreach($reviews as $gateway => $subscriptions)
				if(is_array($subscriptions)) foreach($subscriptions as $subscr_id => $details)
					if(is_array($details) && (empty($latest) || (int)$details['updated_at'] > (int)$latest['updated_at']))
						$latest = array_merge($details, array('gateway' => (string)$gateway, 'subscr_id' => (string)$subscr_id));
			return $latest;
		}

	}
}
