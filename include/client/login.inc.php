<?php
if(!defined('OSTCLIENTINC')) die('Access Denied');

$email=Format::input($_POST['luser']?:$_GET['e']);
$passwd=Format::input($_GET['t']); // never echo a posted password back into the page

?>
<div class="ap-auth">
<form action="login.php" method="post" class="ap-auth-card" id="ap-login" novalidate>
    <?php csrf_token(); ?>
    <span class="ap-auth-mark" aria-hidden="true"><i class="icon-user"></i></span>
    <h1 class="ap-auth-title"><?php echo __('Inicia sesión'); ?></h1>
    <p class="ap-auth-sub"><?php echo __('Entra para ver y dar seguimiento a todas tus solicitudes.'); ?></p>

<?php
// Failed sign-ins get one plain message inside the card (the generic banner is hidden).
$loginErr = $suggest_pwreset
    ? __('El correo o la contraseña no coinciden. Revisa e inténtalo de nuevo.')
    : ($errors['login'] ?: $errors['err']);
if ($loginErr) { ?>
    <div class="ap-auth-error" role="alert"><i class="icon-warning-sign"></i> <?php echo Format::htmlchars($loginErr); ?></div>
<?php } ?>

    <label class="ap-field">
        <span><?php echo __('Correo electrónico o usuario'); ?></span>
        <input id="username" type="text" name="luser" value="<?php echo $email; ?>"
            autocomplete="username" autocapitalize="off" spellcheck="false" required autofocus class="nowarn">
    </label>
    <label class="ap-field">
        <span class="ap-field-row"><?php echo __('Contraseña'); ?>
<?php if ($cfg->getClientRegistrationMode() != 'disabled' || $suggest_pwreset) { ?>
            <a href="pwreset.php" class="<?php if ($suggest_pwreset) echo 'is-hint'; ?>"><?php echo __('¿La olvidaste?'); ?></a>
<?php } ?>
        </span>
        <span class="ap-pass">
            <input id="passwd" type="password" name="lpasswd" maxlength="128" value="<?php echo $passwd; ?>"
                autocomplete="current-password" required class="nowarn">
            <button type="button" class="ap-pass-toggle" aria-label="<?php echo __('Mostrar contraseña'); ?>"
                data-show="<?php echo __('Mostrar'); ?>" data-hide="<?php echo __('Ocultar'); ?>"><?php echo __('Mostrar'); ?></button>
        </span>
    </label>

    <button type="submit" class="ap-auth-submit"><?php echo __('Inicia sesión'); ?></button>

<?php
$ext_bks = array();
foreach (UserAuthenticationBackend::allRegistered() as $bk)
    if ($bk instanceof ExternalAuthentication)
        $ext_bks[] = $bk;
if (count($ext_bks)) { ?>
    <div class="ap-auth-or"><span><?php echo __('o continúa con'); ?></span></div>
<?php foreach ($ext_bks as $bk) { ?>
    <div class="external-auth"><?php $bk->renderExternalLink(); ?></div>
<?php }
} ?>

<?php if ($cfg && $cfg->isClientRegistrationEnabled()) { ?>
    <p class="ap-auth-alt"><?php echo __('¿No tienes cuenta?'); ?>
        <a href="account.php?do=create"><?php echo __('Crea una gratis'); ?></a></p>
<?php } ?>
</form>

<div class="ap-auth-side">
<?php if ($cfg->getClientRegistrationMode() != 'disabled' || !$cfg->isClientLoginRequired()) { ?>
    <a class="ap-auth-link" href="open.php">
        <span class="as-tile-icon is-blue"><i class="icon-edit"></i></span>
        <span><strong><?php echo __('¿Solo quieres reportar algo?'); ?></strong>
        <small><?php echo __('No necesitas cuenta. Contacta a soporte con tu correo.'); ?></small></span>
        <i class="icon-angle-right"></i>
    </a>
<?php } ?>
    <a class="ap-auth-link" href="view.php">
        <span class="as-tile-icon is-green"><i class="icon-ticket"></i></span>
        <span><strong><?php echo __('Seguir una solicitud sin cuenta'); ?></strong>
        <small><?php echo __('Usa tu correo y el número de seguimiento que te enviamos.'); ?></small></span>
        <i class="icon-angle-right"></i>
    </a>
    <p class="ap-auth-agent"><?php echo __('¿Eres parte del equipo de soporte?'); ?>
        <a href="<?php echo ROOT_PATH; ?>scp/"><?php echo __('Entra al panel de agentes'); ?></a></p>
</div>
</div>
<script>
(function () {
    var b = document.querySelector('#ap-login .ap-pass-toggle'), p = document.getElementById('passwd');
    if (!b || !p) return;
    b.addEventListener('click', function () {
        var show = p.type === 'password';
        p.type = show ? 'text' : 'password';
        b.textContent = show ? b.dataset.hide : b.dataset.show;
        b.setAttribute('aria-label', show ? <?php echo json_encode(__('Ocultar contraseña'), JSON_HEX_TAG|JSON_UNESCAPED_UNICODE); ?> : <?php echo json_encode(__('Mostrar contraseña'), JSON_HEX_TAG|JSON_UNESCAPED_UNICODE); ?>);
        p.focus();
    });
})();
</script>
