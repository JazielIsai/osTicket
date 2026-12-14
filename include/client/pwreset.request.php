<?php
if(!defined('OSTCLIENTINC')) die('Access Denied');

$userid=Format::input($_POST['userid']);
?>
<div class="ap-auth is-single">
<form action="pwreset.php" method="post" id="clientLogin" class="ap-auth-card">
    <?php csrf_token(); ?>
    <input type="hidden" name="do" value="sendmail"/>
    <span class="ap-auth-mark" aria-hidden="true"><i class="icon-key"></i></span>
    <h1 class="ap-auth-title"><?php echo __('¿Olvidaste tu contraseña?'); ?></h1>
    <p class="ap-auth-sub"><?php echo __('Escribe tu correo o usuario y te enviaremos un enlace para crear una nueva.'); ?></p>
<?php if ($banner && $_POST) { ?>
    <div class="ap-auth-error" role="alert"><i class="icon-warning-sign"></i> <?php echo Format::htmlchars($banner); ?></div>
<?php } ?>
    <label class="ap-field">
        <span><?php echo __('Correo electrónico o usuario'); ?></span>
        <input id="username" type="text" name="userid" value="<?php echo $userid; ?>"
            autocomplete="username" autocapitalize="off" spellcheck="false" required autofocus>
    </label>
    <button type="submit" class="ap-auth-submit"><?php echo __('Enviar enlace'); ?></button>
    <p class="ap-auth-alt"><a href="login.php"><?php echo __('Volver a iniciar sesión'); ?></a></p>
</form>
</div>
