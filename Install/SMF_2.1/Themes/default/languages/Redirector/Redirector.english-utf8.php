<?php
/**
 * @package SMF Redirector
 * @file Redirector.english-utf8.php
 * @author digger <https://github.com/realdigger/SMF-Redirector>
 * @copyright Copyright (c) 2015-2017, digger
 * @license The MIT License (MIT) https://opensource.org/licenses/MIT
 * @version 1.2.9
 */

$txt['redirector_description']               = 'Redirect and hiding for external links. You should add to your robots.txt file<br> 
Disallow: /*action={ACTION};';
$txt['redirector_admin_menu']                = 'Links Redirector';
$txt['redirector_enabled']                   = 'Enable redirect';
$txt['redirector_guest_only']                = 'For guests only';
$txt['redirector_mode']                      = 'Redirect mode';
$txt['redirector_mode_immediate']            = 'instant';
$txt['redirector_mode_delayed']              = 'delayed';
$txt['redirector_delay']                     = 'Delay for seconds';
$txt['redirector_whitelist']                 = 'Domains white list';
$txt['redirector_whitelist_sub']             = 'One domain on every row';
$txt['redirector_page_title']                = 'Redirect to external link';
$txt['redirector_hide_links_title']          = 'Hide links';
$txt['redirector_hide_guest_links']          = 'Hide links (except white list) for guests';
$txt['redirector_hide_guest_message']        = '[Login or Register]';
$txt['redirector_hide_guest_custom_message'] = 'Message to show when link is hided';
$txt['whoall_go']                            = 'Go to external link';
$txt['redirector_nofollow_links']            = 'Add rel="nofollow noopener noreferrer" for links';
$txt['redirector_page_text']                 = '<div class="information"><p>You go to the external link. You will be redirected in {TIME} sec.</p><p><a class="bbc_link" href="{LINK}" rel="nofollow noopener noreferrer">{LINK}</a></p></div>';
$txt['redirector_page_settings_title']       = 'Redirect page';
$txt['redirector_page_guests_text']          = 'Template for guests';
$txt['redirector_page_members_text']         = 'Template for members';
$txt['redirector_page_text_sub']             = 'You can use HTML tags, {LINK} for link url and {TIME} for seconds';
$txt['redirector_nofollow_links_sub']        = 'Applies to external links outside the whitelist, in both redirect modes.';
$txt['redirector_extra_title']               = 'Additional';
$txt['redirector_check_referrer']            = 'Check HTTP_REFERER for forum domain';
$txt['redirector_check_sub']                 = 'Will prevent use your forum as redirect gateway for other sites. May conflict with Tapatalk and SSI.';
$txt['redirector_check_session']             = 'Use session key for extra links security';
$txt['redirector_check_signature'] = 'Sign redirect destinations with a server secret';
$txt['redirector_check_signature_sub'] = 'Signed links work across sessions if session and referrer checks are disabled. Previously generated unsigned links stop working.';
$txt['redirector_signature_random_error'] = 'Cannot generate a secure signing secret. Enable a secure random number source.';
$txt['redirector_protection_title']          = 'Links security';
$txt['redirector_action_name']               = 'Set own link action name';
$txt['redirector_action_name_sub']           = 'Will be used in index.php?action=<strong>go</strong>;url=... links.';
$txt['redirector_invalid_action'] = 'Use 1-40 ASCII letters, digits or underscores, beginning with a letter. The action must not belong to SMF or another mod.';
$txt['redirector_delay_sub'] = '0-3600 seconds. The destination remains available as a clickable link.';
$txt['redirector_invalid_settings'] = 'Invalid settings format. Reload this form and try again.';
