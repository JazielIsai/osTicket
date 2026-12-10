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
    break;
case 'staff-login':
    $theme_files[] = 'css/scp.css';
    break;
default:
    $theme_files[] = 'css/portal.css';
}

foreach ($theme_files as $f) {
    $mtime = @filemtime(ROOT_DIR . 'assets/apple/' . $f);
    printf('    <link rel="stylesheet" type="text/css" href="%sassets/apple/%s?v=%s">' . "\n",
        ROOT_PATH, $f, $mtime ?: GIT_VERSION);
}
