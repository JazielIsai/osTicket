<?php
if(!defined('OSTCLIENTINC')) die('Access Denied');

$email=Format::input($_POST['lemail']?$_POST['lemail']:$_GET['e']);
$ticketid=Format::input($_POST['lticket']?$_POST['lticket']:$_GET['t']);

$byEmail = $cfg->isClientEmailVerificationRequired();
$sent = !empty($msg) && empty($errors['err']);
$err = $errors['login'] ?: $errors['err'];
?>
<div class="ap-auth">
<?php if ($sent) { ?>
<div class="ap-auth-card ap-auth-done" role="status">
    <span class="ap-auth-mark is-ok" aria-hidden="true"><i class="icon-envelope-alt"></i></span>
    <h1 class="ap-auth-title"><?php echo __('Revisa tu correo'); ?></h1>
    <p class="ap-auth-sub"><?php echo __('Te enviamos un enlace para ver tu solicitud. Ábrelo desde el mismo dispositivo o cualquier otro.'); ?></p>
    <ul class="ap-auth-tips">
        <li><?php echo __('Puede tardar unos minutos en llegar.'); ?></li>
        <li><?php echo __('Si no lo ves, revisa la carpeta de spam o correo no deseado.'); ?></li>
    </ul>
    <a class="ap-auth-submit ap-auth-btnlink" href="index.php"><?php echo __('Volver al inicio'); ?></a>
    <p class="ap-auth-alt"><a href="view.php"><?php echo __('Usar otro correo o número'); ?></a></p>
</div>
<?php } else { ?>
<form action="login.php" method="post" class="ap-auth-card" id="ap-status" novalidate>
    <?php csrf_token(); ?>
    <span class="ap-auth-mark is-green" aria-hidden="true"><i class="icon-ticket"></i></span>
    <h1 class="ap-auth-title"><?php echo __('Sigue tu solicitud'); ?></h1>
    <p class="ap-auth-sub"><?php echo $byEmail
        ? __('Escribe tu correo y el número de seguimiento. Te enviaremos un enlace para verla.')
        : __('Escribe tu correo y el número de seguimiento para ver su avance y las respuestas.'); ?></p>

<?php if ($err) { ?>
    <div class="ap-auth-error" role="alert"><i class="icon-warning-sign"></i>
        <?php echo __('No encontramos una solicitud con ese correo y número. Revisa los datos e inténtalo de nuevo.'); ?></div>
<?php } ?>

    <label class="ap-field">
        <span><?php echo __('Correo electrónico'); ?></span>
        <input id="email" type="email" name="lemail" value="<?php echo $email; ?>"
            placeholder="<?php echo __('tu@correo.com'); ?>" autocomplete="email" autocapitalize="off"
            spellcheck="false" required autofocus class="nowarn">
    </label>
    <label class="ap-field">
        <span><?php echo __('Número de seguimiento'); ?></span>
        <input id="ticketno" type="text" name="lticket" value="<?php echo $ticketid; ?>"
            placeholder="<?php echo __('Por ejemplo: 051243'); ?>" autocomplete="off" required class="nowarn">
        <small class="ap-field-hint"><i class="icon-info-sign"></i> <?php
            echo __('Viene en el asunto del correo que te enviamos al crear tu solicitud, junto al signo #.'); ?></small>
    </label>

    <button type="submit" class="ap-auth-submit"><?php echo $byEmail ? __('Enviarme el enlace') : __('Ver mi solicitud'); ?></button>
</form>
<?php } ?>

<div class="ap-auth-side">
<?php if ($cfg && $cfg->getClientRegistrationMode() !== 'disabled') { ?>
    <a class="ap-auth-link" href="login.php">
        <span class="as-tile-icon is-blue"><i class="icon-user"></i></span>
        <span><strong><?php echo __('¿Tienes cuenta?'); ?></strong>
        <small><?php echo __('Inicia sesión para ver todas tus solicitudes en un solo lugar.'); ?></small></span>
        <i class="icon-angle-right"></i>
    </a>
<?php } ?>
<?php if ($cfg->getClientRegistrationMode() != 'disabled' || !$cfg->isClientLoginRequired()) { ?>
    <a class="ap-auth-link" href="open.php">
        <span class="as-tile-icon is-green"><i class="icon-edit"></i></span>
        <span><strong><?php echo __('¿Perdiste tu número?'); ?></strong>
        <small><?php echo __('Contacta a soporte y menciona tu caso; te ayudamos a encontrarlo.'); ?></small></span>
        <i class="icon-angle-right"></i>
    </a>
<?php } ?>
<?php if ($cfg && $cfg->isClientRegistrationEnabled()) { ?>
    <p class="ap-auth-agent"><?php echo __('¿Escribes seguido?'); ?>
        <a href="account.php?do=create"><?php echo __('Crea una cuenta gratis'); ?></a></p>
<?php } ?>
</div>
</div>
