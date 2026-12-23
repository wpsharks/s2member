<?php
// @codingStandardsIgnoreFile
/**
 * Shared administrative webhook reconciliation state.
 * @package s2Member\Utilities
 */
if(!defined('WPINC'))
	exit('Do not access this file directly.');

if(!class_exists('c_ws_plugin__s2member_utils_webhooks'))
{
	class c_ws_plugin__s2member_utils_webhooks
	{
		/** Whether automatic reconciliation may run on this admin request. */
		public static function admin_request()
		{
			return is_admin() && !is_network_admin() && current_user_can('manage_options') && current_user_can('create_users')
			       && !(defined('DOING_AJAX') && DOING_AJAX) && !(defined('DOING_CRON') && DOING_CRON)
			       && !empty($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'GET'
			       && empty($_GET['s2member_ppco_webhook'])
			       && (!is_multisite() || is_super_admin());
		}

		/** Fingerprint the local requirements, endpoint and credentials, never the remote event selection. */
		public static function fingerprint($events, $identity)
		{
			$events = array_values(array_unique($events));
			sort($events, SORT_STRING);
			return hash_hmac('sha256', serialize(array($events, $identity)), wp_salt('auth'));
		}

		/** Return a validated event list, or FALSE for a malformed provider response. */
		public static function event_union($required, $existing)
		{
			if(!is_array($existing))
				return FALSE;
			foreach($existing as $event)
				if(!is_string($event) || $event === '')
					return FALSE;
			//261213.0015 Preserve wildcard subscriptions and any events selected by the administrator.
			return in_array('*', $existing, TRUE) ? $existing : array_values(array_unique(array_merge($existing, $required)));
		}

		/** Read site-local reconciliation state without making a provider request. */
		public static function state($scope)
		{
			return (array)get_option('ws_plugin__s2member_webhook_sync_'.$scope, array());
		}

		/** Human-readable, credential-free explanation of an unsuccessful verification. */
		public static function reason($reason)
		{
			$messages = array(
				'missing_credentials' => 'Save the gateway API credentials first.',
				'credential_mode_mismatch' => 'The test/live API keys do not match.',
				'missing_endpoint' => 'No matching webhook was found. Create one or check the webhook URL.',
				'ambiguous_endpoint' => 'More than one matching webhook was found. Review the matching endpoints.',
				'selection_required' => 'Select the webhook s2Member should maintain.',
				'invalid_selection' => 'The selected webhook is no longer in the verified list. Find matching webhooks again.',
				'explicit_events_required' => 'Some required events need explicit selection in Stripe. Review the event selection in your Stripe Dashboard.',
				'endpoint_mismatch' => 'The stored webhook could not be verified for this site. Check its ID and URL in your gateway dashboard.',
				'endpoint_mismatch_or_disabled' => 'The webhook is disabled or does not match this site and account environment.',
				'https_required' => 'An HTTPS webhook URL is required for automatic creation.',
				'external_signing_secret' => 'A custom signing-secret filter is active. Create the endpoint and configure its signing secret manually.',
				'discovery_failed' => 'The gateway did not return a valid webhook list.',
				'discovery_incomplete' => 'The webhook list could not be fully checked.',
				'invalid_endpoint' => 'The gateway did not return a valid webhook ID.',
				'invalid_events' => 'The gateway did not return a valid event list.',
				'create_failed' => 'The gateway did not confirm webhook creation.',
				'update_failed' => 'The gateway did not accept the event update.',
				'verification_failed' => 'The gateway did not confirm the expected saved event list.',
				'provider_error' => 'The gateway API request failed. Check your credentials, permissions and connectivity.',
				'internal_error' => 'The webhook check could not be completed.',
				'busy' => 'Another webhook check is running. Try again shortly.',
				'lock_expired' => 'The webhook check timed out. Try again.'
			);
			return isset($messages[$reason]) ? $messages[$reason] : 'The webhook could not be verified.';
		}

		/** Run a bounded, serialized reconciliation; save only non-secret status and retry timing. */
		public static function sync($scope, $fingerprint, $callback, $manual = FALSE, $identity = '')
		{
			$option = 'ws_plugin__s2member_webhook_sync_'.$scope;
			$lock = 'webhook_sync:'.$scope;
			$state = self::state($scope);
			if(!$manual && !empty($state['fingerprint']) && $state['fingerprint'] === $fingerprint && !empty($state['next']) && $state['next'] > time())
				return $state;
			//261213.0015 Serialize manual and automatic calls, recovering abandoned locks without deleting a newer lock.
			$token = c_ws_plugin__s2member_database::lock_acquire($lock, 900);
			if(is_wp_error($token) || !$token)
				return array('ok' => FALSE, 'reason' => 'busy');
			try
			{
				wp_cache_delete($option, 'options');
				wp_cache_delete('notoptions', 'options');
				$state = self::state($scope);
				if(!$manual && !empty($state['fingerprint']) && $state['fingerprint'] === $fingerprint && !empty($state['next']) && $state['next'] > time())
					return $state;
				try { $result = call_user_func($callback); }
				catch(\Exception $e) { $result = array('ok' => FALSE, 'reason' => 'provider_error'); }
				catch(\Error $e) { $result = array('ok' => FALSE, 'reason' => 'internal_error'); }
				$previous = $state;
				$ok = !empty($result['ok']);
				$state = array('fingerprint' => $ok && !empty($result['fingerprint']) ? $result['fingerprint'] : $fingerprint, 'ok' => $ok, 'reason' => isset($result['reason']) ? $result['reason'] : '',
				               'id' => !empty($result['id']) ? $result['id'] : '', 'op' => !empty($result['op']) ? $result['op'] : '',
				               'checked' => time(), 'next' => time() + ($ok ? 7 * DAY_IN_SECONDS : 6 * HOUR_IN_SECONDS));
				//261213.0120 Retain a verified Stripe binding across failed checks, but never across account/site identities.
				if($identity !== '')
				{
					$same_identity = isset($previous['identity']) && $previous['identity'] === $identity;
					$state['identity'] = $identity;
					if($ok && !empty($result['id']))
					{
						$state['bound_id'] = $result['id'];
						$state['api_version'] = isset($result['api_version']) ? $result['api_version'] : '';
					}
					else if($same_identity && !empty($previous['bound_id']))
					{
						$state['bound_id'] = $previous['bound_id'];
						$state['api_version'] = isset($previous['api_version']) ? $previous['api_version'] : '';
					}
					if(isset($result['candidates']))
						$state['candidates'] = $result['candidates'];
					else if(!$ok && $same_identity && isset($previous['candidates']))
						$state['candidates'] = $previous['candidates'];
					if(isset($result['missing_explicit']))
						$state['missing_explicit'] = $result['missing_explicit'];
				}
				if(c_ws_plugin__s2member_database::lock_is_owned($lock, $token) !== TRUE)
					return array('ok' => FALSE, 'reason' => 'lock_expired');
				update_option($option, $state, FALSE);
				return $state;
			}
			finally
			{
				c_ws_plugin__s2member_database::lock_release($lock, $token);
			}
		}
	}
}
