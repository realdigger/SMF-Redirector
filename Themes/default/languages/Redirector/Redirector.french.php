<?php
/**
 * @package SMF Redirector
 * @file Redirector.english-utf8.php
 * @author digger <https://github.com/realdigger/SMF-Redirector>
 * @copyright Copyright (c) 2015-2017, digger
 * @license The MIT License (MIT) https://opensource.org/licenses/MIT
 * @French transtation, alexetgus, http://chez-oim.org
 * @version 1.2.8
 */

$txt['redirector_description']               = 'Rediriger et cacher les liens externes. Vous devez ajouter &agrave; votre fichier robots.txt<br> 
Disallow: /*action={ACTION};';
$txt['redirector_admin_menu']                = 'Redirecteur de liens';
$txt['redirector_enabled']                   = 'Permettre la redirection';
$txt['redirector_guest_only']                = 'Pour invit&eacute;s seulement';
$txt['redirector_mode']                      = 'Mode de redirection';
$txt['redirector_mode_immediate']            = 'instantan&eacute;';
$txt['redirector_mode_delayed']              = 'retard&eacute;';
$txt['redirector_delay']                     = 'D&eacute;lai en secondes';
$txt['redirector_whitelist']                 = 'Liste blanche de domaines';
$txt['redirector_whitelist_sub']             = 'Un domaine par ligne';
$txt['redirector_page_title']                = 'Rediriger vers un lien externe';
$txt['redirector_hide_links_title']          = 'Cacher les liens';
$txt['redirector_hide_guest_links']          = 'Cacher les liens pour les invit&eacute;s (sauf liste blanche)';
$txt['redirector_hide_guest_message']        = '[Connexion ou inscription]';
$txt['redirector_hide_guest_custom_message'] = 'Message &agrave; afficher lorsque le lien est cach&eacute;';
$txt['whoall_go']                            = 'Suivre le lien externe';
$txt['redirector_nofollow_links']            = 'Ajouter rel="nofollow noopener noreferrer" sur les liens';
$txt['redirector_page_text']                 = 'Vous allez suivre un lien externe. Vous serez redirig&eacute; dans {TIME} sec.';
$txt['redirector_page_settings_title'] = 'Page de redirection';
$txt['redirector_page_guests_text'] = 'Mod&egrave;le pour les invit&eacute;s';
$txt['redirector_page_members_text'] = 'Mod&egrave;le pour les membres';
$txt['redirector_page_text_sub'] = 'HTML autoris&eacute;. {LINK} affiche l&rsquo;adresse, {TIME} le d&eacute;lai.';
$txt['redirector_nofollow_links_sub'] = 'Liens externes hors liste blanche, dans les deux modes.';
$txt['redirector_extra_title'] = 'Options suppl&eacute;mentaires';
$txt['redirector_check_referrer'] = 'V&eacute;rifier le domaine HTTP_REFERER du forum';
$txt['redirector_check_sub'] = 'Protection contre l&rsquo;utilisation externe. Peut bloquer Tapatalk ou SSI.';
$txt['redirector_check_session'] = 'Prot&eacute;ger les liens par une cl&eacute; de session';
$txt['redirector_check_signature'] = 'Signer les destinations avec un secret serveur';
$txt['redirector_check_signature_sub'] = 'Les liens sign&eacute;s fonctionnent entre sessions si les autres v&eacute;rifications sont d&eacute;sactiv&eacute;es. Les anciens liens non sign&eacute;s ne fonctionnent plus.';
$txt['redirector_signature_random_error'] = 'Impossible de g&eacute;n&eacute;rer un secret s&eacute;curis&eacute;. Activez une source al&eacute;atoire s&eacute;curis&eacute;e.';
$txt['redirector_protection_title'] = 'Protection des liens';
$txt['redirector_action_name'] = 'Nom de l&rsquo;action de redirection';
$txt['redirector_action_name_sub'] = 'Remplace go dans index.php?action=go;url=...';
$txt['redirector_invalid_action'] = 'Utilisez 1-40 lettres ASCII, chiffres ou tirets bas, en commen&ccedil;ant par une lettre. L&rsquo;action doit &ecirc;tre libre.';
$txt['redirector_delay_sub'] = '0-3600 secondes. Un lien permet aussi le passage manuel.';
$txt['redirector_invalid_settings'] = 'Format incorrect. Rechargez le formulaire.';
