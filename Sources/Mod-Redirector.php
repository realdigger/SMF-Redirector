<?php
/**
 * @package SMF Redirector
 * @file Mod-Redirector.php
 * @author digger <https://github.com/realdigger/SMF-Redirector>
 * @copyright Copyright (c) 2015-2017, digger
 * @license The MIT License (MIT) https://opensource.org/licenses/MIT
 * @version 1.2.8
 */


if (!defined('SMF')) {
    die('Hacking attempt...');
}

/**
 * Load all needed hooks
 */
function loadRedirectorHooks()
{
    global $modSettings;

    // Admin area
    add_integration_function('integrate_admin_include', '$sourcedir/Admin-Redirector.php', false);
    add_integration_function('integrate_admin_areas', 'addRedirectorAdminArea', false);
    add_integration_function('integrate_modify_modifications', 'addRedirectorAdminAction', false);
    add_integration_function('integrate_actions', 'addRedirectorAction', false);

    if (empty($modSettings['redirector_enabled']) &&
        empty($modSettings['redirector_hide_guest_links']) &&
        empty($modSettings['redirector_nofollow_links'])) {
        return;
    }

    add_integration_function('integrate_menu_buttons', 'addRedirectorForUsers', false);
    // SMF 2.1 can also build profile context after its menu hook has run.
    add_integration_function('integrate_member_context', 'redirectorMemberContext', false);
    add_integration_function('integrate_bbc_codes', 'changeRedirectorUrlTag', false);
    add_integration_function('integrate_menu_buttons', 'addRedirectorCopyright', false);
}

/**
 * Add action for redirect page
 * @param array $actionArray
 */
function addRedirectorAction(&$actionArray = [])
{
    global $context, $modSettings;
    foreach ($actionArray as $name => $handler) {
        if (!is_array($handler) || !isset($handler[1]) || $handler[1] !== 'showRedirectorPage') {
            $context['redirector_reserved_actions'][$name] = true;
        }
    }
    if (empty($modSettings['redirector_enabled'])) {
        return;
    }
    $action = redirectorActionName();
    // Never replace another action, including routes contributed by other mods.
    if (!isset($actionArray[$action])) {
        $actionArray[$action] = ['Mod-Redirector.php', 'showRedirectorPage'];
    }
}

function redirectorActionName()
{
    global $modSettings, $context;
    $action = isset($modSettings['redirector_action_name']) ? trim($modSettings['redirector_action_name']) : '';
    return preg_match('~^[a-zA-Z][a-zA-Z0-9_]{0,39}$~D', $action) && empty($context['redirector_reserved_actions'][$action]) ? $action : 'go';
}

/** Decode HTML once and accept only absolute HTTP(S) destinations. */
function redirectorDestination($url, $decode = true)
{
    global $context;
    if (!is_string($url) || strlen($url) > 8192) {
        return false;
    }
    if ($decode) {
        $url = html_entity_decode($url, ENT_QUOTES, !empty($context['character_set']) ? $context['character_set'] : 'UTF-8');
    }
    if (preg_match('~[\x00-\x20\x7f\\\\]~', $url) || preg_match('~%(?:0[ad]|00)~i', $url)) {
        return false;
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host']) || empty($parts['scheme']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }
    return $url;
}

function redirectorEscape($text)
{
    global $smcFunc;
    return $smcFunc['htmlspecialchars']($text, ENT_QUOTES);
}

function redirectorHideLink($url)
{
    global $modSettings, $context;
    return !empty($modSettings['redirector_hide_guest_links']) && !empty($context['user']['is_guest']) && !checkWhiteList($url);
}

function redirectorHiddenMessage()
{
    global $modSettings, $txt;
    loadLanguage('Redirector/Redirector');
    return !empty($modSettings['redirector_hide_guest_custom_message']) ? redirectorEscape($modSettings['redirector_hide_guest_custom_message']) : $txt['redirector_hide_guest_message'];
}

function redirectorSessionKey($url)
{
    if (empty($_SESSION['session_value'])) {
        return '';
    }
    return hash_hmac('sha256', $url, $_SESSION['session_value']);
}

function redirectorServerSignature($url)
{
    global $modSettings;
    return !empty($modSettings['redirector_signing_secret']) ? hash_hmac('sha256', $url, $modSettings['redirector_signing_secret']) : '';
}

function redirectorSignatureMatches($expected, $actual)
{
    if (!is_string($actual) || strlen($expected) !== 64 || strlen($actual) !== 64) {
        return false;
    }
    $difference = 0;
    for ($i = 0; $i < 64; $i++) {
        $difference |= ord($expected[$i]) ^ ord($actual[$i]);
    }
    return $difference === 0;
}

/**
 * Add redirection to member's website urls, messengers, etc...
 */
function addRedirectorForUsers()
{
    global $modSettings, $user_profile, $memberContext, $context;

    if ((empty($modSettings['redirector_enabled']) && empty($modSettings['redirector_hide_guest_links'])) || empty($user_profile)) {
        return;
    }

    foreach (array_keys($user_profile) as $user_id) {
        if (!empty($user_profile[$user_id]['website_url'])) {
            $url = $user_profile[$user_id]['website_url'];
            $destination = redirectorDestination($url);
            if ($destination !== false) {
                $url = $destination;
            }
            $hidden = redirectorHideLink($url);
            $user_profile[$user_id]['website_url'] = getRedirectorUrl($url);
            if ($hidden) {
                $user_profile[$user_id]['website_title'] = redirectorHiddenMessage();
            }
            // Profile pages build member context before the menu hook runs.
            if (isset($memberContext[$user_id]['website'])) {
                $memberContext[$user_id]['website']['url'] = redirectorEscape($user_profile[$user_id]['website_url']);
                if ($hidden) {
                    $memberContext[$user_id]['website']['title'] = redirectorHiddenMessage();
                }
            }
            if (isset($context['id_member']) && $context['id_member'] == $user_id && isset($context['member']['website'])) {
                $context['member']['website']['url'] = redirectorEscape($user_profile[$user_id]['website_url']);
                if ($hidden) {
                    $context['member']['website']['title'] = redirectorHiddenMessage();
                }
            }
        }
    }
}

function redirectorMemberContext(&$member)
{
    if (empty($member['website']['url'])) {
        return;
    }
    $url = $member['website']['url'];
    $destination = redirectorDestination($url);
    if ($destination !== false) {
        $url = $destination;
    }
    if (redirectorHideLink($url)) {
        $member['website']['title'] = redirectorHiddenMessage();
    }
    $member['website']['url'] = redirectorEscape(getRedirectorUrl($url));
}

/**
 * Get redirected url
 * @param string $url original url
 * @return string redirected url
 */
function getRedirectorUrl($url = '')
{
    global $scripturl, $modSettings, $context, $smcFunc;

    if (checkWhiteList($url)) {
        return $url;
    }

    if (redirectorHideLink($url)) {
        return $scripturl . '?action=login';
    }

    if (!empty($modSettings['redirector_guest_only']) && empty($context['user']['is_guest'])) {
        return $url;
    }

    if (!empty($modSettings['redirector_enabled'])) {
        $destination = redirectorDestination($url, false);
        if ($destination === false) {
            return $url;
        }
        // Encode one HTML layer for the endpoint, matching legacy BBC payloads.
        // This also preserves literal entity text inside query parameter values.
        $payload = htmlspecialchars($destination, ENT_QUOTES, !empty($context['character_set']) ? $context['character_set'] : 'UTF-8');
        return $scripturl . '?action=' . redirectorActionName() . ';url=' . rawurlencode(base64_encode($payload)) . ((!empty($modSettings['redirector_check_session']) || !empty($modSettings['redirector_check_referrer'])) ? ';key=' . redirectorSessionKey($destination) : '') . (!empty($modSettings['redirector_check_signature']) ? ';sig=' . redirectorServerSignature($destination) : '');
    } else {
        return $url;
    }
}

/**
 * Check url for whitelist
 * @param string $url
 * @return bool true if whitelisted, false if no
 */
function checkWhiteList($url = '')
{
    global $modSettings, $boardurl;
    if (!is_string($url) || $url === '') {
        return false;
    }
    $parts = parse_url($url);
    if ($parts === false) {
        return false;
    }
    // A path or fragment is local. Protocol-relative URLs still have a host.
    if (empty($parts['host'])) {
        return empty($parts['scheme']) && substr($url, 0, 2) !== '//';
    }
    $whitelist = array_map('trim', explode("\n", isset($modSettings['redirector_whitelist']) ? $modSettings['redirector_whitelist'] : ''));
    $whitelist[] = parse_url($boardurl, PHP_URL_HOST);
    $host = strtolower(rtrim($parts['host'], '.'));
    foreach ($whitelist as $allowed) {
        if ($allowed !== null && $host === strtolower(rtrim($allowed, '.'))) {
            return true;
        }
    }
    return false;
}

/**
 * Add mod copyright to the forum credits page
 */
function addRedirectorCopyright()
{
    global $context;

    if (isset($context['current_action']) && $context['current_action'] == 'credits') {
        $context['copyrights']['mods'][] = '<a href="https://github.com/realdigger/SMF-Redirector" target="_blank" rel="noopener">Redirector</a> &copy; 2015-2026, digger';
    }
}

/**
 * Check redirect mode & show redirect page
 */
function showRedirectorPage()
{
    global $modSettings, $context, $txt, $boardurl, $scripturl;

    $encoded = isset($_GET['url']) && is_string($_GET['url']) && strlen($_GET['url']) <= 11000 ? $_GET['url'] : '';
    $link = redirectorDestination(base64_decode($encoded, true));
    $referrer = isset($_SERVER['HTTP_REFERER']) && is_string($_SERVER['HTTP_REFERER']) ? parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) : false;
    $forumHost = parse_url($boardurl, PHP_URL_HOST);
    $key = isset($_GET['key']) && is_string($_GET['key']) ? $_GET['key'] : '';
    $expectedKey = $link === false ? '' : redirectorSessionKey($link);
    $validKey = $expectedKey !== '' && $key === $expectedKey;
    $signature = isset($_GET['sig']) ? $_GET['sig'] : '';
    $expectedSignature = $link === false ? '' : redirectorServerSignature($link);
    if (empty($modSettings['redirector_enabled']) || $link === false ||
        (!empty($modSettings['redirector_check_referrer']) && ($referrer ? strcasecmp($referrer, $forumHost) !== 0 : !$validKey)) ||
        (!empty($modSettings['redirector_check_session']) && !$validKey) ||
        (!empty($modSettings['redirector_check_signature']) && !redirectorSignatureMatches($expectedSignature, $signature))) {
        header('HTTP/1.1 404 Not Found');
        exit();
    }
    header('Cache-Control: no-store');
    if (redirectorHideLink($link)) {
        redirectexit('action=login');
    }
    if (empty($modSettings['redirector_mode']) || $modSettings['redirector_mode'] != 'delayed') {
        header('Location: ' . $link);
        exit();
    } else {
        loadLanguage('Redirector/Redirector');
        $delay = max(0, min(3600, isset($modSettings['redirector_delay']) ? (int) $modSettings['redirector_delay'] : 5));
        // Quoting prevents semicolons inside the destination being parsed as directives.
        header('Refresh: ' . $delay . '; url="' . str_replace('"', '%22', $link) . '"');

        $context['page_title'] = $txt['redirector_page_title'];
        $context['linktree'][] = ['name' => $txt['redirector_page_title']];

        if (!empty($context['user']['is_guest']) && !empty($modSettings['redirector_page_guests_text'])) {
            $pageText = $modSettings['redirector_page_guests_text'];
        } elseif (empty($context['user']['is_guest']) && !empty($modSettings['redirector_page_members_text'])) {
            $pageText = $modSettings['redirector_page_members_text'];
        } else {
            $pageText = $txt['redirector_page_text'];
        }

        $safeLink = redirectorEscape($link);
        $pageText = strtr($pageText, ['{LINK}' => $safeLink, '{TIME}' => $delay]);
        $hasLink = preg_match('~<a\b[^>]*\bhref\s*=\s*([\x22\x27])' . preg_quote($safeLink, '~') . '\1~i', $pageText);


        template_init();
        template_header();
        echo '<div class="redirector_page" style="overflow-wrap:break-word">', $pageText;
        if (!$hasLink) {
            echo '<p><a class="bbc_link" href="', $safeLink, '" rel="nofollow noopener noreferrer">', $safeLink, '</a></p>';
        }
        echo '</div>';
        template_footer();
        exit();
    }
}

/**
 * Change default url and iurl tags
 * @param array $codes default BB-codes array
 */
function changeRedirectorUrlTag(&$codes = [])
{
    global $modSettings, $context;
    // Both supported parsers include browser context in their BBC cache key.
    // Partition only that cache; leave settings-cache invalidation intact.
    $settings = [];
    foreach ($modSettings as $name => $value) {
        if (strpos($name, 'redirector_') === 0) {
            $settings[$name] = $value;
        }
    }
    ksort($settings);
    $context['browser']['redirector_cache'] = sha1(serialize($settings) . (!empty($context['user']['is_guest']) ? 'guest' : 'member') . ((!empty($modSettings['redirector_check_session']) || !empty($modSettings['redirector_check_referrer'])) && isset($_SESSION['session_value']) ? $_SESSION['session_value'] : ''));
    foreach ($codes as $codeId => $code) {
        if (!in_array($code['tag'], ['url', 'iurl'], true)) {
            continue;
        }
        if ($code['type'] == 'unparsed_content') {
            $codes[$codeId]['validate'] = 'changeUrlUnparsedContentCode';
        } elseif ($code['type'] == 'unparsed_equals') {
            if (!empty($modSettings['redirector_hide_guest_links']) && !empty($context['user']['is_guest'])) {
                // Consume the label inside the parser, also for feeds and SSI.
                $codes[$codeId]['type'] = 'unparsed_equals_content';
                $codes[$codeId]['content'] = '$1';
                $codes[$codeId]['disabled_content'] = '$1';
                $codes[$codeId]['validate'] = 'redirectorGuestEqualsCode';
            } else {
                $codes[$codeId]['validate'] = 'changeUrlUnparsedEqualsCode';
            }
        }
    }
}

function redirectorBbcUrl($url, $tag)
{
    $url = trim(strtr($url, ['<br />' => '', '<br>' => '', ' ' => '%20']));
    if ($url === '') {
        return '#';
    }
    if ($url[0] === '#') {
        return $tag === 'iurl' && strpos($url, '#post_') !== 0 ? '#post_' . substr($url, 1) : $url;
    }
    if (substr($url, 0, 2) === '//') {
        $url = 'https:' . $url;
    } elseif ($url[0] === '/' || $url[0] === '?' || strpos($url, './') === 0 || strpos($url, '../') === 0) {
        return $url;
    } elseif (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) {
        $url = 'http://' . $url;
    }
    if (function_exists('iri_to_url')) {
        $url = iri_to_url($url);
    }
    $destination = redirectorDestination($url);
    return $destination === false ? '#' : $destination;
}

function redirectorBbcBefore($url, $tag)
{
    global $modSettings;
    $rel = $tag === 'url' ? ['noopener'] : [];
    if (!checkWhiteList($url) && !empty($modSettings['redirector_nofollow_links'])) {
        $rel = ['nofollow', 'noopener'];
        // noreferrer suppresses the very referrer required by optional protection.
        if (empty($modSettings['redirector_enabled']) || empty($modSettings['redirector_check_referrer'])) {
            $rel[] = 'noreferrer';
        }
    }
    return '<a href="' . str_replace('$', '%24', redirectorEscape(getRedirectorUrl($url))) . '" class="bbc_link"' .
        ($tag === 'url' ? ' target="_blank"' : '') . (!empty($rel) ? ' rel="' . implode(' ', $rel) . '"' : '') . '>';
}

function redirectorGuestEqualsCode(&$tag, &$data, $disabled = [])
{
    $url = redirectorBbcUrl($data[1], $tag['tag']);
    $hidden = redirectorHideLink($url);
    if ($hidden) {
        $label = redirectorHiddenMessage();
    } else {
        // Preserve the normal range of label formatting, including linked images.
        $allowed = [];
        foreach (parse_bbc(false) as $code) {
            if (!in_array($code['tag'], ['url', 'iurl', 'email', 'ftp'], true)) {
                $allowed[] = $code['tag'];
            }
        }
        $label = parse_bbc($data[0], true, '', array_unique($allowed));
    }
    $tag['content'] = '$1';
    // Nothing from the original hidden destination or label enters substitution.
    $data = [!empty($disabled[$tag['tag']]) ? $label : redirectorBbcBefore($url, $tag['tag']) . $label . '</a>', ''];
}

/**
 * Parse unparsed content tag
 * @param $tag
 * @param $data
 */
function changeUrlUnparsedContentCode(&$tag, &$data, $disabled = [])
{
    $label = redirectorEscape(html_entity_decode(strtr($data, ['<br />' => '', '<br>' => '']), ENT_QUOTES, 'UTF-8'));
    $url = redirectorBbcUrl($data, $tag['tag']);
    if (redirectorHideLink($url)) {
        $label = redirectorHiddenMessage();
    }
    $tag['content'] = !empty($disabled[$tag['tag']]) ? '$1' : redirectorBbcBefore($url, $tag['tag']) . '$1</a>';
    $data = $label;
}

/**
 * Parse unparsed equals tag
 * @param $tag
 * @param $data
 */
function changeUrlUnparsedEqualsCode(&$tag, &$data, $disabled = [])
{
    $data = redirectorBbcUrl($data, $tag['tag']);
    if (empty($disabled[$tag['tag']])) {
        $tag['before'] = redirectorBbcBefore($data, $tag['tag']);
        $tag['after'] = '</a>';
    }
}
