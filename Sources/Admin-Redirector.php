<?php
/**
 * @package SMF Redirector
 * @file Admin-Redirector.php
 * @author digger <https://github.com/realdigger/SMF-Redirector>
 * @copyright Copyright (c) 2015-2017, digger
 * @license The MIT License (MIT) https://opensource.org/licenses/MIT
 * @version 1.2.8
 */

if (!defined('SMF')) {
    die('Hacking attempt...');
}

/**
 * Add mod admin area
 * @param $admin_areas
 */
function addRedirectorAdminArea(&$admin_areas)
{
    global $txt;
    loadLanguage('Redirector/Redirector');

    if (!allowedTo('admin_forum')) {
        return;
    }
    $admin_areas['config']['areas']['modsettings']['subsections']['redirector'] = [$txt['redirector_admin_menu']];
}

/**
 * Add mod admin action
 * @param $subActions
 */
function addRedirectorAdminAction(&$subActions)
{
    $subActions['redirector'] = 'addRedirectorAdminSettings';
}

/**
 * Add mod settings area
 * @param bool $return_config
 * @return array
 */
function addRedirectorAdminSettings($return_config = false)
{
    global $txt, $scripturl, $context, $modSettings, $smcFunc;
    loadLanguage('Redirector/Redirector');

    isAllowedTo('admin_forum');

    $context['page_title']       = $txt['redirector_admin_menu'];
    $context['post_url']         = $scripturl . '?action=admin;area=modsettings;save;sa=redirector';
    $context['settings_message'] = str_replace(
        '{ACTION}',
        redirectorActionName(),
        $txt['redirector_description']
    );

    $config_vars = [
        ['title', 'redirector_admin_menu'],
        ['check', 'redirector_enabled'],
        ['check', 'redirector_guest_only'],
        [
            'select',
            'redirector_mode',
            [
                'immediate' => $txt['redirector_mode_immediate'],
                'delayed'   => $txt['redirector_mode_delayed'],
            ],
        ],
        ['int', 'redirector_delay', 'subtext' => $txt['redirector_delay_sub']],
        ['large_text', 'redirector_whitelist', 'subtext' => $txt['redirector_whitelist_sub']],

        ['title', 'redirector_protection_title'],
        ['check', 'redirector_check_referrer', 'subtext' => $txt['redirector_check_sub']],
        ['check', 'redirector_check_session', 'subtext' => $txt['redirector_check_sub']],
        ['check', 'redirector_check_signature', 'subtext' => $txt['redirector_check_signature_sub']],
        ['text', 'redirector_action_name', 'subtext' => $txt['redirector_action_name_sub']],

        ['title', 'redirector_page_settings_title'],
        ['large_text', 'redirector_page_members_text', 'subtext' => $txt['redirector_page_text_sub']],
        ['large_text', 'redirector_page_guests_text', 'subtext' => $txt['redirector_page_text_sub']],

        ['title', 'redirector_hide_links_title'],
        ['check', 'redirector_hide_guest_links'],
        ['large_text', 'redirector_hide_guest_custom_message'],

        ['title', 'redirector_extra_title'],
        ['check', 'redirector_nofollow_links', 'subtext' => $txt['redirector_nofollow_links_sub']],
    ];

    if ($return_config) {
        return $config_vars;
    }

    if (isset($_GET['save'])) {
        checkSession();
        foreach ($config_vars as $var) {
            if (isset($var[1], $_POST[$var[1]]) && !is_scalar($_POST[$var[1]])) {
                fatal_lang_error('redirector_invalid_settings', false);
            }
        }
        $action = isset($_POST['redirector_action_name']) && is_string($_POST['redirector_action_name']) ? trim($_POST['redirector_action_name']) : '';
        if ($action !== '' && !preg_match('~^[a-zA-Z][a-zA-Z0-9_]{0,39}$~D', $action)) {
            fatal_lang_error('redirector_invalid_action', false);
        }
        // Read the actual dispatch table, including other installed mods.
        $actions = [];
        call_integration_hook('integrate_actions', [&$actions]);
        $effectiveAction = $action === '' ? 'go' : $action;
        if (isset($context['redirector_reserved_actions'][$effectiveAction]) || (isset($actions[$effectiveAction]) && (!is_array($actions[$effectiveAction]) || !isset($actions[$effectiveAction][1]) || $actions[$effectiveAction][1] !== 'showRedirectorPage'))) {
            fatal_lang_error('redirector_invalid_action', false);
        }
        $_POST['redirector_action_name'] = $action;
        $_POST['redirector_delay'] = max(0, min(3600, isset($_POST['redirector_delay']) && is_scalar($_POST['redirector_delay']) ? (int) $_POST['redirector_delay'] : 5));
        $_POST['redirector_mode'] = isset($_POST['redirector_mode']) && $_POST['redirector_mode'] === 'delayed' ? 'delayed' : 'immediate';
        if (!empty($_POST['redirector_check_signature']) && empty($modSettings['redirector_signing_secret'])) {
            $bytes = false;
            if (function_exists('random_bytes')) {
                try {
                    $bytes = random_bytes(32);
                } catch (Exception $e) {
                    $bytes = false;
                }
            } elseif (function_exists('openssl_random_pseudo_bytes')) {
                $strong = false;
                $bytes = openssl_random_pseudo_bytes(32, $strong);
                if (!$strong) {
                    $bytes = false;
                }
            }
            if (!is_string($bytes) || strlen($bytes) !== 32) {
                fatal_lang_error('redirector_signature_random_error', false);
            }
            // Insert once; concurrent first-enable requests must not replace an existing key.
            $secret = bin2hex($bytes);
            $smcFunc['db_insert']('ignore',
                '{db_prefix}settings',
                ['variable' => 'string-255', 'value' => 'string-65534'],
                [['redirector_signing_secret', $secret]],
                ['variable']
            );
            // Recover an explicitly empty key without overwriting a concurrently created one.
            $smcFunc['db_query']('', '
                UPDATE {db_prefix}settings
                SET value = {string:secret}
                WHERE variable = {string:variable} AND value = {string:empty}',
                ['secret' => $secret, 'variable' => 'redirector_signing_secret', 'empty' => '']
            );
            cache_put_data('modSettings', null, 90);
        }
        saveDBSettings($config_vars);
        redirectexit('action=admin;area=modsettings;sa=redirector');
    }

    prepareDBSettingContext($config_vars);
}
