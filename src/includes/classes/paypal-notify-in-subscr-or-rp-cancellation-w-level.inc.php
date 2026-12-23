<?php
// @codingStandardsIgnoreFile
/**
* s2Member's PayPal IPN handler (inner processing routine).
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
* @since 110720
*/
if(!defined('WPINC')) // MUST have WordPress.
	exit ("Do not access this file directly.");

if (!class_exists ("c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_cancellation_w_level"))
	{
		/**
		* s2Member's PayPal IPN handler (inner processing routine).
		*
		* @package s2Member\PayPal
		* @since 110720
		*/
		class c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_cancellation_w_level
			{
				/**
				* s2Member's PayPal IPN handler (inner processing routine).
				*
				* @package s2Member\PayPal
				* @since 110720
				*
				* @param array $vars Required. An array of defined variables passed by {@link s2Member\PayPal\c_ws_plugin__s2member_paypal_notify_in::paypal_notify()}.
				* @return array|bool The original ``$paypal`` array passed in (extracted) from ``$vars``, or false when conditions do NOT apply.
				*/
				public static function cp ($vars = array()) // Conditional phase for ``c_ws_plugin__s2member_paypal_notify_in::paypal_notify()``.
					{
						extract ($vars, EXTR_OVERWRITE | EXTR_REFS); // Extract all vars passed in from: ``c_ws_plugin__s2member_paypal_notify_in::paypal_notify()``.

						if ((!empty($paypal["txn_type"]) && preg_match ("/^(subscr_cancel|recurring_payment_profile_cancel|mp_cancel)$/i", $paypal["txn_type"]))
						&& !(preg_match ("/^recurring_payment_profile_cancel$/i", $paypal["txn_type"]) && !empty($paypal["initial_payment_status"]) && preg_match ("/^failed$/i", $paypal["initial_payment_status"]))
						&& (!empty($paypal["subscr_id"]) || ($paypal["subscr_id"] = c_ws_plugin__s2member_paypal_utilities::paypal_pro_subscr_id ($paypal))))
							{
								//260819.0417 Any verified local PayPal proxy may provide a bound user/next billing time; email routing remains independent.
								$proxy_user_id = 0;
								$proxy_next_billing_time = 0;
								if(!empty($paypal["proxy_verified"]) && $paypal["proxy_verified"] === "paypal"
								&& !empty($paypal["proxy_user_id"]))
									{
										$_proxy_user_id = (int)$paypal["proxy_user_id"];
										if($_proxy_user_id && is_object($_proxy_user = new WP_User($_proxy_user_id)) && !empty($_proxy_user->ID)
										&& (string)get_user_option("s2member_subscr_id", $_proxy_user_id) === (string)$paypal["subscr_id"])
											{
												$proxy_user_id = $_proxy_user_id;

												if(!empty($paypal["proxy_next_billing_time"]) && ($_proxy_next_billing_time = strtotime($paypal["proxy_next_billing_time"])) && $_proxy_next_billing_time > time())
													{
														$proxy_eot_grace_time = (int)$GLOBALS['WS_PLUGIN__']['s2member']['o']['eot_grace_time'];
														$proxy_eot_grace_time = (int)apply_filters('ws_plugin__s2member_eot_grace_time', $proxy_eot_grace_time);
														$proxy_next_billing_time = $_proxy_next_billing_time + $proxy_eot_grace_time;
													}
											}
									}

								$ipn_signup_vars = ($proxy_user_id) ? c_ws_plugin__s2member_utils_users::get_user_ipn_signup_vars ($proxy_user_id, $paypal["subscr_id"]) : c_ws_plugin__s2member_utils_users::get_user_ipn_signup_vars (FALSE, $paypal["subscr_id"]);
								$ipn_signup_vars = (is_array ($ipn_signup_vars)) ? $ipn_signup_vars : array ();

								$paypal["period1"] = (!empty($paypal["period1"])) ? $paypal["period1"] : c_ws_plugin__s2member_paypal_utilities::paypal_pro_period1 ($paypal, FALSE);
								$paypal["period1"] = (!empty($paypal["period1"])) ? $paypal["period1"] : (isset ($ipn_signup_vars["period1"]) ? $ipn_signup_vars["period1"] : "");
								$paypal["period1"] = (!empty($paypal["period1"])) ? $paypal["period1"] : "0 D";

								$paypal["period3"] = (!empty($paypal["period3"])) ? $paypal["period3"] : c_ws_plugin__s2member_paypal_utilities::paypal_pro_period3 ($paypal, FALSE);
								$paypal["period3"] = (!empty($paypal["period3"])) ? $paypal["period3"] : (isset ($ipn_signup_vars["period3"]) ? $ipn_signup_vars["period3"] : "");
								//261220.2131 Unknown billing terms are not evidence of a one-day subscription.

								$paypal["item_number"] = (!empty($paypal["item_number"]) && preg_match ($GLOBALS["WS_PLUGIN__"]["s2member"]["c"]["membership_item_number_w_level_regex"], $paypal["item_number"])) ? $paypal["item_number"] : c_ws_plugin__s2member_paypal_utilities::paypal_pro_item_number ($paypal);
								$paypal["item_number"] = (!empty($paypal["item_number"]) && preg_match ($GLOBALS["WS_PLUGIN__"]["s2member"]["c"]["membership_item_number_w_level_regex"], $paypal["item_number"])) ? $paypal["item_number"] : (isset ($ipn_signup_vars["item_number"]) ? $ipn_signup_vars["item_number"] : "");
								//260327 !!! TO-DO Review whether defaulting to "1" is still appropriate here for cancellation IPNs when no valid membership item_number can be resolved.
								$paypal["item_number"] = (!empty($paypal["item_number"]) && preg_match ($GLOBALS["WS_PLUGIN__"]["s2member"]["c"]["membership_item_number_w_level_regex"], $paypal["item_number"])) ? $paypal["item_number"] : "1";

								$paypal["item_name"] = (!empty($paypal["item_name"])) ? $paypal["item_name"] : c_ws_plugin__s2member_paypal_utilities::paypal_pro_item_name ($paypal);
								$paypal["item_name"] = (!empty($paypal["item_name"])) ? $paypal["item_name"] : (isset ($ipn_signup_vars["item_name"]) ? $ipn_signup_vars["item_name"] : "");
								$paypal["item_name"] = (string)$paypal["item_name"];

								$paypal["payer_email"] = (!empty($paypal["payer_email"])) ? $paypal["payer_email"] : (isset ($ipn_signup_vars["payer_email"]) ? $ipn_signup_vars["payer_email"] : "");
								$paypal["payer_email"] = (!empty($paypal["payer_email"])) ? $paypal["payer_email"] : c_ws_plugin__s2member_utils_users::get_user_email_with ($paypal["subscr_id"]);
								$paypal["payer_email"] = (string)$paypal["payer_email"];

								$paypal["subscr_baid"] = (!empty($paypal["subscr_baid"])) ? $paypal["subscr_baid"] : $paypal["subscr_id"];
								$paypal["subscr_cid"] = (!empty($paypal["subscr_cid"])) ? $paypal["subscr_cid"] : $paypal["subscr_id"];

								foreach(array_keys(get_defined_vars())as$__v)$__refs[$__v]=&$$__v;
								do_action("ws_plugin__s2member_during_paypal_notify_before_subscr_cancel", get_defined_vars ());
								unset($__refs, $__v);

								if (!get_transient ($transient_ipn = "s2m_ipn_" . md5 ("s2member_transient_" . $_paypal_s)) && set_transient ($transient_ipn, time (), 31556926 * 10))
									{
										$paypal["s2member_log"][] = "s2Member `txn_type` identified as ( `subscr_cancel|recurring_payment_profile_cancel|mp_cancel` ).";

										//260814 Split against the full three-part membership grammar; cancellation recovery may provide only a bare level.
										list ($paypal["level"], $paypal["ccaps"]) = array_pad (explode (":", $paypal["item_number"], 3), 2, "");
										//260814 Set optional gateway elements used below so sparse/null payload fields do not trigger PHP diagnostics.
										$paypal = c_ws_plugin__s2member_utils_arrays::set_unset_elements ($paypal, array ("option_name2", "option_selection2", "invoice"));

										$paypal["ip"] = (preg_match ("/ip address/i", $paypal["option_name2"]) && $paypal["option_selection2"]) ? $paypal["option_selection2"] : "";
										$paypal["ip"] = (!$paypal["ip"] && preg_match ("/^[a-z0-9]+~[0-9\.]+$/i", $paypal["invoice"])) ? preg_replace ("/^[a-z0-9]+~/i", "", $paypal["invoice"]) : $paypal["ip"];

										if (($user_id = (($proxy_user_id) ? $proxy_user_id : c_ws_plugin__s2member_utils_users::get_user_id_with ($paypal["subscr_id"]))) && is_object ($user = new WP_User ($user_id)) && $user->ID)
											{
												if (!$user->has_cap ("administrator")) // Do NOT process this routine on Administrators.
													{
														$fields = get_user_option ("s2member_custom_fields", $user_id); // These will be needed in the routines below.
														$user_reg_ip = get_user_option ("s2member_registration_ip", $user_id); // Original IP during Registration.
														$user_reg_ip = $paypal["ip"] = ($user_reg_ip) ? $user_reg_ip : $paypal["ip"]; // Now merge conditionally.

														//261206.1240 A finite collection cutoff is an upper bound, not evidence that the final installment was paid. A real cancellation may end access earlier.
														$stripe_finite_eot = c_ws_plugin__s2member_utils_users::stripe_notification_finite_eot($user_id, $paypal);
														if (!get_user_option ("s2member_auto_eot_time", $user_id) || $stripe_finite_eot) // Respect manually set EOTs.
															{
																$processing = $during = true; // Yes, we ARE processing this.

																//261206.0755 Use confirmed Stripe subscription coverage, not an estimate from the last payment date. Preserve PPCO and legacy fallbacks.
																$subscr_access_through = c_ws_plugin__s2member_utils_users::stripe_notification_access_through($user_id, $paypal);
																			//261220.2256 Resolve a verified paid-through boundary; never turn missing evidence into an immediate demotion.
													$eot_method = 'unresolved';
													$eot_api_debug = '';
													$auto_eot_time = 0;
													$now = time();
													if($proxy_user_id && $proxy_next_billing_time > $now)
														{ $auto_eot_time = (int)$proxy_next_billing_time; $eot_method = 'proxy_confirmed_boundary'; }
													else if($subscr_access_through > 0)
														{ if($subscr_access_through > $now) { $auto_eot_time = c_ws_plugin__s2member_utils_time::auto_eot_time($user_id, '', '', '', 0, 0, $subscr_access_through); $eot_method = 'stripe_confirmed_coverage'; } }
													else
													{
													if(!$stripe_finite_eot && (!$proxy_user_id || !$proxy_next_billing_time))
															{
														//261220.2256 A next renewal alone is not proof of a settled payment; require paid-through evidence.
														$eot_api = c_ws_plugin__s2member_utils_users::get_user_eot($user_id, TRUE, 'next', (string)$paypal['subscr_id']);
														$eot_api_debug = isset($eot_api['debug']) ? (string)$eot_api['debug'] : '';
														if(!empty($eot_api['time']) && isset($eot_api['type']) && $eot_api['type'] === 'paid_through' && (int)$eot_api['time'] > 0)
															{
																	$eot_grace_time = (int)apply_filters('ws_plugin__s2member_eot_grace_time', (int)$GLOBALS['WS_PLUGIN__']['s2member']['o']['eot_grace_time']);
															$auto_eot_time = (int)$eot_api['time'] + max(0, $eot_grace_time);
															$eot_method = 'paypal_api_paid_through';
															}
														else if(!empty($paypal['period3']) && preg_match('/^[1-9][0-9]* [DWMY]$/i', trim((string)$paypal['period3']))
																&& (int)get_user_option('s2member_last_payment_time', $user_id) > 0)
														{
															$estimated = c_ws_plugin__s2member_utils_time::auto_eot_time($user_id, $paypal['period1'], $paypal['period3']);
															if($estimated > $now) { $auto_eot_time = $estimated; $eot_method = 'local_known_period'; }
														}
													}

													}

													//261220.2256 A finite Stripe cutoff is a ceiling, not standalone evidence of paid coverage.
													if($auto_eot_time > 0 && $stripe_finite_eot > 0)
														$auto_eot_time = min($auto_eot_time, $stripe_finite_eot);
															if($auto_eot_time > 0)
														{
														update_user_option($user_id, 's2member_auto_eot_time', $auto_eot_time);
														if($stripe_finite_eot && $auto_eot_time < $stripe_finite_eot)
														delete_user_option($user_id, 's2member_auto_eot_details');
														$eot_details = get_user_option('s2member_auto_eot_details', $user_id);
													if(!is_array($eot_details) || (int)(isset($eot_details['time']) ? $eot_details['time'] : 0) !== (int)$auto_eot_time)
															$eot_details = array('time' => (int)$auto_eot_time, 'source' => 'paypal_cancellation', 'updated_at' => time());
													$eot_details['calculation'] = array('gateway' => (string)$paypal['subscr_gateway'], 'subscr_id' => (string)$paypal['subscr_id'], 'method' => $eot_method, 'period3' => (string)$paypal['period3'], 'last_payment_time' => (int)get_user_option('s2member_last_payment_time', $user_id), 'api_debug' => $eot_api_debug);
													update_user_option($user_id, 's2member_auto_eot_details', $eot_details);
													c_ws_plugin__s2member_utils_users::clear_user_eot_review($user_id, (string)$paypal['subscr_gateway'], (string)$paypal['subscr_id']);
														$paypal['s2member_log'][] = 'Cancellation EOT assigned: user_id='.$user_id.'; method='.$eot_method.'; period3='.(string)$paypal['period3'].'; eot_utc='.gmdate('c', $auto_eot_time).'; api='.$eot_api_debug;
													}
													else
													{
														c_ws_plugin__s2member_utils_users::set_user_eot_review($user_id, // Persists `s2member_auto_eot_review` for this unresolved subscription.
															 (string)$paypal['subscr_gateway'], (string)$paypal['subscr_id'], array(
															'reason' => 'eot_unresolved',
															'period3' => (string)$paypal['period3'],
															'last_payment_time' => (int)get_user_option('s2member_last_payment_time', $user_id),
															'api_debug' => $eot_api_debug,
														));
														$paypal['s2member_log'][] = 'Cancellation EOT unresolved: user_id='.$user_id.'; flagged for administrator review; period3='.(string)$paypal['period3'].'; api='.$eot_api_debug;
													}

																foreach(array_keys(get_defined_vars())as$__v)$__refs[$__v]=&$$__v;
																do_action("ws_plugin__s2member_during_paypal_notify_during_subscr_cancel", get_defined_vars ());
																unset($__refs, $__v);
															}
														else $paypal["s2member_log"][] = "Ignoring Cancellation. An Auto-EOT Time is already set for this Member. An s2Member API Notification will still be processed however.";

														//261109.1531 Webhook/API URL notifications: send each configured URL independently; an empty rendered URL must not skip later entries.
														if ($GLOBALS["WS_PLUGIN__"]["s2member"]["o"]["cancellation_notification_urls"])
															{
																foreach (preg_split ("/[\r\n\t]+/", $GLOBALS["WS_PLUGIN__"]["s2member"]["o"]["cancellation_notification_urls"]) as $url) // Handle Cancellation Notifications.
																{
																	if(($url = c_ws_plugin__s2member_utils_strings::fill_paypal_template_once($url, c_ws_plugin__s2member_utils_strings::paypal_ipn_template_values($paypal, (isset($coupon) ? $coupon : array()), get_defined_vars(), 'subscr-or-rp-cancellation-w-level-1-url'), 'url')) && ($url = trim($url)))
																	{
																		c_ws_plugin__s2member_utils_urls::remote ($url);
																	}
																}
																$paypal["s2member_log"][] = "Cancellation Notification URLs have been processed.";
															}

														//261109.1531 API notification email: assemble a plaintext event summary for configured recipients.
														if ($GLOBALS["WS_PLUGIN__"]["s2member"]["o"]["cancellation_notification_recipients"])
															{
																$msg = $sbj = "(s2Member / API Notification Email) - Cancellation";
																$msg .= "\n\n"; // Spacing in the message body.

																$msg .= "subscr_id: %%subscr_id%%\n";
																$msg .= "subscr_baid: %%subscr_baid%%\n";
																$msg .= "subscr_cid: %%subscr_cid%%\n";
																$msg .= "item_number: %%item_number%%\n";
																$msg .= "item_name: %%item_name%%\n";
																$msg .= "user_first_name: %%user_first_name%%\n";
																$msg .= "user_last_name: %%user_last_name%%\n";
																$msg .= "user_full_name: %%user_full_name%%\n";
																$msg .= "user_email: %%user_email%%\n";
																$msg .= "user_login: %%user_login%%\n";
																$msg .= "user_ip: %%user_ip%%\n";
																$msg .= "user_id: %%user_id%%\n";

																if (is_array($fields) && !empty($fields))
																	foreach ($fields as $var => $val)
																		$msg .= $var . ": %%" . $var . "%%\n";

																$msg .= "cv0: %%cv0%%\n";
																$msg .= "cv1: %%cv1%%\n";
																$msg .= "cv2: %%cv2%%\n";
																$msg .= "cv3: %%cv3%%\n";
																$msg .= "cv4: %%cv4%%\n";
																$msg .= "cv5: %%cv5%%\n";
																$msg .= "cv6: %%cv6%%\n";
																$msg .= "cv7: %%cv7%%\n";
																$msg .= "cv8: %%cv8%%\n";
																$msg .= "cv9: %%cv9%%";

																//261109.1531 Only render after appending every event/custom-field row; replacement values are not rescanned.
																if(($msg = c_ws_plugin__s2member_utils_strings::fill_paypal_template_once($msg, c_ws_plugin__s2member_utils_strings::paypal_ipn_template_values($paypal, (isset($coupon) ? $coupon : array()), get_defined_vars(), 'subscr-or-rp-cancellation-w-level-2-msg'), 'text')) && $sbj && ($msg = trim($msg)))
																{
																	foreach (c_ws_plugin__s2member_utils_strings::parse_emails ($GLOBALS["WS_PLUGIN__"]["s2member"]["o"]["cancellation_notification_recipients"]) as $recipient)
																	{
																		wp_mail ($recipient, apply_filters("ws_plugin__s2member_cancellation_notification_email_sbj", $sbj, get_defined_vars ()), apply_filters("ws_plugin__s2member_cancellation_notification_email_msg", $msg, get_defined_vars ()), "Content-Type: text/plain; charset=UTF-8");
																	}
																}
																$paypal["s2member_log"][] = "Cancellation Notification Emails have been processed.";
															}
													}
												else $paypal["s2member_log"][] = "Ignoring Cancellation. The existing User ID is associated with an Administrator. Stopping here. Otherwise, an Administrator could lose access.";
											}
										else $paypal["s2member_log"][] = "Unable to handle Cancellation. Could not get the existing User ID from the DB.";
									}
								else // Else, this is a duplicate IPN. Must stop here.
									{
										$paypal["s2member_log"][] = "Not processing. Duplicate IPN.";
										$paypal["s2member_log"][] = "s2Member `txn_type` identified as ( `subscr_cancel|recurring_payment_profile_cancel` ).";
										$paypal["s2member_log"][] = "Duplicate IPN. Already processed. This IPN will be ignored.";
									}
								foreach(array_keys(get_defined_vars())as$__v)$__refs[$__v]=&$$__v;
								do_action("ws_plugin__s2member_during_paypal_notify_after_subscr_cancel", get_defined_vars ());
								unset($__refs, $__v);

								return apply_filters("c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_cancellation_w_level", $paypal, get_defined_vars ());
							}
						else return apply_filters("c_ws_plugin__s2member_paypal_notify_in_subscr_or_rp_cancellation_w_level", false, get_defined_vars ());
					}
			}
	}
