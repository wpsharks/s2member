<?php
// @codingStandardsIgnoreFile
/**
 * Gateway Checkout state utilities.
 *
 * A Gateway Checkout represents one logical customer checkout that can create
 * either a one-time payment or a recurring subscription. Its server-side state preserves
 * the checkout identity and recovery data across reloads, retries, redirects, and lost
 * gateway responses, so the same checkout can be reconciled safely instead of duplicated.
 *
 * @package s2Member\Gateway_Checkouts
 * @since 260829.2325
 */
if(!defined('WPINC')) //260829.2325 MUST have WordPress.
	exit ('Do not access this file directly.');

if(!class_exists('c_ws_plugin__s2member_gateway_checkouts'))
{
	/**
	 * Gateway Checkout state utilities.
	 *
	 * @package s2Member\Gateway_Checkouts
	 * @since 260829.2325
	 */
	class c_ws_plugin__s2member_gateway_checkouts
	{
		/**
		 * Generates a Gateway Checkout ID.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @return string Gateway Checkout ID.
		 */
		public static function generate_id()
		{
			//260829.2325 Prefer WordPress UUIDs, while retaining a sufficiently unique fallback for older WordPress versions supported by s2Member.
			return function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : md5(uniqid('s2member-gateway-checkout-', TRUE).wp_rand());
		}

		/**
		 * Validates a Gateway Checkout ID.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 *
		 * @return bool TRUE if valid; else FALSE.
		 */
		public static function valid_id($gateway_checkout_id = '')
		{
			$gateway_checkout_id = (string)$gateway_checkout_id;

			return (bool)preg_match('/^(?:[a-f0-9]{32}|[a-f0-9]{8}-[a-f0-9]{4}-[1-5][a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12})$/i', $gateway_checkout_id);
		}

		/**
		 * Builds a deterministic fingerprint from Gateway Checkout purchase terms.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param array $purchase_terms Purchase terms.
		 *
		 * @return string SHA-256 fingerprint.
		 */
		public static function purchase_fingerprint($purchase_terms = array())
		{
			//260829.2325 Sort associative purchase data recursively so equivalent server-side terms fingerprint identically regardless of insertion order.
			$purchase_terms = c_ws_plugin__s2member_utils_arrays::ksort_deep((array)$purchase_terms, SORT_STRING);

			return hash('sha256', serialize($purchase_terms));
		}

		/**
		 * Creates durable state for a new Gateway Checkout.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param string  $gateway              Gateway identifier.
		 * @param string  $operation            Gateway operation identifier.
		 * @param string  $purchase_fingerprint Purchase fingerprint, if already known.
		 * @param integer $user_id              WordPress user ID, if already known.
		 * @param integer $ttl                  Optional state TTL in seconds.
		 *
		 * @return array|bool Gateway Checkout state, else FALSE.
		 */
		public static function create($gateway = '', $operation = '', $purchase_fingerprint = '', $user_id = 0, $ttl = 0)
		{
			$gateway   = sanitize_key((string)$gateway);
			$operation = sanitize_key((string)$operation);
			$user_id   = abs((int)$user_id);
			$ttl       = self::ttl($ttl);

			if(!$gateway || !$operation || !$ttl)
				return FALSE;

			//260829.2325 Use add_option() so an extremely unlikely ID collision cannot overwrite another in-progress checkout.
			for($attempt = 0; $attempt < 3; $attempt++)
			{
				$state = self::create_with_id(self::generate_id(), $gateway, $operation, $purchase_fingerprint, $user_id, $ttl);
				if($state)
					return $state;
			}
			return FALSE;
		}

		/**
		 * Resumes a signed browser Gateway Checkout, or creates its durable state on first use.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260830.0059
		 *
		 * @param string  $gateway              Gateway identifier.
		 * @param string  $operation            Gateway operation identifier.
		 * @param string  $gateway_checkout_id  Browser Gateway Checkout ID, if any.
		 * @param string  $browser_token        Signed browser token, if any.
		 * @param string  $purchase_fingerprint Finalized purchase fingerprint, if known.
		 * @param integer $user_id              Current WordPress user ID, if any.
		 * @param integer $ttl                  Optional state TTL in seconds when a replacement identity is needed.
		 *
		 * @return array|bool Gateway Checkout state, else FALSE.
		 */
		public static function create_or_resume($gateway = '', $operation = '', $gateway_checkout_id = '', $browser_token = '', $purchase_fingerprint = '', $user_id = 0, $ttl = 0)
		{
			$gateway              = sanitize_key((string)$gateway);
			$operation            = sanitize_key((string)$operation);
			$purchase_fingerprint = (string)$purchase_fingerprint;
			$user_id              = abs((int)$user_id);

			if(!$gateway || !$operation)
				return FALSE;

			if($gateway_checkout_id && $browser_token && self::browser_token_verify($gateway_checkout_id, $browser_token))
			{
				$browser_expires_at = self::browser_token_expires_at($browser_token);
				$state = self::load_state($gateway_checkout_id);

				if(!$state && $browser_expires_at > time())
				{
					//260830.0059 Form renders use a signed provisional identity without writing to the database; persist it only when checkout processing actually begins.
					$state = self::create_with_id($gateway_checkout_id, $gateway, $operation, $purchase_fingerprint, $user_id, 0, $browser_expires_at);
					if(!$state)
						$state = self::load_state($gateway_checkout_id); // Another concurrent request may have created the same signed checkout first.
				}
				if($state && (string)$state['gateway'] === $gateway && (string)$state['operation'] === $operation
				   && (empty($state['user_id']) || ($user_id && (int)$state['user_id'] === $user_id)))
				{
					//261115.0528 Bind final purchase terms against the latest state; never overwrite a concurrent webhook or another buyer's binding.
					return self::mutate_state($gateway_checkout_id, function($current) use ($gateway, $operation, $purchase_fingerprint, $user_id) {
						if((string)$current['gateway'] !== $gateway || (string)$current['operation'] !== $operation
						|| (!empty($current['user_id']) && (int)$current['user_id'] !== $user_id)
						|| ($purchase_fingerprint && !empty($current['purchase_fingerprint']) && !hash_equals((string)$current['purchase_fingerprint'], $purchase_fingerprint)))
							return FALSE;
						if($purchase_fingerprint)
						{
							$current['purchase_fingerprint'] = $purchase_fingerprint;
							if($user_id && empty($current['user_id']))
								$current['user_id'] = $user_id;
						}
						return $current;
					});
				}
			}
			return self::create($gateway, $operation, $purchase_fingerprint, $user_id, $ttl);
		}

		/**
		 * Creates or preserves a signed provisional browser identity without durable state.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260830.0059
		 *
		 * @param string  $gateway_checkout_id Existing browser Gateway Checkout ID, if any.
		 * @param string  $browser_token       Existing signed browser token, if any.
		 * @param integer $ttl                 Optional token TTL in seconds.
		 *
		 * @return array Browser identity containing `id`, `token`, and `expires_at`.
		 */
		public static function browser_identity($gateway_checkout_id = '', $browser_token = '', $ttl = 0)
		{
			if($gateway_checkout_id && $browser_token && self::browser_token_verify($gateway_checkout_id, $browser_token))
				return array('id' => (string)$gateway_checkout_id, 'token' => (string)$browser_token, 'expires_at' => self::browser_token_expires_at($browser_token));

			$gateway_checkout_id = self::generate_id();
			$expires_at = time() + self::ttl($ttl);
			$browser_token = self::browser_token($gateway_checkout_id, $expires_at);

			return array('id' => $gateway_checkout_id, 'token' => $browser_token, 'expires_at' => $expires_at);
		}

		/**
		 * Gets durable Gateway Checkout state.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 * @param bool   $allow_expired       Optional. Return expired state instead of removing it.
		 *
		 * @return array|bool Gateway Checkout state, else FALSE.
		 */
		public static function load_state($gateway_checkout_id = '', $allow_expired = FALSE)
		{
			if(!self::valid_id($gateway_checkout_id))
				return FALSE;

			$option_name = 'ws_plugin__s2member_gateway_checkout_'.$gateway_checkout_id;
			$state = get_option($option_name, FALSE);
			if(!is_array($state) || empty($state['id']) || !hash_equals((string)$gateway_checkout_id, (string)$state['id']) || empty($state['expires_at']))
				return FALSE;

			if(!$allow_expired && (int)$state['expires_at'] <= time())
			{
				//260829.2325 Expired checkout state is unusable for recovery; remove it lazily when encountered.
				self::delete($gateway_checkout_id);
				return FALSE;
			}
			return $state;
		}

		/**
		 * Gets durable Gateway Checkout state.
		 *
		 * Backward-compatible alias for load_state().
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 * @param bool   $allow_expired       Optional. Return expired state instead of removing it.
		 *
		 * @return array|bool Gateway Checkout state, else FALSE.
		 */
		public static function get($gateway_checkout_id = '', $allow_expired = FALSE)
		{
			return self::load_state($gateway_checkout_id, $allow_expired); //260927.0432 Preserve the original public method for extensions written against the first Gateway Checkout implementation.
		}

		/**
		 * Loads the latest durable Gateway Checkout state, bypassing this request's option cache.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260925.0411
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 * @param bool   $allow_expired       Optional. Return expired state instead of removing it.
		 *
		 * @return array|bool Gateway Checkout state, else FALSE.
		 */
		public static function load_state_uncached($gateway_checkout_id = '', $allow_expired = FALSE)
		{
			if(!self::valid_id($gateway_checkout_id))
				return FALSE;

			//260925.0411 Concurrent webhook/browser requests can leave this PHP request's option cache stale after another worker commits a checkout patch.
			wp_cache_delete('ws_plugin__s2member_gateway_checkout_'.$gateway_checkout_id, 'options');

			return self::load_state($gateway_checkout_id, $allow_expired);
		}

		/**
		 * Mutates the latest durable state without overwriting another worker's changes.
		 *
		 * @since 261115.0528
		 * @param string   $gateway_checkout_id Gateway Checkout ID.
		 * @param callable $mutator             Returns the replacement state, or FALSE to reject the update.
		 * @return array|bool Updated state, else FALSE.
		 */
		protected static function mutate_state($gateway_checkout_id = '', $mutator = NULL)
		{
			global $wpdb;
			if(!self::valid_id($gateway_checkout_id) || !is_callable($mutator))
				return FALSE;
			$option_name = 'ws_plugin__s2member_gateway_checkout_'.$gateway_checkout_id;
			for($attempt = 0; $attempt < 8; $attempt++)
			{
				$raw_state = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $option_name));
				$state = maybe_unserialize($raw_state);
				if(!is_array($state) || empty($state['id']) || !hash_equals((string)$gateway_checkout_id, (string)$state['id']) || empty($state['expires_at']) || (int)$state['expires_at'] <= time())
					return FALSE;
				$next = call_user_func($mutator, $state);
				//261115.0528 A mutator may change operational data, never the identity or expiration of the checkout.
				if(!is_array($next) || (string)(isset($next['id']) ? $next['id'] : '') !== (string)$state['id'] || (string)(isset($next['gateway']) ? $next['gateway'] : '') !== (string)$state['gateway']
				|| (string)(isset($next['operation']) ? $next['operation'] : '') !== (string)$state['operation'] || (int)(isset($next['expires_at']) ? $next['expires_at'] : 0) !== (int)$state['expires_at']
				|| (!empty($state['purchase_fingerprint']) && (!isset($next['purchase_fingerprint']) || !hash_equals((string)$state['purchase_fingerprint'], (string)$next['purchase_fingerprint'])))
				|| (!empty($state['user_id']) && (int)(isset($next['user_id']) ? $next['user_id'] : 0) !== (int)$state['user_id']))
					return FALSE;
				$next['updated_at'] = time();
				$encoded = maybe_serialize($next);
				if($encoded === (string)$raw_state)
				{
					wp_cache_delete($option_name, 'options');
					return $next;
				}
				if($wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s", $encoded, $option_name, (string)$raw_state)))
				{
					wp_cache_delete($option_name, 'options');
					return $next;
				}
			}
			return FALSE;
		}

		/**
		 * Updates operational Gateway Checkout state.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 * @param array  $updates             Operational state values to update.
		 *
		 * @return array|bool Updated state, else FALSE.
		 */
		public static function update($gateway_checkout_id = '', $updates = array())
		{
			if(!is_array($updates))
				return FALSE;
			$updates = array_intersect_key($updates, array('gateway_ids' => TRUE, 'gateway_status' => TRUE, 'fulfillment_status' => TRUE, 'context' => TRUE));
			//261115.0528 Preserve full-field replacement semantics, but do not erase a concurrent fulfillment or unrelated private context.
			return self::mutate_state($gateway_checkout_id, function($state) use ($updates) {
				$next = array_merge($state, $updates);
				if(isset($state['fulfillment_status']) && (string)$state['fulfillment_status'] === 'fulfilled')
					$next['fulfillment_status'] = 'fulfilled';
				return $next;
			});
		}

		/**
		 * Atomically patches operational Gateway Checkout state without replacing unrelated nested keys.
		 *
		 * This is intentionally separate from update(), whose full-field replacement semantics are relied on by
		 * callers that deliberately remove stale context. Nested `gateway_ids` and `context` values supplied here
		 * are merged into the latest persisted state using compare-and-swap retries, preventing concurrent browser
		 * and webhook requests from overwriting each other's independently-owned keys.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260925.0232
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 * @param array  $updates             Operational values to patch. Nested gateway_ids/context keys are merged.
		 * @param int    $max_attempts        Maximum compare-and-swap attempts under contention.
		 *
		 * @return array|bool Updated state, else FALSE.
		 */
		public static function patch($gateway_checkout_id = '', $updates = array(), $max_attempts = 8)
		{
			global $wpdb;

			if(!self::valid_id($gateway_checkout_id) || !is_array($updates))
				return FALSE;

			$updates = array_intersect_key($updates, array('gateway_ids' => TRUE, 'gateway_status' => TRUE, 'fulfillment_status' => TRUE, 'context' => TRUE));
			$max_attempts = max(1, min(20, abs((int)$max_attempts)));
			$option_name = 'ws_plugin__s2member_gateway_checkout_'.$gateway_checkout_id;

			for($attempt = 0; $attempt < $max_attempts; $attempt++)
			{
				//260925.0232 Read directly from the options table so every retry starts from the latest committed version, not a possibly stale object-cache copy.
				$raw_state = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $option_name));
				$state = maybe_unserialize($raw_state);
				if(!is_array($state) || empty($state['id']) || !hash_equals((string)$gateway_checkout_id, (string)$state['id']) || empty($state['expires_at']) || (int)$state['expires_at'] <= time())
					return FALSE;

				$patched_state = $state;
				if(isset($updates['gateway_ids']) && is_array($updates['gateway_ids']))
					$patched_state['gateway_ids'] = array_merge((array)$patched_state['gateway_ids'], $updates['gateway_ids']);
				if(array_key_exists('gateway_status', $updates))
					$patched_state['gateway_status'] = (string)$updates['gateway_status'];
				if(array_key_exists('fulfillment_status', $updates))
				{
					//260925.0232 Fulfillment is terminal; a slower pending browser request must never downgrade a checkout already fulfilled by a webhook.
					if((string)@$patched_state['fulfillment_status'] !== 'fulfilled' || (string)$updates['fulfillment_status'] === 'fulfilled')
						$patched_state['fulfillment_status'] = (string)$updates['fulfillment_status'];
				}
				if(isset($updates['context']) && is_array($updates['context']))
				{
					$context_updates = $updates['context'];
					//261216.0156 A rejected non-terminal fulfillment update must not replace the completed checkout's browser result, including after a compare-and-swap retry.
					if((string)@$state['fulfillment_status'] === 'fulfilled' && array_key_exists('fulfillment_status', $updates) && (string)$updates['fulfillment_status'] !== 'fulfilled')
						unset($context_updates['browser_response'], $context_updates['redirect_url']);
					$patched_state['context'] = array_merge((array)$patched_state['context'], $context_updates);
				}
				$patched_state['updated_at'] = time();

				$serialized_state = maybe_serialize($patched_state);
				if($serialized_state === (string)$raw_state)
					return $patched_state;

				//260925.0232 Update only the exact state version read above. A concurrent winner makes this affect zero rows, then we reload and reapply the patch without losing its keys.
				$updated = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s", $serialized_state, $option_name, (string)$raw_state));
				if($updated)
				{
					wp_cache_delete($option_name, 'options');
					return $patched_state;
				}
			}
			return FALSE;
		}

		/**
		 * Advances an operational generation once, clearing IDs in the same atomic update.
		 *
		 * @since 261115.0528
		 * @param string $gateway_checkout_id Checkout ID.
		 * @param string $context_key        Generation context key.
		 * @param array  $clear_gateway_ids  Related gateway IDs to reset.
		 * @return int|bool New generation, else FALSE.
		 */
		public static function advance_generation($gateway_checkout_id = '', $context_key = '', $clear_gateway_ids = array())
		{
			if(!is_string($context_key) || !preg_match('/^[a-z0-9_]{1,80}$/D', $context_key) || !is_array($clear_gateway_ids))
				return FALSE;
			//261115.0528 A lost concurrent update must retry with the winner's incremented generation.
			$next = self::mutate_state($gateway_checkout_id, function($state) use ($context_key, $clear_gateway_ids) {
				$state['context'] = isset($state['context']) ? (array)$state['context'] : array();
				$state['gateway_ids'] = isset($state['gateway_ids']) ? (array)$state['gateway_ids'] : array();
				$previous = isset($state['context'][$context_key]) ? (int)$state['context'][$context_key] : 1;
				$state['context'][$context_key] = max(1, $previous) + 1;
				foreach($clear_gateway_ids as $key)
					$state['gateway_ids'][(string)$key] = '';
				return $state;
			});
			return is_array($next) ? (int)$next['context'][$context_key] : FALSE;
		}

		/**
		 * Atomically remembers a value for one gateway object generation; concurrent retries reuse the winning value.
		 * @since 261205.1746
		 * @return mixed Stored value, or FALSE if the checkout/generation does not match.
		 */
		public static function remember_generation_context($checkout_id, $gateway, $generation_key, $generation, $key, $value)
		{
			if(!$gateway || !$generation_key || !$key || (int)$generation < 1 || $value === FALSE)
				return FALSE;
			$state = self::mutate_state($checkout_id, function($state) use ($gateway, $generation_key, $generation, $key, $value) {
				if((string)$state['gateway'] !== (string)$gateway || (string)$state['fulfillment_status'] === 'fulfilled')
					return FALSE;
				$context = isset($state['context']) ? (array)$state['context'] : array();
				if(max(1, (int)@$context[$generation_key]) !== (int)$generation)
					return FALSE;
				if(!array_key_exists($key, $context))
					$context[$key] = $value;
				$state['context'] = $context;
				return $state;
			});
			return is_array($state) && array_key_exists($key, $state['context']) ? $state['context'][$key] : FALSE;
		}

		/**
		 * Stores private encrypted recovery context for a Gateway Checkout.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260831.0723
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 * @param array  $context             Private recovery context; passwords/credentials are not allowed.
		 *
		 * @return bool TRUE if stored or cleared; else FALSE.
		 */
		public static function private_context_set($gateway_checkout_id = '', $context = array())
		{
			$state = self::load_state($gateway_checkout_id);
			if(!$state || !is_array($context) || !self::private_context_is_safe($context))
				return FALSE;

			$encrypted = '';
			if($context)
			{
				//260831.0723 Bind ciphertext to this checkout ID so copied/tampered private state cannot be accepted by another checkout.
				$payload = array('version' => 1, 'gateway_checkout_id' => (string)$gateway_checkout_id, 'context' => $context);
				$encrypted = c_ws_plugin__s2member_utils_encryption::encrypt(serialize($payload));
				if(!$encrypted)
					return FALSE;
			}

			//261115.0528 Encryption is prepared once; persist it without replacing another worker's payment or fulfillment fields.
			return (bool)self::mutate_state($gateway_checkout_id, function($current) use ($encrypted) {
				$current['private_context'] = $encrypted;
				return $current;
			});
		}

		/**
		 * Gets private encrypted recovery context for a Gateway Checkout.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260831.0723
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 *
		 * @return array|bool Private recovery context, an empty array when none exists, else FALSE on invalid/corrupt state.
		 */
		public static function private_context_get($gateway_checkout_id = '')
		{
			$state = self::load_state($gateway_checkout_id);
			if(!$state)
				return FALSE;
			if(empty($state['private_context']))
				return array();
			if(!is_string($state['private_context']))
				return FALSE;

			$payload = c_ws_plugin__s2member_utils_arrays::maybe_unserialize(c_ws_plugin__s2member_utils_encryption::decrypt($state['private_context']));
			if(!is_array($payload) || empty($payload['version']) || (int)$payload['version'] !== 1
			|| empty($payload['gateway_checkout_id']) || !hash_equals((string)$gateway_checkout_id, (string)$payload['gateway_checkout_id'])
			|| !isset($payload['context']) || !is_array($payload['context']) || !self::private_context_is_safe($payload['context']))
				return FALSE;

			return $payload['context'];
		}

		/**
		 * Clears private encrypted recovery context for a Gateway Checkout.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260831.0723
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 *
		 * @return bool TRUE if cleared; else FALSE.
		 */
		public static function private_context_delete($gateway_checkout_id = '')
		{
			return self::private_context_set($gateway_checkout_id, array());
		}

		/**
		 * Acquires an atomic processing lock for a Gateway Checkout.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260830.0408
		 *
		 * @param string  $gateway_checkout_id Gateway Checkout ID.
		 * @param integer $timeout             Optional stale-lock timeout in seconds.
		 *
		 * @return string|bool Lock token if acquired; else FALSE.
		 */
		public static function processing_lock($gateway_checkout_id = '', $timeout = 300)
		{
			global $wpdb;

			if(!self::valid_id($gateway_checkout_id) || !self::load_state($gateway_checkout_id))
				return FALSE;

			$option_name = 's2m_gateway_checkout_lock_'.$gateway_checkout_id;
			$timeout = max(30, abs((int)$timeout));
			$token = self::generate_id();
			$lock = array('token' => $token, 'time' => time());

			if(add_option($option_name, $lock, '', 'no'))
				return $token;

			//261115.0528 Inspect the actual lock row rather than an options-cache copy before attempting stale-owner takeover.
			$raw_existing = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $option_name));
			$existing = maybe_unserialize($raw_existing);
			if($raw_existing !== NULL && (!is_array($existing) || empty($existing['time']) || time() - (int)$existing['time'] >= $timeout))
			{
				$deleted = $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = BINARY %s", $option_name, (string)$raw_existing));
				if($deleted)
				{
					wp_cache_delete($option_name, 'options');
					if(add_option($option_name, $lock, '', 'no'))
						return $token;
				}
			}
			return FALSE;
		}

		/**
		 * Releases a Gateway Checkout processing lock owned by the supplied token.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260830.0408
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 * @param string $token               Lock token returned by processing_lock().
		 *
		 * @return bool TRUE if released; else FALSE.
		 */
		public static function processing_unlock($gateway_checkout_id = '', $token = '')
		{
			global $wpdb;

			if(!self::valid_id($gateway_checkout_id) || !self::valid_id($token))
				return FALSE;

			$option_name = 's2m_gateway_checkout_lock_'.$gateway_checkout_id;
			//261115.0528 Compare the current persisted owner and exact lock bytes, not a potentially stale cache entry.
			$raw_existing = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $option_name));
			$existing = maybe_unserialize($raw_existing);
			if(!is_array($existing) || empty($existing['token']) || !hash_equals((string)$existing['token'], (string)$token))
				return FALSE;

			$deleted = $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = BINARY %s", $option_name, (string)$raw_existing));
			if($deleted)
				wp_cache_delete($option_name, 'options');

			return (bool)$deleted;
		}

		/**
		 * Deletes durable Gateway Checkout state.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 *
		 * @return bool TRUE if state was deleted; else FALSE.
		 */
		public static function delete($gateway_checkout_id = '')
		{
			if(!self::valid_id($gateway_checkout_id))
				return FALSE;

			delete_option('s2m_gateway_checkout_lock_'.$gateway_checkout_id);

			return delete_option('ws_plugin__s2member_gateway_checkout_'.$gateway_checkout_id);
		}

		/**
		 * Creates a signed browser token for a Gateway Checkout identity.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param string  $gateway_checkout_id Gateway Checkout ID.
		 * @param integer $expires_at          Optional absolute expiration time for a provisional identity.
		 *
		 * @return string Signed browser token, else an empty string.
		 */
		public static function browser_token($gateway_checkout_id = '', $expires_at = 0)
		{
			if(!self::valid_id($gateway_checkout_id))
				return '';

			if(!$expires_at)
			{
				$state = self::load_state($gateway_checkout_id);
				if(!$state)
					return '';

				$expires_at = (int)$state['expires_at'];
			}
			if((int)$expires_at <= time())
				return '';

			$payload = (string)$gateway_checkout_id.'|'.(int)$expires_at;
			$key = hash_hmac('sha256', 's2member:gateway-checkout:browser-token', c_ws_plugin__s2member_utils_encryption::key());
			$signature = hash_hmac('sha256', $payload, $key);

			return (int)$expires_at.'.'.$signature;
		}

		/**
		 * Verifies a signed Gateway Checkout browser token.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param string $gateway_checkout_id Gateway Checkout ID.
		 * @param string $browser_token       Signed browser token.
		 *
		 * @return bool TRUE if valid; else FALSE.
		 */
		public static function browser_token_verify($gateway_checkout_id = '', $browser_token = '')
		{
			if(!self::valid_id($gateway_checkout_id) || !is_string($browser_token) || !preg_match('/^([0-9]+)\.([a-f0-9]{64})$/i', $browser_token, $matches))
				return FALSE;

			$expires_at = (int)$matches[1];
			if($expires_at <= time())
				return FALSE;

			$payload = (string)$gateway_checkout_id.'|'.$expires_at;
			$key = hash_hmac('sha256', 's2member:gateway-checkout:browser-token', c_ws_plugin__s2member_utils_encryption::key());
			$expected = hash_hmac('sha256', $payload, $key);
			if(!hash_equals($expected, strtolower($matches[2])))
				return FALSE;

			$state = self::load_state($gateway_checkout_id);
			//260830.0059 A provisional browser identity has no state yet; once state exists, its expiration must remain bound to the signed token.
			return !$state || $expires_at === (int)$state['expires_at'];
		}

		/**
		 * Gets the expiration time encoded in a syntactically valid browser token.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260830.0059
		 *
		 * @param string $browser_token Signed browser token.
		 *
		 * @return integer Absolute expiration time, else 0.
		 */
		protected static function browser_token_expires_at($browser_token = '')
		{
			return is_string($browser_token) && preg_match('/^([0-9]+)\.[a-f0-9]{64}$/i', $browser_token, $matches) ? (int)$matches[1] : 0;
		}

		/**
		 * Removes a bounded batch of expired Gateway Checkout states.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param integer $limit Maximum candidate options to inspect.
		 *
		 * @return integer Number of expired/malformed state options removed.
		 */
		public static function cleanup_expired($limit = 50)
		{
			global $wpdb;

			$limit = min(500, max(1, abs((int)$limit)));
			$option_prefix = 'ws_plugin__s2member_gateway_checkout_';
			$option_names = $wpdb->get_col($wpdb->prepare("SELECT `option_name` FROM `{$wpdb->options}` WHERE `option_name` LIKE %s ORDER BY `option_id` ASC LIMIT %d", $wpdb->esc_like($option_prefix).'%', $limit));
			$removed = 0;

			foreach((array)$option_names as $option_name)
			{
				$gateway_checkout_id = substr((string)$option_name, strlen($option_prefix));
				if(!self::valid_id($gateway_checkout_id))
					continue;

				$state = get_option($option_name, FALSE);
				if(!is_array($state) || empty($state['expires_at']) || (int)$state['expires_at'] <= time())
				{
					if(self::delete($gateway_checkout_id))
						$removed++;
				}
			}
			return $removed;
		}

		/**
		 * Gets the configured Gateway Checkout state TTL.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260829.2325
		 *
		 * @param integer $ttl Optional explicit TTL in seconds.
		 *
		 * @return integer TTL in seconds.
		 */
		public static function ttl($ttl = 0)
		{
			if((int)$ttl > 0)
				return abs((int)$ttl);

			//260831.0626 Keep checkout recovery state beyond supported gateway idempotency windows and long enough for delayed browser/webhook recovery; sites can tune this without changing the storage contract.
			return max(HOUR_IN_SECONDS, abs((int)apply_filters('ws_plugin__s2member_gateway_checkout_ttl', 7 * DAY_IN_SECONDS)));
		}

		/**
		 * Validates private recovery context before encryption/persistence.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260831.0723
		 *
		 * @param array $context Private recovery context.
		 *
		 * @return bool TRUE if safe to persist; else FALSE.
		 */
		protected static function private_context_is_safe($context = array())
		{
			foreach((array)$context as $key => $value)
			{
				$normalized_key = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', (string)$key), '_'));
				//260901.0722 Never persist actual login credentials, while allowing unrelated site-defined profile fields such as `password_hint` in otherwise valid private recovery context.
				$credential_keys = array('pass', 'pass1', 'pass2', 'passwd', 'password', 'password1', 'password2', 'pwd', 'user_pass', 'user_password', 'current_password', 'new_password', 'old_password', 'confirm_password', 'password_confirmation');
				if(in_array($normalized_key, $credential_keys, TRUE))
					return FALSE;
				if(is_array($value))
				{
					if(!self::private_context_is_safe($value))
						return FALSE;
				}
				else if(is_object($value) || is_resource($value))
					return FALSE;
			}
			return TRUE;
		}

		/**
		 * Creates durable Gateway Checkout state with a specific signed identity.
		 *
		 * @package s2Member\Gateway_Checkouts
		 * @since 260830.0059
		 *
		 * @param string  $gateway_checkout_id  Gateway Checkout ID.
		 * @param string  $gateway              Gateway identifier.
		 * @param string  $operation            Gateway operation identifier.
		 * @param string  $purchase_fingerprint Purchase fingerprint, if already known.
		 * @param integer $user_id              WordPress user ID, if already known.
		 * @param integer $ttl                  State TTL in seconds.
		 * @param integer $expires_at           Optional absolute expiration time; used by signed provisional browser identities.
		 *
		 * @return array|bool Gateway Checkout state, else FALSE.
		 */
		protected static function create_with_id($gateway_checkout_id = '', $gateway = '', $operation = '', $purchase_fingerprint = '', $user_id = 0, $ttl = 0, $expires_at = 0)
		{
			$gateway     = sanitize_key((string)$gateway);
			$operation   = sanitize_key((string)$operation);
			$user_id     = abs((int)$user_id);
			$expires_at  = abs((int)$expires_at);
			$ttl         = $expires_at ? 0 : self::ttl($ttl);

			if(!self::valid_id($gateway_checkout_id) || !$gateway || !$operation || (!$ttl && $expires_at <= time()))
				return FALSE;

			$option_name = 'ws_plugin__s2member_gateway_checkout_'.$gateway_checkout_id;

			$now = time();
			$expires_at = $expires_at ?: $now + $ttl;
			$state = array(
				'version'              => 1,
				'id'                   => (string)$gateway_checkout_id,
				'gateway'              => $gateway,
				'operation'            => $operation,
				'purchase_fingerprint' => (string)$purchase_fingerprint,
				'user_id'              => $user_id,
				'gateway_ids'          => array(),
				'gateway_status'       => '',
				'context'              => array(),
				//260831.0723 Keep private recovery data encrypted inside the same non-autoloaded checkout option so it shares the checkout lifecycle without exposing plaintext in normal state reads.
				'private_context'      => '',
				'fulfillment_status'   => 'pending',
				'created_at'           => $now,
				'updated_at'           => $now,
				'expires_at'           => $expires_at,
			);

			if(!add_option($option_name, $state, '', 'no'))
				return FALSE;

			//260830.1504 Keep opportunistic cleanup ahead of steady-state creation; a 1-in-50 run can remove up to 100 expired states, providing cleanup headroom without another scheduled task.
			if(wp_rand(1, 50) === 1)
				self::cleanup_expired(100);

			return $state;
		}
	}
}
