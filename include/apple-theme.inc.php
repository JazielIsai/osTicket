<?php
/*********************************************************************
    apple-theme.inc.php

    Emits the stylesheets of the Apple-inspired theme (assets/apple/).
    The theme is a layer over the stock styles, so osTicket upgrades to
    assets/default, css/ and scp/css/ keep working underneath it.

    Usage:  $theme_surface = 'client' | 'staff' | 'staff-login';
            include INCLUDE_DIR . 'apple-theme.inc.php';

    The client and staff header templates are restructured for this theme
    (glass top bar), so the stock look is not restored just by dropping
    these stylesheets.
**********************************************************************/

$theme_files = array('css/base.css');
switch ($theme_surface ?? 'client') {
case 'staff':
    $theme_files[] = 'css/scp.css';
    $theme_files[] = 'css/icons.css';
    $theme_files[] = 'css/sidebar.css';
    break;
case 'staff-login':
    $theme_files[] = 'css/scp.css';
    break;
default:
    $theme_files[] = 'css/portal.css';
}

$theme_files[] = 'css/dark.css';

// Apply the saved or system appearance before first paint.
echo "    <script>(function(){var t;try{t=localStorage.getItem('ap-theme')}catch(e){}"
    ."if(!t&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches)t='dark';"
    ."document.documentElement.setAttribute('data-theme',t||'light');"
    ."try{if(localStorage.getItem('ap-sidebar')==='collapsed')document.documentElement.classList.add('ap-sb-collapsed')}catch(e){}})();</script>\n";

foreach ($theme_files as $f) {
    $mtime = @filemtime(ROOT_DIR . 'assets/apple/' . $f);
    printf('    <link rel="stylesheet" type="text/css" href="%sassets/apple/%s?v=%s">' . "\n",
        ROOT_PATH, $f, $mtime ?: GIT_VERSION);
}

$mtime = @filemtime(ROOT_DIR . 'assets/apple/js/theme.js');
printf('    <script defer src="%sassets/apple/js/theme.js?v=%s"></script>' . "\n",
    ROOT_PATH, $mtime ?: GIT_VERSION);

if (($theme_surface ?? 'client') === 'staff') {
    $mtime = @filemtime(ROOT_DIR . 'assets/apple/js/sidebar.js');
    printf('    <script defer src="%sassets/apple/js/sidebar.js?v=%s"></script>' . "\n",
        ROOT_PATH, $mtime ?: GIT_VERSION);
}
