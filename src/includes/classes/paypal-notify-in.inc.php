<?php
// @codingStandardsIgnoreFile
/**
 * s2Member's PayPal IPN handler (inner processing routines).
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
 * @package s2Member\PayPal
 * @since 3.5
 */
if(!defined('WPINC')) // MUST have WordPress.
	exit ('Do not access this file directly.');

if(!class_exists('c_ws_plugin__s2member_paypal_notify_in'))
{
	/**
	 * s2Member's PayPal IPN handler (inner processing routines).
	 *
	 * @package s2Member\PayPal
	 * @since 3.5
	 */
	class c_ws_plugin__s2member_paypal_notify_in
	{
		//260907.2110 TO-DO: Before final PayPal Standard deprecation, review IPN/return replay protection against the shared fulfillment/dedupe invariants; provider-hosted button creation itself does not need Gateway Checkout creation orchestration.
		/**
		 * Handles PayPal IPN processing.
		 *
		 * These same routines also handle s2Member Pro/PayPal Pro operations;
		 * giving you the ability *(as needed)* to Hook into these routines using
		 * WordPress Hooks/Filters; as seen in the source code below.
		 *
		 * Please do NOT modify the source code directly.
		 * Instead, use WordPress Hooks/Filters.
		 *
		 * For example, if you'd like to add your own custom conditionals, use:
		 * ``add_filter ('ws_plugin__s2member_during_paypal_notify_conditionals', 'your_function');``
		 *
		 * @package s2Member\PayPal
		 * @since 3.5
		 *
		 * @attaches-to ``add_action('init');``
		 */
		public static function paypal_notify()
		{
			//261114.2346 The public HTTP entrypoint alone owns response headers, output buffers, and exit().
			//261114.2346 Keep the authenticated processing core callable without terminating its caller; 200 is not proof that every side effect completed.
			$outcome = self::paypal_notify_process();
			if(!is_array($outcome))
				return; // No Notify endpoint request; the legacy after-notify hook already ran.

			if($outcome['code'] === 403 || $outcome['code'] === 409 || $outcome['code'] === 503)
			{
				status_header($outcome['code']);
				header('Content-Type: text/plain; charset=UTF-8');
				exit($outcome['body']);
			}

			$paypal = $outcome['paypal'];
			/*
			260322 Log effective response state before/after forcing a 200.
			Output response headers & content body.
			*/
			$paypal['s2member_log'][] = 'Pre-response `headers_sent`: '.((headers_sent($headers_sent_file, $headers_sent_line)) ? 'yes @ '.$headers_sent_file.':'.$headers_sent_line : 'no');
			$paypal['s2member_log'][] = 'Pre-response `http_response_code()`: '.((function_exists('http_response_code')) ? (string)http_response_code() : 'n/a');
			$paypal['s2member_log'][] = 'Pre-response headers: '.var_export(headers_list(), TRUE);

			while(@ob_end_clean()); // Clean output buffers in the HTTP wrapper, never in the reusable processing core.

			if(function_exists('http_response_code'))
				http_response_code(200);

			if(!empty($_SERVER['SERVER_PROTOCOL']))
				header($_SERVER['SERVER_PROTOCOL'].' 200 OK', TRUE, 200);
			else
				header('HTTP/1.1 200 OK', TRUE, 200);

			status_header(200); // OK status code.
			header('Content-Type: text/plain; charset=UTF-8');

			$paypal['s2member_log'][] = 'Post-response `http_response_code()`: '.((function_exists('http_response_code')) ? (string)http_response_code() : 'n/a');
			$paypal['s2member_log'][] = 'Post-response headers: '.var_export(headers_list(), TRUE);

			exit($outcome['body']);
		}

		/**
		 * Process a Notify request without sending an HTTP response or exiting.
		 *
		 * //261114.2346 Preserve the original hooks, per-request variables, authentication, logging, and gateway conditionals.
		 * //261114.2346 Callers must still provide a legitimate request context; this method does not bypass gateway verification.
		 *
		 * @since 261114.2346
		 * @return array|null HTTP outcome with code/body (and verified processing log for 200), or null when no Notify request ran.
		 */
		public static function paypal_notify_process()
		{
			global $current_site, $current_blog;

			do_action('ws_plugin__s2member_before_paypal_notify', get_defined_vars());

			//260831.0135 Normalize optional s2Member proxy fields once; direct PayPal IPNs omit them, while proxied gateway integrations provide strings.
			if(!isset($_REQUEST['s2member_paypal_proxy']) || !is_string($_REQUEST['s2member_paypal_proxy']))
				$_REQUEST['s2member_paypal_proxy'] = '';
			if(!isset($_REQUEST['s2member_paypal_proxy_use']) || !is_string($_REQUEST['s2member_paypal_proxy_use']))
				$_REQUEST['s2member_paypal_proxy_use'] = '';

			if(!empty($_GET['s2member_paypal_notify']) && ($GLOBALS['WS_PLUGIN__']['s2member']['o']['paypal_business'] || !empty($_REQUEST['s2member_paypal_proxy'])))
			{
				@ignore_user_abort(TRUE); // Important. Continue processing even if/when the connection is broken by the sending party.

				include_once ABSPATH.'wp-admin/includes/admin.php'; // Get administrative functions. Needed for `wp_delete_user()`.

				$email_configs_were_on = c_ws_plugin__s2member_email_configs::email_config_status(); // Filters on?
				c_ws_plugin__s2member_email_configs::email_config_release(); // Release s2Member Filters.

				$paypal = array(); // Initialize PayPal array; verified proxy aliases are established only after authentication.
				$paypal = c_ws_plugin__s2member_paypal_utilities::paypal_postvars();

				//261116.0327 A previously completed identical signed message needs an acknowledgment, not repeated hooks.
				if(c_ws_plugin__s2member_paypal_utilities::paypal_proxy_v2_completed_replay())
				{
					if($email_configs_were_on)
						c_ws_plugin__s2member_email_configs::email_config();
					return array('code' => 200, 'body' => '', 'paypal' => array('s2member_log' => array('Previously completed signed delivery.')));
				}

				if(is_array($paypal) && ($_paypal = $paypal) && ($_paypal_s = serialize($_paypal)))
				{
					//261113.1000 Only verified internal handler decisions may request delivery retry; never accept this control field from a native IPN or proxy payload.
					unset($paypal['s2member_notification_retry_error'], $paypal['s2member_eot_delivery_status']);
					$paypal['s2member_log'][] = 'IPN received on: '.date('D M j, Y g:i:s a T');
					$paypal['s2member_log'][] = 's2Member POST vars verified '.((!empty($paypal['proxy_verified'])) ? 'with a Proxy Key' : 'through a POST back to PayPal.');

					$payment_status_issues = '/^(failed|denied|expired|refunded|partially_refunded|reversed|reversal|canceled_reversal|voided)$/i';

					//261110.1954 Use the authenticated source, not an unverified proxy label supplied beside a PayPal IPN.
					$paypal['subscr_gateway'] = (!empty($paypal['proxy_verified']) && is_string($paypal['proxy_verified'])) ? esc_html(trim(stripslashes($paypal['proxy_verified']))) : 'paypal';
					if(in_array($paypal['subscr_gateway'], array('alipay', 'stripe', 'authnet', 'clickbank', 'ccbill', 'google'), TRUE))
						${$paypal['subscr_gateway']} = & $paypal; // Preserve existing proxy gateway aliases, but only for verified proxies.

					//261110.1954 Native PayPal verification does not authenticate accompanying s2Member-specific proxy metadata.
					if(empty($paypal['proxy_verified']))
					{
						foreach(array('s2member_paypal_proxy', 's2member_paypal_proxy_use', 's2member_paypal_proxy_coupon', 's2member_paypal_proxy_return_url', 's2member_paypal_proxy_verification') as $_unverified_proxy_field)
							unset($_REQUEST[$_unverified_proxy_field]);
						unset($_unverified_proxy_field);
						//261209.1734 Native PayPal IPN does not authenticate s2Member's locally resolved calendar offer.
						foreach(array_keys($paypal) as $_calendar_key)
							if(strpos((string)$_calendar_key, 's2cal_') === 0) unset($paypal[$_calendar_key]);
						unset($_calendar_key);
					}

					$coupon = (!empty($_REQUEST['s2member_paypal_proxy_coupon']) && is_array($_REQUEST['s2member_paypal_proxy_coupon'])) ? stripslashes_deep($_REQUEST['s2member_paypal_proxy_coupon']) : array();
					$coupon = (isset($coupon['full_coupon_code'], $coupon['coupon_code'], $coupon['affiliate_id']) && is_string($coupon['full_coupon_code']) && is_string($coupon['coupon_code']) && is_string($coupon['affiliate_id'])) ? $coupon : array('full_coupon_code' => '', 'coupon_code' => '', 'affiliate_id' => '');
					$coupon = c_ws_plugin__s2member_utils_strings::strip_php_tags_deep($coupon); //260910.2249 Normalize proxy coupon data consistently with other notification values.

					if(!empty($paypal['txn_type']) && $paypal['txn_type'] === 'merch_pmt')
						// This is mostly irrelevant, but it helps to keep the logs cleaner.
						sleep(15); // Wait for Pro-Form procesing to complete.

					if(empty($paypal['custom']) && !empty($paypal['recurring_payment_id'])) // Recurring Profile ID.
						$paypal['custom'] = c_ws_plugin__s2member_utils_users::get_user_custom_with($paypal['recurring_payment_id']);

					else if(empty($paypal['custom']) && !empty($paypal['mp_id'])) // Billing Agreement ID.
						$paypal['custom'] = c_ws_plugin__s2member_utils_users::get_user_custom_with($paypal['mp_id']);

					//250522 At least set it to an empty string.
					else if(empty($paypal['custom']))
						$paypal['custom'] = '';
					
					//261110.2142 A PayPal VERIFIED postback does not itself prove that receiver_email/receiver_id belongs to this site's merchant.
					$recipient_verified = !empty($paypal['proxy_verified']) || c_ws_plugin__s2member_paypal_utilities::paypal_ipn_recipient_matches($paypal);

					//260910.0356 Resolve the expected host consistently across different web-server request environments.
					$ipn_host = (!empty($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])) ? preg_replace('/\:([0-9]+)$/', '', $_SERVER['HTTP_HOST']) : (string)parse_url(home_url('/'), PHP_URL_HOST);

					//250606 Added option to skip domain validation.
					if ($recipient_verified && ($GLOBALS['WS_PLUGIN__']['s2member']['o']['skip_ipn_domain_validation']
					|| ($ipn_host !== '' && !empty($paypal['custom']) && c_ws_plugin__s2member_paypal_utilities::paypal_custom_origin_matches($paypal['custom'], $ipn_host))))
					{
						if ($GLOBALS['WS_PLUGIN__']['s2member']['o']['skip_ipn_domain_validation']) 
							$paypal['s2member_log'][] = 's2Member originating domain validation was skipped.';
						else
							$paypal['s2member_log'][] = 's2Member originating domain (`$_SERVER["HTTP_HOST"]`) validated.';

						foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
						if(!apply_filters('ws_plugin__s2member_during_paypal_notify_conditionals', FALSE, get_defined_vars()))
						{
							unset($__refs, $__v); // From the filter above.

							if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_virtual_terminal::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_express_checkout::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_cart::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_send_money::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_web_accept_sp::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_wa_ccaps_wo_level::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_subscr_or_wa_w_level::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_rec_profile_creation_w_level::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_subscr_modify_w_level::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_payment_w_level::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_payment_failed_w_level::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_cancellation_w_level::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_eots_w_level::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_sp_refund_reversal::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else if(($_paypal_cp = c_ws_plugin__s2member_paypal_notify_in_billing_agreement_signup::cp(get_defined_vars())))
								$paypal = $_paypal_cp;

							else // Ignoring this IPN request. The txn_type/status does NOT require any action.
								$paypal['s2member_log'][] = 'Ignoring this IPN request. The `txn_type/status` does NOT require any action on the part of s2Member.';
						}
						else unset($__refs, $__v); // Else a custom conditional has been applied by Filters.
					}
					else if(!$recipient_verified)
						$paypal['s2member_log'][] = 'Unable to verify the PayPal payment recipient against this site\'s configured PayPal account. No membership action was taken.';


					else
					{
						//261221.0800 Keep legacy custom-domain validation unchanged, but surface authenticated notifications for an exact known subscription instead of silently losing the association.
						$_review_subscr_id = !empty($paypal['subscr_id']) ? (string)$paypal['subscr_id'] : (!empty($paypal['recurring_payment_id']) ? (string)$paypal['recurring_payment_id'] : (!empty($paypal['mp_id']) ? (string)$paypal['mp_id'] : ''));
						$_review_user_id = $_review_subscr_id !== '' ? (int)c_ws_plugin__s2member_utils_users::get_user_id_with($_review_subscr_id) : 0;
						if($_review_user_id)
						{
							$_review_reason = empty($paypal['custom']) ? 'custom_missing' : 'custom_domain_mismatch';
							c_ws_plugin__s2member_utils_users::set_user_subscription_review($_review_user_id, (string)$paypal['subscr_gateway'], $_review_subscr_id, array('reason' => $_review_reason, 'custom' => (string)$paypal['custom'], 'txn_type' => !empty($paypal['txn_type']) ? (string)$paypal['txn_type'] : ''));
							$paypal['s2member_log'][] = 'Authenticated notification matched an existing subscription ID but failed custom-domain validation; flagged for administrator review. No membership action was taken.';
						}

						if($_review_user_id)
							$paypal['s2member_log'][] = 'Originating domain validation failed for a notification whose subscription ID matches an existing account.';
						else if(!empty($paypal['txn_type']) && preg_match('/^recurring_payment_profile_cancel$/i', $paypal['txn_type']))
						{
							$paypal['s2member_log'][] = 'Transaction type (`recurring_payment_profile_cancel`), but there is no match to an existing account; so verification of `$_SERVER["HTTP_HOST"]` was not possible.';
							$paypal['s2member_log'][] = 'It\'s likely this account was just upgraded/downgraded by s2Member Pro; so the Subscr. ID has probably been updated on-site; nothing to worry about here.';
						}
						else if(!empty($paypal['txn_type']) && preg_match('/^recurring_/i', $paypal['txn_type']))
							$paypal['s2member_log'][] = 'Transaction type (`^recurring_?`), but there is no match to an existing account; so verification of `$_SERVER["HTTP_HOST"]` was not possible.';
						else
							$paypal['s2member_log'][] = 'Unable to verify `$_SERVER["HTTP_HOST"]`. Please check the `custom` value in your Button Code. It MUST start with your domain name.';
					}
				}
				else // Extensive log reporting here. This is an area where many site owners find trouble. Depending on server configuration; remote HTTPS connections may fail.
				{
					//261115.0020 Invalid verification can return FALSE; normalize it before appending diagnostic entries.
					if($paypal === false)
						$paypal = array();

					if (!empty($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_SERVER['HTTP_USER_AGENT'])) {
						if (preg_match('/(msie|trident|gecko|webkit|presto|konqueror|playstation)[\/ ]([0-9\.]+)/i', $_SERVER['HTTP_USER_AGENT'])) {
							$paypal['s2member_indicator'] = 'This PayPal IPN Handler by s2Member® is active & listening.';
						}
					}
					$paypal['s2member_log'][] = 'Unable to verify $_POST vars. This is most likely related to an invalid configuration of s2Member, or a problem with server compatibility.';
					$paypal['s2member_log'][] = 'Please see this KB article: `http://www.s2member.com/kb/server-scanner/`. We suggest that you run the s2Member Server Scanner.';
					$paypal['s2member_log'][] = var_export($_REQUEST, TRUE); // Recording _POST + _GET vars for analysis and debugging.
				}
				if($email_configs_were_on) // Back on?
					c_ws_plugin__s2member_email_configs::email_config();
				/*
				Add IPN proxy (when available) to the ``$paypal`` array.
				*/
				if(!empty($_REQUEST['s2member_paypal_proxy']))
					$paypal['s2member_paypal_proxy'] = esc_html(trim(stripslashes((string)$_REQUEST['s2member_paypal_proxy'])));
				/*
				Add IPN proxy use vars (when available) to the ``$paypal`` array.
				*/
				if(!empty($_REQUEST['s2member_paypal_proxy_use']))
					$paypal['s2member_paypal_proxy_use'] = esc_html(trim(stripslashes((string)$_REQUEST['s2member_paypal_proxy_use'])));
				/*
				Add IPN proxy coupon vars (when available) to the ``$paypal`` array.
				*/
				if(!empty($_REQUEST['s2member_paypal_proxy_coupon']))
					$paypal['s2member_paypal_proxy_coupon'] = stripslashes_deep((array)$_REQUEST['s2member_paypal_proxy_coupon']);
				/*
				Also add IPN proxy self-verification (when available) to the ``$paypal`` array.
				*/
				if(!empty($_REQUEST['s2member_paypal_proxy_verification']))
					$paypal['s2member_paypal_proxy_verification'] = esc_html(trim(stripslashes((string)$_REQUEST['s2member_paypal_proxy_verification'])));
				/*
				Log this IPN post-processing event now.
				*/
				//261113.1000 Snapshot a single retry decision for both failed durable intake and unfinished legacy transactions, before by-reference post-notification hooks.
				$notification_retry_required = !empty($paypal['s2member_notification_retry_error']);
				c_ws_plugin__s2member_utils_logs::log_entry('gateway-core-ipn', $paypal);
				//261116.0327 Invalid and uncertain signed messages must not invoke application post-notification hooks.
				$proxy_v2_rejection_status = c_ws_plugin__s2member_paypal_utilities::paypal_proxy_v2_rejection_status();
				if($proxy_v2_rejection_status === 403 || $proxy_v2_rejection_status === 409)
					return array('code' => $proxy_v2_rejection_status, 'body' => 'Signed payment notification was not accepted.');
				/*
				Hook during core IPN post-processing might be useful for developers.
				*/
				foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
				do_action('ws_plugin__s2member_during_paypal_notify', get_defined_vars());
				unset($__refs, $__v);
				//261113.1000 Neither an incomplete durable enqueue nor an occupied legacy transaction lock warrants HTTP 200.
				if($notification_retry_required)
				{
					//261114.2346 Preserve 503 until the processing core can report durable, per-effect recovery outcomes.
					return array('code' => 503, 'body' => 'Temporary payment notification processing failure.');
				}
				//261116.0327 Only after local handlers and hooks return successfully may the signed delivery be completed.
				if(!c_ws_plugin__s2member_paypal_utilities::paypal_proxy_v2_complete_claim())
					return array('code' => 503, 'body' => 'Signed payment notification completion could not be recorded.');

				//261114.2346 Preserve historical return-URL/indicator bodies without emitting headers or terminating an in-process caller.
				$body = '';
				if(!empty($paypal['s2member_paypal_proxy_return_url']))
				{
					$body = $paypal['s2member_paypal_proxy_return_url'];
					if(preg_match('/^https?%3A/ui', $body))
						$body = urldecode($body); // See: <https://github.com/websharks/s2member/issues/1024>.
				}
				else if(!empty($paypal['s2member_indicator']))
					$body = $paypal['s2member_indicator'];

				return array('code' => 200, 'body' => $body, 'paypal' => $paypal);
			}
			foreach(array_keys(get_defined_vars()) as $__v) $__refs[$__v] =& $$__v;
			do_action('ws_plugin__s2member_after_paypal_notify', get_defined_vars());
			unset($__refs, $__v);
		}
	}
}
