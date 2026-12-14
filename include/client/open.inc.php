<?php
if(!defined('OSTCLIENTINC')) die('Access Denied!');
$info=array();
if($thisclient && $thisclient->isValid()) {
    $info=array('name'=>$thisclient->getName(),
                'email'=>$thisclient->getEmail(),
                'phone'=>$thisclient->getPhoneNumber());
}

$info=($_POST && $errors)?Format::htmlchars($_POST):$info;

$form = null;
$public_topics = Topic::getPublicHelpTopics();
if (!$info['topicId']) {
    if (array_key_exists('topicId', $_GET)
            && preg_match('/^\d+$/', $_GET['topicId'])
            && isset($public_topics[(int) $_GET['topicId']]))
        $info['topicId'] = intval($_GET['topicId']);
    else
        $info['topicId'] = $cfg->getDefaultTopicId();
}
if (!isset($public_topics[$info['topicId']]))
    $info['topicId'] = 0;

$forms = array();
if ($info['topicId'] && ($topic=Topic::lookup($info['topicId']))) {
    foreach ($topic->getForms() as $F) {
        if (!$F->hasAnyVisibleFields())
            continue;
        if ($_POST) {
            $F = $F->instanciate();
            $F->isValidForClient();
        }
        $forms[] = $F->getForm();
    }
}


// Icon for each help topic, picked from its name.
function ap_topic_icon($name) {
    $n = mb_strtolower($name);
    foreach (array('acces|acceso|login|contrase|password|cuenta|account' => 'icon-key',
                   'problem|error|falla|bug|issue|report' => 'icon-warning-sign',
                   'feedback|sugerenc|opini|comentario' => 'icon-comments',
                   'factur|pago|billing|invoice|payment' => 'icon-credit-card',
                   'inquiry|consulta|pregunta|question|general' => 'icon-question-sign') as $re => $ic)
        if (preg_match('/'.$re.'/u', $n)) return $ic;
    return 'icon-tag';
}
$isCaptcha = $cfg && $cfg->isCaptchaEnabled() && (!$thisclient || !$thisclient->isValid());
?>
<div class="ap-open">
<header class="ap-open-head">
    <h1><?php echo __('Contacta a soporte'); ?></h1>
    <p><?php echo __('Cuéntanos qué pasa. Te enviaremos un número de seguimiento por correo y te responderemos lo antes posible.'); ?></p>
</header>

<?php if ($errors && !empty($_POST)) { ?>
<div class="ap-open-alert" role="alert"><i class="icon-warning-sign"></i>
    <?php echo __('Revisa los campos marcados en rojo para poder enviar tu solicitud.'); ?></div>
<?php } ?>

<div class="ap-open-grid">
<form id="ticketForm" class="ap-open-form" method="post" action="open.php" enctype="multipart/form-data">
  <?php csrf_token(); ?>
  <input type="hidden" name="a" value="open">

  <section class="ap-step">
    <h2 class="ap-step-title"><span class="ap-step-n">1</span><?php echo __('Tus datos'); ?></h2>
<?php if (!$thisclient) { ?>
    <p class="ap-step-hint"><?php echo __('Usaremos tu correo para enviarte las respuestas.'); ?></p>
    <table class="ap-form-table"><tbody>
<?php
        $uform = UserForm::getUserForm()->getForm($_POST);
        if ($_POST) $uform->isValid();
        $uform->render(array('staff' => false, 'mode' => 'create'));
?>
    </tbody></table>
<?php } else { ?>
    <div class="ap-who">
        <span class="ap-who-avatar"><?php echo Format::htmlchars(mb_strtoupper(mb_substr((string) $thisclient->getName(), 0, 1))); ?></span>
        <span><strong><?php echo Format::htmlchars($thisclient->getName()); ?></strong>
        <small><?php echo Format::htmlchars($thisclient->getEmail()); ?></small></span>
    </div>
<?php } ?>
  </section>

  <section class="ap-step">
    <h2 class="ap-step-title"><span class="ap-step-n">2</span><?php echo __('¿Sobre qué es tu solicitud?'); ?></h2>
    <div class="ap-topics" role="radiogroup" aria-label="<?php echo __('Help Topic'); ?>">
<?php foreach ($public_topics as $id => $name) {
        $parts = array_map('trim', explode('/', $name));
        $leaf = array_pop($parts); ?>
        <label class="ap-topic-opt">
            <input type="radio" name="topicId" value="<?php echo (int) $id; ?>" <?php
                if ($info['topicId'] == $id) echo 'checked'; ?>>
            <span class="ap-topic-icon"><i class="<?php echo ap_topic_icon($name); ?>"></i></span>
            <span class="ap-topic-name"><?php echo Format::htmlchars($leaf); ?>
<?php if ($parts) { ?><small><?php echo Format::htmlchars(implode(' › ', $parts)); ?></small><?php } ?>
            </span>
        </label>
<?php } ?>
    </div>
<?php if (!empty($errors['topicId'])) { ?>
    <div class="error"><?php echo Format::htmlchars($errors['topicId']); ?></div>
<?php } ?>
  </section>

  <section class="ap-step">
    <h2 class="ap-step-title"><span class="ap-step-n">3</span><?php echo __('Describe lo que pasa'); ?></h2>
    <p class="ap-step-empty"<?php if ($forms) echo ' hidden'; ?>><?php echo __('Elige un tema arriba para ver los campos que necesitamos.'); ?></p>
    <table class="ap-form-table"><tbody id="dynamic-form">
        <?php
        $options = array('mode' => 'create');
        foreach ($forms as $form) {
            include(CLIENTINC_DIR . 'templates/dynamic-form.tmpl.php');
        } ?>
    </tbody></table>
<?php if ($isCaptcha) {
        if ($_POST && $errors && !$errors['captcha'])
            $errors['captcha'] = __('Please re-enter the text again'); ?>
    <div class="ap-captcha">
        <label for="captcha"><?php echo __('Escribe el texto de la imagen'); ?></label>
        <div><img src="captcha.php" alt="CAPTCHA">
        <input id="captcha" type="text" name="captcha" size="6" autocomplete="off"></div>
<?php if (!empty($errors['captcha'])) { ?><div class="error"><?php echo $errors['captcha']; ?></div><?php } ?>
    </div>
<?php } ?>
  </section>

  <div class="ap-open-actions">
    <a class="ap-open-cancel" href="index.php" id="ap-open-cancel"><?php echo __('Cancelar'); ?></a>
    <button type="submit" class="ap-open-submit"><?php echo __('Enviar solicitud'); ?></button>
  </div>
</form>

<aside class="ap-open-aside">
    <div class="ap-open-box">
        <h3><?php echo __('¿Qué pasa después?'); ?></h3>
        <ol class="ap-open-next">
            <li><?php echo __('Recibes un correo con tu número de seguimiento.'); ?></li>
            <li><?php echo __('Una persona de nuestro equipo revisa tu caso.'); ?></li>
            <li><?php echo __('Te respondemos por correo y en tu solicitud.'); ?></li>
        </ol>
<?php require_once CLIENTINC_DIR.'support-info.inc.php'; $apSupport = ap_support_info(); ?>
        <ul class="as-expect">
            <li><i class="icon-time"></i> <?php echo $apSupport['hours']; ?></li>
            <li><i class="icon-envelope-alt"></i> <?php echo $apSupport['response']; ?></li>
        </ul>
    </div>
<?php if ($cfg && $cfg->isKnowledgebaseEnabled()) { ?>
    <a class="ap-open-box ap-open-tip" href="kb/index.php">
        <i class="icon-lightbulb"></i>
        <span><strong><?php echo __('¿Ya revisaste las guías?'); ?></strong>
        <small><?php echo __('Muchas dudas se resuelven al instante en Guías y respuestas.'); ?></small></span>
    </a>
<?php } ?>
</aside>
</div>
</div>
<script>
$(function () {
    var $dyn = $('#dynamic-form'), $empty = $('.ap-step-empty');
    $('.ap-topics').on('change', 'input[name=topicId]', function () {
        var data = $(':input[name]', $dyn).serialize();
        $.ajax('ajax.php/form/help-topic/' + this.value, {
            data: data, dataType: 'json',
            success: function (json) {
                $dyn.empty().append(json.html);
                $(document.head).append(json.media);
                $empty.prop('hidden', $.trim(json.html).length > 0);
            }
        });
    });
    $('#ap-open-cancel').on('click', function () {
        $('.richtext').each(function () {
            var r = $(this).data('redactor');
            if (r && r.opts.draftDelete) r.plugin.draft.deleteDraft();
        });
    });
});
</script>
