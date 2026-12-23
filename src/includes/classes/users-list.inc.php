<?php
// @codingStandardsIgnoreFile
/**
 * Users list.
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
 * @package s2Member\Users_List
 * @since 3.5
 */
if(!defined('WPINC')) // MUST have WordPress.
	exit ("Do not access this file directly.");

if(!class_exists("c_ws_plugin__s2member_users_list"))
{
	/**
	 * Users list.
	 *
	 * @package s2Member\Users_List
	 * @since 3.5
	 */
	class c_ws_plugin__s2member_users_list
	{
		/**
		 * Adds Custom Fields to the admin Profile editing page.
		 *
		 * @package s2Member\Users_List
		 * @since 3.5
		 *
		 * @attaches-to ``add_action("edit_user_profile");``
		 * @attaches-to ``add_action("show_user_profile");``
		 *
		 * @param WP_User $user Expects a `WP_User` object passed in by the Action Hook.
		 */
		public static function users_list_edit_cols($user = NULL)
		{
			c_ws_plugin__s2member_users_list_in::users_list_edit_cols($user);
			if(!is_object($user) || empty($user->ID) || !current_user_can('edit_users')) return;
			//261222.0300 Keep useful account activity context on the profile while review-oriented Users views stay compact.
			$_registration_time = self::users_list_display_cols('', 's2member_registration_time', $user->ID);
			$_login_counter = self::users_list_display_cols('', 's2member_login_counter', $user->ID);
			$_last_login_time = self::users_list_display_cols('', 's2member_last_login_time', $user->ID);
			echo '<h3>s2Member Account Activity</h3><table class="form-table"><tbody>';
			echo '<tr><th>Registration Date</th><td>'.$_registration_time.'</td></tr>';
			echo '<tr><th>Login Count</th><td>'.$_login_counter.'</td></tr>';
			echo '<tr><th>Last Login Time</th><td>'.$_last_login_time.'</td></tr>';
			echo '</tbody></table>';
			$reviews = get_user_option('s2member_auto_eot_review', $user->ID);
			if(is_array($reviews) && $reviews)
			{
			echo '<h3>s2Member End-of-Term Review</h3><p>These subscription cancellations could not be assigned a reliable EOT Time automatically. Review the diagnostics below before resolving a case.</p><table class="widefat striped" style="max-width:1000px"><thead><tr><th>Subscription</th><th>Diagnostics</th><th>Resolution</th></tr></thead><tbody>';
			foreach($reviews as $_gateway => $_subscriptions) if(is_array($_subscriptions)) foreach($_subscriptions as $_subscr_id => $_review)
			{
				$_review = is_array($_review) ? $_review : array();
				$_token = sha1((string)$_gateway.'|'.(string)$_subscr_id);
				$_diag = array();
				if(!empty($_review['period3'])) $_diag[] = 'Billing period: '.(string)$_review['period3'];
				if(!empty($_review['last_payment_time'])) $_diag[] = 'Last payment: '.date_i18n('M j, Y @ g:i a', (int)$_review['last_payment_time']);
				if(!empty($_review['api_debug'])) $_diag[] = (string)$_review['api_debug'];
				echo '<tr><td><strong>'.esc_html(strtoupper((string)$_gateway)).'</strong><br /><code>'.esc_html((string)$_subscr_id).'</code></td><td>'.($_diag ? esc_html(implode(' — ', $_diag)) : 'No reliable billing boundary was available.').'</td><td><label><input type="checkbox" name="ws_plugin__s2member_eot_review_resolve[]" value="'.esc_attr($_token).'" /> Mark reviewed/resolved</label><br /><small>This removes the review flag only; it does not create or change an EOT Time.</small></td></tr>';
			}
			echo '</tbody></table>';
			}
			$subscription_reviews = get_user_option('s2member_subscription_review', $user->ID);
			if(is_array($subscription_reviews) && $subscription_reviews)
			{
				echo '<h3>s2Member Subscription Review</h3><table class="widefat striped" style="max-width:1000px"><thead><tr><th>Subscription</th><th>Reason</th><th>Resolution</th></tr></thead><tbody>';
				foreach($subscription_reviews as $_gateway => $_subscriptions) if(is_array($_subscriptions)) foreach($_subscriptions as $_subscr_id => $_review)
				{
					$_reason = !empty($_review['reason']) && $_review['reason'] === 'custom_missing' ? 'Authenticated notification had no custom value.' : 'Authenticated notification used a different custom-value domain.';
					$_token = sha1((string)$_gateway.'|'.(string)$_subscr_id);
					echo '<tr><td><strong>'.esc_html(strtoupper((string)$_gateway)).'</strong><br /><code>'.esc_html((string)$_subscr_id).'</code></td><td>'.esc_html($_reason).'</td><td><label><input type="checkbox" name="ws_plugin__s2member_subscription_review_resolve[]" value="'.esc_attr($_token).'" /> Mark reviewed/resolved</label><br /><small>This does not bypass custom-value validation.</small></td></tr>';
				}
				echo '</tbody></table>';
			}
		}


		/**
		 * Saves Custom Fields after an admin updates Profile.
		 *
		 * @package s2Member\Users_List
		 * @since 3.5
		 *
		 * @attaches-to ``add_action("edit_user_profile_update");``
		 * @attaches-to ``add_action("personal_options_update");``
		 *
		 * @param int|string $user_id Expects a numeric WordPress User ID passed in by the Action Hook.
		 */
		public static function users_list_update_cols($user_id = NULL)
		{
			$result = c_ws_plugin__s2member_users_list_in::users_list_update_cols($user_id);
			$user_id = (int)$user_id;
			if($user_id && isset($_POST['ws_plugin__s2member_profile_s2member_subscr_id'])) c_ws_plugin__s2member_utils_users::clear_superseded_user_eot_reviews($user_id, (string)get_user_option('s2member_subscr_gateway', $user_id), (string)get_user_option('s2member_subscr_id', $user_id));
			if($user_id && current_user_can('edit_user', $user_id) && !empty($_POST['ws_plugin__s2member_eot_review_resolve']) && is_array($_POST['ws_plugin__s2member_eot_review_resolve']))
			{
				$tokens = array_map('sanitize_text_field', wp_unslash($_POST['ws_plugin__s2member_eot_review_resolve']));
				$reviews = get_user_option('s2member_auto_eot_review', $user_id);
				if(is_array($reviews)) foreach($reviews as $_gateway => $_subscriptions) if(is_array($_subscriptions)) foreach($_subscriptions as $_subscr_id => $_review)
					if(in_array(sha1((string)$_gateway.'|'.(string)$_subscr_id), $tokens, TRUE)) c_ws_plugin__s2member_utils_users::clear_user_eot_review($user_id, $_gateway, $_subscr_id);
			}
			if($user_id && current_user_can('edit_user', $user_id) && !empty($_POST['ws_plugin__s2member_subscription_review_resolve']) && is_array($_POST['ws_plugin__s2member_subscription_review_resolve']))
			{
				$tokens = array_map('sanitize_text_field', wp_unslash($_POST['ws_plugin__s2member_subscription_review_resolve']));
				$reviews = get_user_option('s2member_subscription_review', $user_id);
				if(is_array($reviews)) foreach($reviews as $_gateway => $_subscriptions) if(is_array($_subscriptions)) foreach($_subscriptions as $_subscr_id => $_review)
					if(in_array(sha1((string)$_gateway.'|'.(string)$_subscr_id), $tokens, TRUE)) c_ws_plugin__s2member_utils_users::clear_user_subscription_review($user_id, $_gateway, $_subscr_id);
			}
			return $result;
		}

		/**
		 * Modifies the search query.
		 *
		 * Affects searches performed in the list of Users.
		 *
		 * @package s2Member\Users_List
		 * @since 3.5
		 *
		 * @attaches-to ``add_action("pre_user_query");``
		 *
		 * @param WP_User_Query $query Expects a `WP_User_Query` object, by reference.
		 */
		public static function users_list_query(&$query = NULL)
		{
			global $wpdb;
			/** @var $wpdb wpdb */

			foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
			do_action("ws_plugin__s2member_before_users_list_search", get_defined_vars());
			unset($__refs, $__v);

			if(is_admin() && !empty($GLOBALS['pagenow']) && $GLOBALS['pagenow'] === 'users.php')
				if(isset ($query->query_vars) && !is_network_admin()) // NOT in Network admin panels.
					if(is_array($qv = $query->query_vars) && ($s = trim($qv["search"], "* \t\n\r\0\x0B")) && ($s = "%".esc_sql(c_ws_plugin__s2member_utils_strings::like_escape($s))."%"))
					{
						//260915.0638 Searching Users used to JOIN every candidate user to all of their usermeta rows, then use DISTINCT to collapse the duplicate users. Membership sites can have many meta rows per user, so that greatly enlarges the intermediate result before MySQL can return a single page of Users. The normal path below keeps the users table as the main result and uses correlated EXISTS checks only for the specific meta keys s2Member searches. This produced the same IDs/counts while substantially reducing uncached search time on a large-user fixture.
						$_search_sql_customized = has_filter("ws_plugin__s2member_before_users_list_search_where_or_before") !== false
							|| has_filter("ws_plugin__s2member_before_users_list_search_where_or_after") !== false
							|| has_filter("ws_plugin__s2member_before_users_list_search_from") !== false
							|| has_filter("ws_plugin__s2member_before_users_list_search_where") !== false;

						if(!$_search_sql_customized)
						{
							//260915.0757 Keep usermeta out of the main FROM clause so one user remains one result row. EXISTS can stop looking once a relevant matching meta row is found, avoiding the legacy JOIN's row multiplication. Retain DISTINCT on the user ID for pagination/database-adapter compatibility; unlike the legacy query, it no longer has a large joined result to deduplicate.
							$_meta = "___s2_search_meta";
							$query->query_fields = "SQL_CALC_FOUND_ROWS DISTINCT(`".$wpdb->users."`.`ID`)";
							$query->query_from   = " FROM `".$wpdb->users."`";
							//260915.0638 Preserve the legacy JOIN's subtle behavior: a users-table row with no usermeta at all was never returned, even when a normal user field matched.
							$query->query_where  = " WHERE EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `___s2_any_meta` WHERE `___s2_any_meta`.`user_id` = `".$wpdb->users."`.`ID`)";
							$query->query_where .= " AND ((`".$wpdb->users."`.`user_login` LIKE '".$s."' OR `".$wpdb->users."`.`user_nicename` LIKE '".$s."' OR `".$wpdb->users."`.`display_name` LIKE '".$s."' OR `".$wpdb->users."`.`user_email` LIKE '".$s."' OR `".$wpdb->users."`.`user_url` LIKE '".$s."')";
							$query->query_where .= " OR EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `".$_meta."` WHERE `".$_meta."`.`user_id` = `".$wpdb->users."`.`ID` AND (";
							$query->query_where .= "((`".$_meta."`.`meta_key` = 'first_name' OR `".$_meta."`.`meta_key` = 'last_name') AND `".$_meta."`.`meta_value` LIKE '".$s."')";
							$query->query_where .= " OR (`".$_meta."`.`meta_key` = '".$wpdb->base_prefix."s2member_subscr_id' AND `".$_meta."`.`meta_value` LIKE '".$s."')";
							$query->query_where .= " OR (`".$_meta."`.`meta_key` = '".$wpdb->base_prefix."s2member_custom' AND `".$_meta."`.`meta_value` LIKE '".$s."')";
							$query->query_where .= " OR (`".$_meta."`.`meta_key` = '".$wpdb->base_prefix."s2member_custom_fields' AND `".$_meta."`.`meta_value` LIKE '".$s."')";
							if(apply_filters("ws_plugin__s2member_users_list_search_admin_notes", FALSE, get_defined_vars())) // Off by default; this can get very slow on large sites.
								$query->query_where .= " OR (`".$_meta."`.`meta_key` = '".$wpdb->base_prefix."s2member_notes' AND `".$_meta."`.`meta_value` LIKE '".$s."')";
							$query->query_where .= ")))";

							if(is_multisite()) // On a Multisite Network we need to make sure we're searching only users w/ capabilities on this blog.
								$query->query_where .= " AND `".$wpdb->users."`.`ID` IN(SELECT DISTINCT(`user_id`) FROM `".$wpdb->usermeta."` WHERE `meta_key` = '".$wpdb->prefix."capabilities')";
						}
						else
						{
							//260915.0638 Preserve the original JOIN-based query when an extension customizes s2Member's Users-search SQL. Those filters historically receive and may modify the legacy FROM/WHERE structure, so forcing the optimized query here could break integrations that depend on it.
							$query->query_fields = "SQL_CALC_FOUND_ROWS DISTINCT(`".$wpdb->users."`.`ID`)";
							$query->query_from   = " FROM `".$wpdb->users."`, `".$wpdb->usermeta."`"; // Include meta table also.
							$query->query_where  = " WHERE `".$wpdb->users."`.`ID` = `".$wpdb->usermeta."`.`user_id`"; // Join w/ meta table.
							$query->query_where .= " AND (".apply_filters("ws_plugin__s2member_before_users_list_search_where_or_before", "", get_defined_vars());
							$query->query_where .= " (`".$wpdb->users."`.`user_login` LIKE '".$s."' OR `".$wpdb->users."`.`user_nicename` LIKE '".$s."' OR `".$wpdb->users."`.`display_name` LIKE '".$s."' OR `".$wpdb->users."`.`user_email` LIKE '".$s."' OR `".$wpdb->users."`.`user_url` LIKE '".$s."')";
							$query->query_where .= " OR ((`".$wpdb->usermeta."`.`meta_key` = 'first_name' OR `".$wpdb->usermeta."`.`meta_key` = 'last_name') AND `".$wpdb->usermeta."`.`meta_value` LIKE '".$s."')";
							$query->query_where .= " OR (`".$wpdb->usermeta."`.`meta_key` = '".$wpdb->base_prefix."s2member_subscr_id' AND `".$wpdb->usermeta."`.`meta_value` LIKE '".$s."')";
							$query->query_where .= " OR (`".$wpdb->usermeta."`.`meta_key` = '".$wpdb->base_prefix."s2member_custom' AND `".$wpdb->usermeta."`.`meta_value` LIKE '".$s."')";
							$query->query_where .= " OR (`".$wpdb->usermeta."`.`meta_key` = '".$wpdb->base_prefix."s2member_custom_fields' AND `".$wpdb->usermeta."`.`meta_value` LIKE '".$s."')";
							if(apply_filters("ws_plugin__s2member_users_list_search_admin_notes", FALSE, get_defined_vars())) // Off by default; this can get very slow on large sites.
								$query->query_where .= " OR (`".$wpdb->usermeta."`.`meta_key` = '".$wpdb->base_prefix."s2member_notes' AND `".$wpdb->usermeta."`.`meta_value` LIKE '".$s."')";
							$query->query_where .= apply_filters("ws_plugin__s2member_before_users_list_search_where_or_after", "", get_defined_vars()).")"; // Leaving room for additional searches here.

							if(is_multisite()) // On a Multisite Network we need to make sure we're searching only users w/ capabilities on this blog.
								$query->query_where .= " AND `".$wpdb->users."`.`ID` IN(SELECT DISTINCT(`user_id`) FROM `".$wpdb->usermeta."` WHERE `meta_key` = '".$wpdb->prefix."capabilities')";

							$query->query_from  = apply_filters("ws_plugin__s2member_before_users_list_search_from", $query->query_from, get_defined_vars());
							$query->query_where = apply_filters("ws_plugin__s2member_before_users_list_search_where", $query->query_where, get_defined_vars());
						}
						unset($_meta, $_search_sql_customized);
					}

			if(is_admin() && !is_network_admin() && !empty($GLOBALS['pagenow']) && $GLOBALS['pagenow'] === 'users.php' && !empty($_GET['s2member_view']) && isset($query->query_vars))
			{
				$is_eot_current_view = $_GET['s2member_view'] === 'eot_current';
				$is_eot_previous_view = $_GET['s2member_view'] === 'eot_previous';
				$is_eot_review_view = $_GET['s2member_view'] === 'eot_review';
				$is_subscription_review_view = $_GET['s2member_view'] === 'subscription_review';

				if($is_eot_current_view || $is_eot_previous_view || $is_eot_review_view || $is_subscription_review_view)
				{
					$current_eot_key = esc_sql($wpdb->prefix.'s2member_auto_eot_time');
					$last_eot_key = esc_sql($wpdb->prefix.'s2member_last_auto_eot_time');
					$processed_eot_key = esc_sql($wpdb->prefix.'s2member_last_auto_eot_processed_time');

					if($is_subscription_review_view)
					{
						$subscription_review_key = esc_sql($wpdb->prefix.'s2member_subscription_review');
						$subscr_id_key = esc_sql($wpdb->prefix.'s2member_subscr_id');
						$signup_vars_key = esc_sql($wpdb->prefix.'s2member_ipn_signup_vars');
						$query->query_where .= " AND (EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `___s2_sub_review` WHERE `___s2_sub_review`.`user_id` = `".$wpdb->users."`.`ID` AND `___s2_sub_review`.`meta_key` = '".$subscription_review_key."' AND `___s2_sub_review`.`meta_value` <> '')";
						if(empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['ipn_signup_vars_fallback'])) $query->query_where .= " OR (EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `___s2_sub_id` WHERE `___s2_sub_id`.`user_id` = `".$wpdb->users."`.`ID` AND `___s2_sub_id`.`meta_key` = '".$subscr_id_key."' AND `___s2_sub_id`.`meta_value` <> '') AND NOT EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `___s2_signup_vars` WHERE `___s2_signup_vars`.`user_id` = `".$wpdb->users."`.`ID` AND `___s2_signup_vars`.`meta_key` = '".$signup_vars_key."' AND `___s2_signup_vars`.`meta_value` <> ''))";
						$query->query_where .= ")";
					}
					else if($is_eot_review_view)
					{
						$review_key = esc_sql($wpdb->prefix.'s2member_auto_eot_review');
						$query->query_where .= " AND EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `___s2_eot_review` WHERE `___s2_eot_review`.`user_id` = `".$wpdb->users."`.`ID` AND `___s2_eot_review`.`meta_key` = '".$review_key."' AND `___s2_eot_review`.`meta_value` <> '')";
					}
					else if($is_eot_current_view)
					{
						//260828.0231 Current End-of-Term is the actionable queue: only users with a current EOT belong here, so native ascending EOT sorting never has blank rows to place first.
						$query->query_where .= " AND EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `___s2_eot_current` WHERE `___s2_eot_current`.`user_id` = `".$wpdb->users."`.`ID` AND `___s2_eot_current`.`meta_key` = '".$current_eot_key."' AND CAST(`___s2_eot_current`.`meta_value` AS UNSIGNED) > 0)";

						if(empty($_REQUEST['orderby']) && empty($_REQUEST['s']))
						{
							$query->query_from .= " LEFT JOIN `".$wpdb->usermeta."` `___s2_eot_order_current` ON (`".$wpdb->users."`.`ID` = `___s2_eot_order_current`.`user_id` AND `___s2_eot_order_current`.`meta_key` = '".$current_eot_key."')";
							$query->query_orderby = "ORDER BY CAST(`___s2_eot_order_current`.`meta_value` AS UNSIGNED) ASC";
						}
					}
					else
					{
						//260828.0231 Previous End-of-Term includes either archived EOT or demotion history so partial/legacy records remain discoverable without mixing them into the current queue.
						$query->query_where .= " AND (EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `___s2_eot_last` WHERE `___s2_eot_last`.`user_id` = `".$wpdb->users."`.`ID` AND `___s2_eot_last`.`meta_key` = '".$last_eot_key."' AND CAST(`___s2_eot_last`.`meta_value` AS UNSIGNED) > 0) OR EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `___s2_eot_processed` WHERE `___s2_eot_processed`.`user_id` = `".$wpdb->users."`.`ID` AND `___s2_eot_processed`.`meta_key` = '".$processed_eot_key."' AND CAST(`___s2_eot_processed`.`meta_value` AS UNSIGNED) > 0))";

						if(empty($_REQUEST['orderby']) && empty($_REQUEST['s']))
						{
							//260828.0358 Previous End-of-Term is a processing-history list, so show the most recently processed EOT actions first; records without a recoverable demotion time naturally remain after dated records.
							$query->query_from .= " LEFT JOIN `".$wpdb->usermeta."` `___s2_eot_order_processed` ON (`".$wpdb->users."`.`ID` = `___s2_eot_order_processed`.`user_id` AND `___s2_eot_order_processed`.`meta_key` = '".$processed_eot_key."')";
							$query->query_orderby = "ORDER BY CAST(`___s2_eot_order_processed`.`meta_value` AS UNSIGNED) DESC";
						}
					}
				}
			}

			if(is_admin() && !is_network_admin() && !empty($GLOBALS['pagenow']) && $GLOBALS['pagenow'] === 'users.php' && !empty($_GET['role']) && $_GET['role'] === 's2member_pending_deletion' && isset($query->query_vars) && empty($_REQUEST['orderby']) && empty($_REQUEST['s']))
			{
				//260828.0317 Pending Deletion is an action queue, so show the accounts waiting longest first by their actual EOT demotion time instead of WordPress's Username default.
				$processed_eot_key = esc_sql($wpdb->prefix.'s2member_last_auto_eot_processed_time');
				$query->query_from .= " LEFT JOIN `".$wpdb->usermeta."` `___s2_pending_order_processed` ON (`".$wpdb->users."`.`ID` = `___s2_pending_order_processed`.`user_id` AND `___s2_pending_order_processed`.`meta_key` = '".$processed_eot_key."')";
				$query->query_orderby = "ORDER BY CAST(`___s2_pending_order_processed`.`meta_value` AS UNSIGNED) ASC";
			}
			foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
			do_action("ws_plugin__s2member_after_users_list_search", get_defined_vars());
			unset($__refs, $__v);
		}

		/**
		 * Adds columns to the list of Users.
		 *
		 * @package s2Member\Users_List
		 * @since 3.5
		 *
		 * @attaches-to ``add_filter ("manage_users_columns");``
		 *
		 * @param array $cols Expects an array of columns to be passed through by the Filter.
		 *
		 * @return array Array of columns, merged with columns introduced by this routine.
		 */
		public static function users_list_cols($cols = array())
		{
			foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
			do_action("ws_plugin__s2member_before_users_list_cols", get_defined_vars());
			unset($__refs, $__v);

			$cols["s2member_registration_time"] = "Registration Date";

			if(apply_filters("ws_plugin__s2member_users_list_cols_display_paid_registration_times", FALSE))
				$cols["s2member_paid_registration_times"] = "Paid Registr. Date";

			$cols["s2member_subscr_id"] = "Paid Subscr. ID";

			if(!is_multisite() || !c_ws_plugin__s2member_utils_conds::is_multisite_farm() || is_main_site())
				$cols["s2member_ccaps"] = "Custom Capabilities";

			$cols["s2member_auto_eot_time"] = "EOT Time";
			//260822.1509 Keep the triggering EOT and its actual processing time separate; both remain optional history columns on the normal Users screen.
			$cols["s2member_last_auto_eot_time"] = "Last EOT";
			$cols["s2member_last_auto_eot_processed_time"] = "EOT Demotion";

			if($GLOBALS["WS_PLUGIN__"]["s2member"]["o"]["custom_reg_fields"])
				foreach(json_decode($GLOBALS["WS_PLUGIN__"]["s2member"]["o"]["custom_reg_fields"], TRUE) as $field)
				{
					$field_var      = preg_replace("/[^a-z0-9]/i", "_", strtolower($field["id"]));
					$field_id_class = preg_replace("/_/", "-", $field_var);

					$field_title                               = ucwords(preg_replace("/_/", " ", $field_var));
					$cols["s2member_custom_field_".$field_var] = $field_title;
				}

			$cols["s2member_login_counter"]   = "# Of Logins";
			$cols["s2member_last_login_time"] = "Last Login Time";

			foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
			do_action("ws_plugin__s2member_during_users_list_cols", get_defined_vars());
			unset($__refs, $__v);

			return apply_filters("ws_plugin__s2member_users_list_cols", $cols, get_defined_vars());
		}

		/**
		 * Re-adds required EOT columns late on s2Member's review views after column-management plugins have filtered the Users table.
		 *
		 * @package s2Member\Users_List
		 * @since 260826.0542
		 *
		 * @attaches-to ``add_filter("manage_users_columns");``
		 *
		 * @param array $cols User list columns after other plugins have filtered them.
		 *
		 * @return array User list columns with the required EOT review columns restored.
		 */
		public static function users_list_required_eot_cols($cols = array())
		{
			if(!is_admin() || empty($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'users.php')
				return $cols;

			$is_eot_current_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_current';
			$is_eot_previous_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_previous';
			$is_eot_review_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_review';
			$is_subscription_review_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'subscription_review';
			$is_pending_deletion_view = !empty($_GET['role']) && $_GET['role'] === 's2member_pending_deletion';

			//260828.0231 Restore only the columns required by each s2Member review view after Users-table customization plugins apply saved layouts.
			if($is_eot_current_view || $is_pending_deletion_view)
				$cols['s2member_auto_eot_time'] = 'EOT Time';

			if($is_eot_review_view)
				$cols['s2member_eot_review_reason'] = 'EOT Review Reason';

			if($is_subscription_review_view)
				$cols['s2member_subscription_review_reason'] = 'Subscription Review Reason';

			if($is_eot_previous_view || $is_pending_deletion_view)
			{
				$cols['s2member_last_auto_eot_time'] = 'Last EOT';
				$cols['s2member_last_auto_eot_processed_time'] = 'EOT Demotion';
			}
			return $cols;
		}

		/**
		 * Hides optional s2Member history columns by default on the Users screen.
		 *
		 * @package s2Member\Users_List
		 * @since 260822.1509
		 *
		 * @attaches-to ``add_filter("default_hidden_columns");``
		 *
		 * @param array     $hidden Default hidden column IDs.
		 * @param WP_Screen $screen Current screen object.
		 *
		 * @return array Filtered hidden column IDs.
		 */
		public static function users_list_default_hidden_cols($hidden = array(), $screen = NULL)
		{
			if(is_object($screen) && !empty($screen->id) && $screen->id === 'users')
			{
				//260822.1509 Preserve the normal Users table's compact default while leaving both EOT history columns available through Screen Options.
				$hidden[] = 's2member_last_auto_eot_time';
				$hidden[] = 's2member_last_auto_eot_processed_time';
				$hidden = array_values(array_unique($hidden));
			}
			return $hidden;
		}

		/**
		 * 260828.0231 Exposes the required End-of-Term columns in s2Member's Users review views.
		 *
		 * @package s2Member\Users_List
		 * @since 260822.1519
		 *
		 * @attaches-to ``add_filter("hidden_columns");``
		 *
		 * @param array     $hidden Hidden column IDs.
		 * @param WP_Screen $screen Current screen object.
		 *
		 * @return array Filtered hidden column IDs.
		 */
		public static function users_list_hidden_cols($hidden = array(), $screen = NULL)
		{
			if(is_object($screen) && !empty($screen->id) && $screen->id === 'users')
			{
				$is_eot_current_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_current';
				$is_eot_previous_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_previous';
				$is_subscription_review_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'subscription_review';
				$is_pending_deletion_view = !empty($_GET['role']) && $_GET['role'] === 's2member_pending_deletion';

				//261222.0300 Keep Subscription Review focused without changing the administrator's saved Users-screen column preferences.
				if($is_subscription_review_view)
					$hidden = array_merge($hidden, array('posts', 's2member_registration_time', 's2member_auto_eot_time', 's2member_login_counter', 's2member_last_login_time'));

				//260828.0231 Each review view forces only its primary timestamps visible; other Users columns continue to follow the administrator's Screen Options.
				if($is_eot_current_view)
					$hidden = array_diff($hidden, array('s2member_auto_eot_time'));
				else if($is_eot_previous_view)
					$hidden = array_diff($hidden, array('s2member_last_auto_eot_time', 's2member_last_auto_eot_processed_time'));
				else if($is_pending_deletion_view)
					$hidden = array_diff($hidden, array('s2member_auto_eot_time', 's2member_last_auto_eot_time', 's2member_last_auto_eot_processed_time'));

				$hidden = array_values($hidden);
			}
			return $hidden;
		}

		/**
		 * 260828.0231 Adds the Current and Previous End-of-Term reports to WordPress' native Users views.
		 *
		 * @package s2Member\Users_List
		 * @since 260822.1519
		 *
		 * @attaches-to ``add_filter("views_users");``
		 *
		 * @param array $views Native Users view links.
		 *
		 * @return array Filtered Users view links.
		 */
		public static function users_list_views($views = array())
		{
			global $wpdb;

			if(!is_admin() || is_network_admin() || empty($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'users.php')
				return $views;

			$is_eot_current_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_current';
			$is_eot_previous_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_previous';
			$is_eot_review_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_review';
			$is_subscription_review_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'subscription_review';
			$is_pending_deletion_view = !empty($_GET['role']) && $_GET['role'] === 's2member_pending_deletion';
			$current_eot_key = $wpdb->prefix.'s2member_auto_eot_time';
			$last_eot_key = $wpdb->prefix.'s2member_last_auto_eot_time';
			$processed_eot_key = $wpdb->prefix.'s2member_last_auto_eot_processed_time';
			$eot_review_key = $wpdb->prefix.'s2member_auto_eot_review';
			$subscription_review_key = $wpdb->prefix.'s2member_subscription_review';
			$subscr_id_key = $wpdb->prefix.'s2member_subscr_id';
			$signup_vars_key = $wpdb->prefix.'s2member_ipn_signup_vars';
			$has_current_eot_users = $is_eot_current_view || (bool)$wpdb->get_var($wpdb->prepare("SELECT 1 FROM `".$wpdb->usermeta."` WHERE `meta_key` = %s AND CAST(`meta_value` AS UNSIGNED) > 0 LIMIT 1", $current_eot_key));
			$has_subscription_review_users = $is_subscription_review_view || (bool)$wpdb->get_var($wpdb->prepare("SELECT 1 FROM `".$wpdb->usermeta."` WHERE `meta_key` = %s AND `meta_value` <> '' LIMIT 1", $subscription_review_key));
			if(!$has_subscription_review_users && empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['ipn_signup_vars_fallback'])) $has_subscription_review_users = (bool)$wpdb->get_var($wpdb->prepare("SELECT 1 FROM `".$wpdb->usermeta."` `r` WHERE `r`.`meta_key` = %s AND `r`.`meta_value` <> '' AND NOT EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `v` WHERE `v`.`user_id` = `r`.`user_id` AND `v`.`meta_key` = %s AND `v`.`meta_value` <> '') LIMIT 1", $subscr_id_key, $signup_vars_key));
			$has_eot_review_users = $is_eot_review_view || (bool)$wpdb->get_var($wpdb->prepare("SELECT 1 FROM `".$wpdb->usermeta."` WHERE `meta_key` = %s AND `meta_value` <> '' LIMIT 1", $eot_review_key));
			$has_previous_eot_users = $is_eot_previous_view || (bool)$wpdb->get_var($wpdb->prepare("SELECT 1 FROM `".$wpdb->usermeta."` WHERE `meta_key` IN (%s, %s) AND CAST(`meta_value` AS UNSIGNED) > 0 LIMIT 1", $last_eot_key, $processed_eot_key));

			if(($is_eot_current_view || $is_eot_previous_view || $is_eot_review_view || $is_subscription_review_view) && isset($views['all']))
				$views['all'] = str_replace(' class="current" aria-current="page"', '', $views['all']);

			//260828.0231 Keep each EOT report out of unused Users screens, while direct report URLs remain self-identifying even when the selected report is empty.
			if($has_current_eot_users)
			{
				$url = add_query_arg('s2member_view', 'eot_current', admin_url('users.php'));
				$views['s2member_eot_current'] = '<a href="'.esc_url($url).'"'.($is_eot_current_view ? ' class="current" aria-current="page"' : '').'>End-of-Term Current</a>';
			}

			if($has_previous_eot_users)
			{
				$url = add_query_arg('s2member_view', 'eot_previous', admin_url('users.php'));
				$views['s2member_eot_previous'] = '<a href="'.esc_url($url).'"'.($is_eot_previous_view ? ' class="current" aria-current="page"' : '').'>End-of-Term Previous</a>';
			}

			if($has_eot_review_users)
			{
				$url = add_query_arg('s2member_view', 'eot_review', admin_url('users.php'));
				$count = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `".$wpdb->usermeta."` WHERE `meta_key` = %s AND `meta_value` <> ''", $eot_review_key));
				$views['s2member_eot_review'] = '<a href="'.esc_url($url).'"'.($is_eot_review_view ? ' class="current" aria-current="page"' : '').'>End-of-Term Review <span class="count">('.number_format_i18n($count).')</span></a>';
			}

			if($has_subscription_review_users)
			{
				$url = add_query_arg('s2member_view', 'subscription_review', admin_url('users.php'));
				$views['s2member_subscription_review'] = '<a href="'.esc_url($url).'"'.($is_subscription_review_view ? ' class="current" aria-current="page"' : '').'>Subscription Review</a>';
			}

			$pending_deletion_view = isset($views['s2member_pending_deletion']) ? $views['s2member_pending_deletion'] : '';
			unset($views['s2member_pending_deletion']);
			$delete_behavior = isset($GLOBALS['WS_PLUGIN__']['s2member']['o']['membership_eot_behavior']) && $GLOBALS['WS_PLUGIN__']['s2member']['o']['membership_eot_behavior'] === 'delete';
			//260828.0337 WordPress's native role view already proves pending users exist; preserve it before any fallback query can inherit an active s2Member EOT report filter.
			$has_pending_deletion_users = $is_pending_deletion_view || (bool)$pending_deletion_view || (!$delete_behavior && (bool)get_users(array('role' => 's2member_pending_deletion', 'number' => 1, 'fields' => 'ID')));

			//260823.0130 Pending Deletion is useful navigation while "Delete" is configured or review work exists; hide the otherwise-empty role link without unregistering the role or affecting direct access.
			if($delete_behavior || $has_pending_deletion_users)
			{
				if(!$pending_deletion_view)
				{
					$url = add_query_arg('role', 's2member_pending_deletion', admin_url('users.php'));
					$pending_deletion_view = '<a href="'.esc_url($url).'"'.($is_pending_deletion_view ? ' class="current" aria-current="page"' : '').'>Pending Deletion <span class="count">(0)</span></a>';
				}
				$views['s2member_pending_deletion'] = $pending_deletion_view;
			}

			return $views;
		}

		/**
		 * 260828.0231 Explains the native Current and Previous End-of-Term Users views.
		 *
		 * @package s2Member\Users_List
		 * @since 260823.0302
		 *
		 * @attaches-to ``add_action("admin_notices");``
		 *
		 * @return null
		 */
		public static function users_list_eot_notice()
		{
			if(!is_admin() || is_network_admin() || empty($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'users.php' || empty($_GET['s2member_view']))
				return;

			if($_GET['s2member_view'] === 'subscription_review')
			{
				c_ws_plugin__s2member_admin_notices::display_admin_notice('This list includes members with subscription metadata that may need administrator review, including missing IPN Signup Vars and authenticated notifications rejected by custom-domain validation.');
			}
			else if($_GET['s2member_view'] === 'eot_current')
			{
				//260828.0358 Describe this as a user-facing list rather than WordPress's internal "view" terminology; oldest/overdue current EOTs remain first.
				c_ws_plugin__s2member_admin_notices::display_admin_notice('This list includes users with a current End-of-Term time, ordered by the earliest EOT Time first.');
			}
			else if($_GET['s2member_view'] === 'eot_review')
			{
				c_ws_plugin__s2member_admin_notices::display_admin_notice('This list includes members whose subscription cancellation reached End-of-Term processing, but a reliable EOT Time could not be determined. Their existing access is preserved until the case is reviewed.');
			}
			else if($_GET['s2member_view'] === 'eot_previous')
			{
				//260828.0358 Previous EOTs are processing-history records, so explain both the historical scope and the EOT Demotion ordering directly.
				c_ws_plugin__s2member_admin_notices::display_admin_notice('This list includes users who had an End-of-Term time before, ordered by the most recent EOT Demotion first.');
			}
		}

		/**
		 * Explains the native Pending Deletion role view.
		 *
		 * @package s2Member\Users_List
		 * @since 260822.1519
		 *
		 * @attaches-to ``add_action("admin_notices");``
		 *
		 * @return null
		 */
		public static function users_list_pending_deletion_notice()
		{
			if(!is_admin() || is_network_admin() || empty($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'users.php' || empty($_GET['role']) || $_GET['role'] !== 's2member_pending_deletion')
				return;

			//260828.0358 Describe Pending Deletion as a list rather than a WordPress "view," while explaining why these accounts remain available for administrator review.
			c_ws_plugin__s2member_admin_notices::display_admin_notice('This list includes accounts preserved in <strong>Pending Deletion</strong> after their membership access was removed at End-of-Term. Use WordPress\'s normal bulk Delete action when you are ready to delete them.');
		}

		/**
		 * Displays column data in the row of details.
		 *
		 * @package s2Member\Users_List
		 * @since 3.5
		 *
		 * @attaches-to ``add_filter ("manage_users_custom_column");``
		 *
		 * @param string     $val A value for this column, passed through by the Filter.
		 * @param string     $col The name of the column for which we might need to supply data for.
		 * @param int|string $user_id Expects a WordPress User ID, passed through by the Filter.
		 *
		 * @return string A column value introduced by this routine, or existing value, or, if empty, a dash.
		 */
		public static function users_list_display_cols($val = '', $col = '', $user_id = '')
		{
			static $user, $last_user_id; // Used internally for optimization.
			static $fields, $last_fields_id; // Used for optimization.

			foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
			do_action("ws_plugin__s2member_before_users_list_display_cols", get_defined_vars());
			unset($__refs, $__v);

			$user = (is_object($user) && $user_id === $last_user_id) ? $user : new WP_User ($user_id);

			if($col === "s2member_registration_time")
				$val = (($time = strtotime(get_date_from_gmt($user->user_registered)))) ? esc_html(date("D M jS, Y", $time)).'<br /><small>@ precisely '.esc_html(date("g:i a", $time)).'</small>' : "—";

			else if($col === "s2member_paid_registration_times")
			{
				$val = ""; // Initialize $val before we begin.
				if(is_array($v = get_user_option("s2member_paid_registration_times", $user_id)))
					foreach($v as $level => $time) // Go through each Paid Registration Time.
					{
						$time = strtotime(get_date_from_gmt(date("Y-m-d H:i:s", $time)));

						if($level === "level") // First Payment Time, regardless of Level.
							$val .= (($val) ? "<br />" : "").'<span title="'.esc_attr(date("D M jS, Y", $time)).' @ precisely '.esc_attr(date("g:i a", $time)).'">'.esc_html(date("D M jS, Y", $time)).'</span>';
						else if(preg_match("/^level([0-9]+)$/i", $level) && ($level = preg_replace("/^level/", "", $level)))
							$val .= (($val) ? "<br />" : "").'<small><em>@Level '.esc_html($level).': <span title="'.esc_attr(date("D M jS, Y", $time)).' @ precisely '.esc_attr(date("g:i a", $time)).'">'.esc_html(date("D M jS, Y", $time)).'</span></em></small>';
					}
			}
			else if($col === "s2member_subscr_id")
				$val = ($v = get_user_option("s2member_subscr_id", $user_id)) ? esc_html($v) : "—";

			else if($col === "s2member_subscription_review_reason")
			{
				$_items = array();
				$_subscr_id = (string)get_user_option('s2member_subscr_id', $user_id);
				if(empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['ipn_signup_vars_fallback']) && $_subscr_id !== '' && !is_array(get_user_option('s2member_ipn_signup_vars', $user_id))) $_items[] = '<strong>Missing IPN Signup Vars</strong><br /><small>Consider enabling the fallback to avoid missing events related to this subscription.</small>';
				$_reviews = get_user_option('s2member_subscription_review', $user_id);
				if(is_array($_reviews)) foreach($_reviews as $_gateway => $_subscriptions) if(is_array($_subscriptions)) foreach($_subscriptions as $_rid => $_review)
				{
					$_reason = !empty($_review['reason']) && $_review['reason'] === 'custom_missing' ? 'Missing custom value' : 'Different custom-value domain';
					$_items[] = '<strong>'.esc_html($_reason).'</strong> — '.esc_html(strtoupper((string)$_gateway)).' <code>'.esc_html((string)$_rid).'</code><br /><small>The authenticated notification matched this subscription ID but was not processed because legacy domain validation remains enabled.</small>';
				}
				$val = $_items ? implode('<br /><br />', $_items) : '—';
			}

			else if($col === "s2member_eot_review_reason")
			{
				$review = c_ws_plugin__s2member_utils_users::latest_user_eot_review($user_id);
				if($review)
				{
					$gateway = !empty($review['gateway']) ? strtoupper((string)$review['gateway']) : 'Subscription';
					$subscr_id = !empty($review['subscr_id']) ? (string)$review['subscr_id'] : '';
					$reason = (!empty($review['reason']) && $review['reason'] === 'eot_unresolved') ? 'A reliable EOT Time could not be determined.' : 'Subscription cancellation requires review.';
					$val = '<strong>'.esc_html($gateway).'</strong>'.($subscr_id !== '' ? '<br /><code>'.esc_html($subscr_id).'</code>' : '').'<br />'.esc_html($reason);
					if(!empty($review['api_debug'])) $val .= '<br /><small>'.esc_html((string)$review['api_debug']).'</small>';
				}
			}

			else if($col === "s2member_ccaps") // Custom Capabilities.
			{
				foreach($user->allcaps as $cap => $cap_enabled)
					if(preg_match("/^access_s2member_ccap_/", $cap))
						$ccaps[] = preg_replace("/^access_s2member_ccap_/", "", $cap);

				$val = (!empty($ccaps)) ? implode("<br />", $ccaps) : "—";
			}
			else if($col === "s2member_auto_eot_time")
				$val = ($v = get_user_option("s2member_auto_eot_time", $user_id)) ? date("D M jS, Y", (int)$v)."<br /><small>@ precisely ".date("g:i a", (int)$v)."</small>" : "—";

			else if($col === "s2member_last_auto_eot_time" || $col === "s2member_last_auto_eot_processed_time")
			{
				//260822.1509 Match the existing EOT Time presentation so current, triggering, and processed timestamps compare directly in the same Users table.
				$val = ($v = get_user_option($col, $user_id)) ? date("D M jS, Y", (int)$v)."<br /><small>@ precisely ".date("g:i a", (int)$v)."</small>" : "—";
			}

			else if(preg_match("/^s2member_custom_field_/", $col))
			{
				if(!$last_fields_id || $last_fields_id !== $user_id)
					$fields = get_user_option("s2member_custom_fields", $user_id);

				$field_var = preg_replace("/^s2member_custom_field_/", "", $col);

				if(isset ($fields[$field_var]) && is_string($fields[$field_var]) && preg_match("/^http(s?)\:/i", $fields[$field_var]))
					$val = '<a href="'.esc_attr($fields[$field_var]).'" target="_blank">'.esc_html(substr($fields[$field_var], strpos($fields[$field_var], ":") + 3, 25)."...").'</a>';

				else if(isset ($fields[$field_var]) && is_array($fields[$field_var]) && !empty($fields[$field_var]))
					$val = preg_replace("/-\|br\|-/", "<br />", esc_html(implode("-|br|-", $fields[$field_var])));

				else if(isset ($fields[$field_var]) && is_string($fields[$field_var]) && strlen($fields[$field_var]))
					$val = esc_html($fields[$field_var]);

				$last_fields_id = $user_id; // Record this.
			}
			else if($col === "s2member_login_counter")
				$val = ($v = get_user_option("s2member_login_counter", $user_id)) ? esc_html($v) : "—";

			else if($col === "s2member_last_login_time")
			{
				if(($time = get_user_option("s2member_last_login_time", $user_id)))
				{
					$time = strtotime(get_date_from_gmt(date("Y-m-d H:i:s", $time)));
					$val  = esc_html(date("D M jS, Y", $time)).'<br /><small>@ precisely '.esc_html(date("g:i a", $time)).'</small>';
				}
				else $val = "—"; // Not applicable (we've never recorded them logging into the site).
			}
			$last_user_id = $user_id; // Record this for internal optimizations.

			return apply_filters("ws_plugin__s2member_users_list_display_cols", ((strlen((string) $val)) ? $val : "—"), get_defined_vars());
		}



		/** Recommends existing legacy compatibility settings only when affected subscriptions are present. */
		public static function subscription_review_admin_notice()
		{
			global $wpdb;
			if(!is_admin() || is_network_admin() || !current_user_can('edit_users') || (defined('DOING_AJAX') && DOING_AJAX)) return;
			$review_url = add_query_arg('s2member_view', 'subscription_review', admin_url('users.php'));
			$settings_url = admin_url('admin.php?page=ws-plugin--s2member-paypal-ops');
			$subscr_id_key = $wpdb->prefix.'s2member_subscr_id'; $signup_vars_key = $wpdb->prefix.'s2member_ipn_signup_vars'; $review_key = $wpdb->prefix.'s2member_subscription_review';
			$missing = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `".$wpdb->usermeta."` `s` WHERE `s`.`meta_key` = %s AND `s`.`meta_value` <> '' AND NOT EXISTS (SELECT 1 FROM `".$wpdb->usermeta."` `v` WHERE `v`.`user_id` = `s`.`user_id` AND `v`.`meta_key` = %s AND `v`.`meta_value` <> '')", $subscr_id_key, $signup_vars_key));
			$rejected = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `".$wpdb->usermeta."` WHERE `meta_key` = %s AND `meta_value` <> ''", $review_key));
			if($missing && empty($GLOBALS['WS_PLUGIN__']['s2member']['o']['ipn_signup_vars_fallback']))
				c_ws_plugin__s2member_admin_notices::display_branded_notice('s2Member: Missing Subscription Signup Information', number_format_i18n($missing).' member'.($missing === 1 ? ' has' : 's have').' a subscription ID but no stored IPN Signup Vars. Consider enabling the IPN Signup Vars fallback to avoid missing events related to these subscriptions.<br /><a href="'.esc_url($review_url).'">Review affected members</a> &nbsp;|&nbsp; <a href="'.esc_url($settings_url).'">Review IPN settings</a>');
			if($rejected)
				c_ws_plugin__s2member_admin_notices::display_branded_notice('s2Member: Subscription Notifications Requiring Review', number_format_i18n($rejected).' member'.($rejected === 1 ? ' has' : 's have').' an authenticated notification that matched an existing subscription ID but could not be processed because its custom value was missing or used a different domain. The existing validation policy has not been bypassed.<br /><a href="'.esc_url($review_url).'">Review affected members</a> &nbsp;|&nbsp; <a href="'.esc_url($settings_url).'">Review domain validation settings</a>');
		}

		/** Displays a dismissible branded notice while unresolved cancellation EOT reviews exist. */
		public static function eot_review_admin_notice()
		{
			global $wpdb;
			if(!is_admin() || is_network_admin() || !current_user_can('edit_users') || (defined('DOING_AJAX') && DOING_AJAX)) return;
			$key = $wpdb->prefix.'s2member_auto_eot_review';
			$user_ids = $wpdb->get_col($wpdb->prepare("SELECT `user_id` FROM `".$wpdb->usermeta."` WHERE `meta_key` = %s AND `meta_value` <> ''", $key));
			if(!$user_ids) return;
			$latest = array(); $latest_user_id = 0;
			foreach($user_ids as $_user_id)
			{
				$_review = c_ws_plugin__s2member_utils_users::latest_user_eot_review((int)$_user_id);
				if($_review && (empty($latest) || (int)$_review['updated_at'] > (int)$latest['updated_at'])) { $latest = $_review; $latest_user_id = (int)$_user_id; }
			}
			if(!$latest) return;
			$signature = (string)$latest['incident_id'];
			if((string)get_user_option('s2member_eot_review_notice_dismissed', get_current_user_id()) === $signature) return;
			$dismiss_url = wp_nonce_url(add_query_arg(array('s2member-dismiss-eot-review-notice' => rawurlencode($signature)), admin_url()), 's2member-dismiss-eot-review-notice');
			$review_url = add_query_arg('s2member_view', 'eot_review', admin_url('users.php'));
			$_user = get_userdata($latest_user_id);
			$_who = $_user ? $_user->user_login : 'User #'.$latest_user_id;
			$_when = !empty($latest['updated_at']) ? date_i18n('M j, Y @ g:i a', (int)$latest['updated_at']) : '';
			$message = number_format_i18n(count($user_ids)).' member'.(count($user_ids) === 1 ? ' has' : 's have').' a subscription cancellation for which a reliable EOT Time could not be determined.';
			$message .= '<br /><small>Latest: '.esc_html($_who).' — '.esc_html(strtoupper((string)$latest['gateway'])).($_when ? ' — '.esc_html($_when) : '').'</small>';
			$message .= '<br /><a href="'.esc_url($review_url).'">Review affected members</a>';
			c_ws_plugin__s2member_admin_notices::display_branded_notice('s2Member: End-of-Term Review Required', $message, FALSE, $dismiss_url);
		}

		/** Dismisses the current EOT-review incident for this administrator only. */
		public static function dismiss_eot_review_admin_notice()
		{
			if(!is_admin() || !current_user_can('edit_users') || empty($_GET['s2member-dismiss-eot-review-notice'])) return;
			check_admin_referer('s2member-dismiss-eot-review-notice');
			$signature = sanitize_text_field(wp_unslash($_GET['s2member-dismiss-eot-review-notice']));
			if($signature !== '') update_user_option(get_current_user_id(), 's2member_eot_review_notice_dismissed', $signature);
			wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url()); exit;
		}

		/**
		 * Tells WordPress certain fields s2Member adds are sortable
		 *
		 * @package s2Member\Users_List
		 * @since 140518
		 *
		 * @attaches-to ``add_filter ("manage_users_sortable_columns");``
		 *
		 * @param array $columns An array of sortable user list columns.
		 *
		 * @return array The input array after having been filtered here.
		 */
		public static function users_list_add_sortable($columns = array())
		{
			if(!empty($_REQUEST['s']))
				return $columns;

			$is_eot_current_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_current';
			$is_eot_previous_view = !empty($_GET['s2member_view']) && $_GET['s2member_view'] === 'eot_previous';
			$is_pending_deletion_view = !empty($_GET['role']) && $_GET['role'] === 's2member_pending_deletion';
			if($is_eot_current_view || $is_eot_previous_view || $is_pending_deletion_view)
			{
				//260828.0317 WordPress normally marks Username as initially sorted; each EOT review view instead exposes its own default timestamp and direction in the native header state.
				foreach($columns as $_column_key => $_column_data)
					if(is_array($_column_data) && isset($_column_data[4]))
						$columns[$_column_key][4] = false;
			}

			$columns['s2member_registration_time']               = 's2member_registration_time';
			$columns['s2member_subscr_id']                       = 's2member_subscr_id';
			$columns['s2member_auto_eot_time']                   = $is_eot_current_view ? array('s2member_auto_eot_time', false, 'EOT Time', 'Table ordered by current End-of-Term time.', 'asc') : 's2member_auto_eot_time';
			$columns['s2member_last_auto_eot_time']              = 's2member_last_auto_eot_time';
			$columns['s2member_last_auto_eot_processed_time']    = $is_eot_previous_view ? array('s2member_last_auto_eot_processed_time', false, 'EOT Demotion', 'Table ordered by End-of-Term demotion time.', 'desc') : ($is_pending_deletion_view ? array('s2member_last_auto_eot_processed_time', false, 'EOT Demotion', 'Table ordered by End-of-Term demotion time.', 'asc') : 's2member_last_auto_eot_processed_time');
			$columns['s2member_login_counter']                   = 's2member_login_counter';
			$columns['s2member_last_login_time']                 = 's2member_last_login_time';

			return $columns;
		}

		/**
		 * Alters WP_Query object to make custom columns sortable
		 *
		 * @package s2Member\Users_List
		 * @since 140518
		 *
		 * @attaches-to ``add_filter ("pre_user_query");``
		 *
		 * @param WP_User_Query $query `WP_Query` Object passed from WordPress
		 */
		public static function users_list_make_sortable($query)
		{
			if(!is_admin()
			   || empty($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'users.php'
			   || !isset ($query->query_vars) || !empty($_REQUEST['s'])
			) return;

			global $wpdb;
			/** @var $wpdb wpdb */
			$vars = $query->query_vars;

			switch($vars['orderby'])
			{
				// This isn't a usermeta value, so we don't need to `LEFT JOIN` here.
				case 's2member_registration_time':
					$query->query_orderby = "ORDER BY CAST(`user_registered` AS UNSIGNED) ".$vars['order'];
					break;

				// s2Member Subscription ID can contain non-integer characters. We don't `CAST` this value as `UNSIGNED`
				case 's2member_subscr_id':
					$query->query_from .= " LEFT JOIN `".$wpdb->usermeta."` `___m` ON (`".$wpdb->users."`.`ID` = `___m`.`user_id` AND `___m`.`meta_key` = '".esc_sql($wpdb->prefix.$vars['orderby'])."')";
					$query->query_orderby = "ORDER BY `___m`.`meta_value` ".$vars['order'];
					break;

				case 's2member_auto_eot_time':
				case 's2member_last_auto_eot_time':
				case 's2member_last_auto_eot_processed_time':
				case 's2member_login_counter':
				case 's2member_last_login_time':
					$query->query_from .= " LEFT JOIN `".$wpdb->usermeta."` `___m` ON (`".$wpdb->users."`.`ID` = `___m`.`user_id` AND `___m`.`meta_key` = '".esc_sql($wpdb->prefix.$vars['orderby'])."')";
					$query->query_orderby = "ORDER BY CAST(`___m`.`meta_value` AS UNSIGNED) ".$vars['order'];
					break;
			}
		}
	}
}
