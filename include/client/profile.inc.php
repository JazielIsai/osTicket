<?php require_once INCLUDE_DIR.'class.emailchange.php'; ?>
<div class="ct-formpage">
<header class="ct-formhead">
    <h1 class="ct-title"><?php echo __('Mi perfil'); ?></h1>
    <p class="kb-lead"><?php echo __('Mantén tus datos al día para que podamos contactarte.'); ?></p>
</header>
<form action="profile.php" method="post" class="ct-form">
  <?php csrf_token(); ?>
<table width="800" class="padded">
<?php
foreach ($user->getForms() as $f) {
    if ($f->getDynamicForm()->get('type') == 'U'
            && ($email = $f->getField('email')))
        $email->configure('disabled', true);
    $f->render(['staff' => false]);
}
if ($acct = $thisclient->getAccount()) {
    $info=$acct->getInfo();
    $info=Format::htmlchars(($errors && $_POST)?$_POST:$info);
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
<?php if ($cfg->getSecondaryLanguages()) { ?>
    <tr>
        <td width="180">
            <?php echo __('Preferred Language'); ?>:
        </td>
        <td>
    <?php
    $langs = Internationalization::getConfiguredSystemLanguages(); ?>
            <select name="lang">
                <option value="">&mdash; <?php echo __('Use Browser Preference'); ?> &mdash;</option>
<?php foreach($langs as $l) {
$selected = ($info['lang'] == $l['code']) ? 'selected="selected"' : ''; ?>
                <option value="<?php echo $l['code']; ?>" <?php echo $selected;
                    ?>><?php echo Internationalization::getLanguageDescription($l['code']); ?></option>
<?php } ?>
            </select>
            <span class="error">&nbsp;<?php echo $errors['lang']; ?></span>
        </td>
    </tr>
<?php }
      if ($acct->isPasswdResetEnabled()) { ?>
<tr>
    <td colspan="2">
        <div><hr><h3><?php echo __('Access Credentials'); ?></h3></div>
    </td>
</tr>
<?php if (!isset($_SESSION['_client']['reset-token'])) { ?>
<tr>
    <td width="180">
        <?php echo __('Current Password'); ?>:
    </td>
    <td>
        <input type="password" size="18" name="cpasswd" maxlength="128" value="<?php echo $info['cpasswd']; ?>">
        &nbsp;<span class="error">&nbsp;<?php echo $errors['cpasswd']; ?></span>
    </td>
</tr>
<?php } ?>
<tr>
    <td width="180">
        <?php echo __('New Password'); ?>:
    </td>
    <td>
        <input type="password" size="18" name="passwd1" maxlength="128" value="<?php echo $info['passwd1']; ?>">
        &nbsp;<span class="error">&nbsp;<?php echo $errors['passwd1']; ?></span>
    </td>
</tr>
<tr>
    <td width="180">
        <?php echo __('Confirm New Password'); ?>:
    </td>
    <td>
        <input type="password" size="18" name="passwd2" maxlength="128" value="<?php echo $info['passwd2']; ?>">
        &nbsp;<span class="error">&nbsp;<?php echo $errors['passwd2']; ?></span>
    </td>
</tr>
<?php } ?>
<?php } ?>
</table>
<div class="ct-form-actions">
    <a class="ap-open-cancel" href="index.php"><?php echo __('Cancelar'); ?></a>
    <button type="submit" class="ap-open-submit"><?php echo __('Guardar cambios'); ?></button>
</div>
</form>
<?php if (ClientEmailChange::canRequest($user)) {
    if ($pending = ClientEmailChange::pending($user)) { ?>
<p class="ct-note"><?php echo __('Pending email change to'); ?>
    <strong><?php echo Format::htmlchars($pending['address']); ?></strong>.
    <?php echo __('Check that inbox for the confirmation link. Your current email remains active until confirmation.'); ?>
</p>
<?php } ?>
<p class="ct-note"><a href="email-change.php"><i class="icon-envelope"></i> <?php echo __('Cambiar mi correo electrónico'); ?></a></p>
<?php } ?>
</div>
