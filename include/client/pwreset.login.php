<?php
if(!defined('OSTCLIENTINC')) die('Access Denied');

$userid=Format::input($_POST['userid']);
?>
<div class="ap-auth is-single">
<form action="pwreset.php" method="post" id="clientLogin" class="ap-auth-card">
    <?php csrf_token(); ?>
    <input type="hidden" name="do" value="reset"/>
    <input type="hidden" name="token" value="<?php echo Format::htmlchars($_REQUEST['token']); ?>"/>
    <span class="ap-auth-mark is-ok" aria-hidden="true"><i class="icon-lock"></i></span>
    <h1 class="ap-auth-title"><?php echo __('Confirma que eres tú'); ?></h1>
    <p class="ap-auth-sub"><?php echo __('Escribe otra vez tu correo o usuario. Después podrás elegir una contraseña nueva.'); ?></p>
<?php if ($banner && $_POST) { ?>
    <div class="ap-auth-error" role="alert"><i class="icon-warning-sign"></i> <?php echo Format::htmlchars($banner); ?></div>
<?php } ?>
    <label class="ap-field">
        <span><?php echo __('Correo electrónico o usuario'); ?></span>
        <input id="username" type="text" name="userid" value="<?php echo $userid; ?>"
            autocomplete="username" autocapitalize="off" spellcheck="false" required autofocus>
    </label>
    <button type="submit" class="ap-auth-submit"><?php echo __('Continuar'); ?></button>
</form>
</div>
