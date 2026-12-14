<?php
$info = $_POST;
if (!isset($info['timezone']))
    $info += array(
        'backend' => null,
    );
if (isset($user) && $user instanceof ClientCreateRequest) {
    $bk = $user->getBackend();
    $uinfo = $user->getInfo();
    if (isset($uinfo['email']) && is_string($uinfo['email'])
            && Validator::is_email($uinfo['email'])) {
        if (!isset($_SESSION['_client']) || !is_array($_SESSION['_client']))
            $_SESSION['_client'] = array();

        $import = array(
            'token' => Misc::randCode(48),
            'backend' => $bk->getBkId(),
            'username' => $user->getUsername(),
            'email' => $uinfo['email'],
            'expires' => time() + 900,
        );
        $_SESSION['_client']['registration_import'] = $import;

        $info = array_merge($info, array(
            'backend' => $import['backend'],
            'username' => $import['username'],
            'import_token' => $import['token'],
        ));
    }
    else {
        // Without a provider email, use normal email-verified registration.
        unset($_SESSION['_client']['registration_import']);
        unset($_POST['backend'], $_POST['username'], $_POST['import_token']);
        $info['backend'] = null;
        unset($info['username'], $info['import_token']);
    }
}
$info = Format::htmlchars(($errors && $_POST)?$_POST:$info);

?>
<div class="ct-formpage">
<header class="ct-formhead">
    <h1 class="ct-title"><?php echo __('Crea tu cuenta'); ?></h1>
    <p class="kb-lead"><?php echo __('Con una cuenta ves todas tus solicitudes en un solo lugar. Te enviaremos un correo para confirmar tu dirección y elegir tu contraseña.'); ?></p>
</header>
<form action="account.php" method="post" class="ct-form">
  <?php csrf_token(); ?>
  <input type="hidden" name="do" value="<?php echo $info['backend'] ? 'import' : 'create'; ?>" />
<table width="800" class="padded">
<tbody>
<?php
    $cf = $user_form ?: UserForm::getInstance();
    $cf->render(array('staff' => false, 'mode' => 'create'));
?>
<tr>
    <td colspan="2">
        <div><hr><h3><?php echo __('Preferences'); ?></h3>
        </div>
    </td>
</tr>
    <tr>
        <td width="180">
            <?php echo __('Time Zone');?>:
        </td>
        <td>
            <?php
            $TZ_NAME = 'timezone';
            $TZ_TIMEZONE = $info['timezone'];
            include INCLUDE_DIR.'staff/templates/timezone.tmpl.php'; ?>
            <div class="error"><?php echo $errors['timezone']; ?></div>
        </td>
    </tr>
<tr>
    <td colspan=2">
        <div><hr><h3><?php echo __('Access Credentials'); ?></h3></div>
    </td>
</tr>
<?php if ($info['backend']) { ?>
<tr>
    <td width="180">
        <?php echo __('Login With'); ?>:
    </td>
    <td>
        <input type="hidden" name="backend" value="<?php echo $info['backend']; ?>"/>
        <input type="hidden" name="username" value="<?php echo $info['username']; ?>"/>
        <input type="hidden" name="import_token" value="<?php echo $info['import_token']; ?>"/>
<?php foreach (UserAuthenticationBackend::allRegistered() as $bk) {
    if ($bk->getBkId() == $info['backend']) {
        echo $bk->getName();
        break;
    }
} ?>
    </td>
</tr>
<?php } else { ?>
<tr>
    <td colspan="2">
        <?php echo __('Al crear la cuenta te enviaremos un correo para confirmar tu dirección y elegir tu contraseña.'); ?>
    </td>
</tr>
<?php } ?>
</tbody>
</table>
<div class="ct-form-actions">
    <a class="ap-open-cancel" href="index.php"><?php echo __('Cancelar'); ?></a>
    <button type="submit" class="ap-open-submit"><?php echo __('Crear cuenta'); ?></button>
</div>
<p class="ap-auth-alt"><?php echo __('¿Ya tienes cuenta?'); ?> <a href="login.php"><?php echo __('Inicia sesión'); ?></a></p>
</form>
</div>
<?php if (!isset($info['timezone'])) { ?>
<!-- Auto detect client's timezone where possible -->
<script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/jstz.min.js"></script>
<script type="text/javascript">
$(function() {
    var zone = jstz.determine();
    $('#timezone-dropdown').val(zone.name()).trigger('change');
});
</script>
<?php }
