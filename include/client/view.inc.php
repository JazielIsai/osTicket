<?php
if(!defined('OSTCLIENTINC') || !$thisclient || !$ticket || !$ticket->checkUserAccess($thisclient)) die('Access Denied!');

$info=($_POST && $errors)?Format::htmlchars($_POST):array();

$type = array('type' => 'viewed');
Signal::send('object.view', $ticket, $type);

$dept = $ticket->getDept();

if ($ticket->isClosed() && !$ticket->isReopenable())
    $warn = sprintf(__('%s is marked as closed and cannot be reopened.'), __('This ticket'));

//Making sure we don't leak out internal dept names
if(!$dept || !$dept->isPublic())
    $dept = $cfg->getDefaultDept();

$state = ($S = $ticket->getStatus()) ? $S->getState() : 'open';
$isAnswered = $ticket->isAnswered();
$canEdit = $ticket->hasClientEditableFields() && $thisclient->getId() == $ticket->getUserId();
?>
<div class="ct-view">
<header class="ct-head">
    <nav class="kb-crumbs" aria-label="<?php echo __('Ruta'); ?>">
        <a href="tickets.php"><?php echo __('Mis solicitudes'); ?></a>
        <i class="icon-angle-right" aria-hidden="true"></i>
        <span aria-current="page">#<?php echo $ticket->getNumber(); ?></span>
    </nav>
    <h1 class="ct-title"><?php $subject_field = TicketForm::getInstance()->getField('subject');
        echo $subject_field->display($ticket->getSubject()); ?></h1>
    <div class="ct-meta">
        <span class="ct-pill is-<?php echo $state; ?>"><?php echo Format::htmlchars($S ? $S->getLocalName() : ''); ?></span>
<?php if ($state == 'open') { ?>
        <span class="ct-hint"><?php echo $isAnswered
            ? __('Te respondimos. Si necesitas algo más, contéstanos abajo.')
            : __('Recibimos tu solicitud. Un agente la está revisando.'); ?></span>
<?php } ?>
    </div>
</header>

<?php if ($thisclient && $thisclient->isGuest() && $cfg->isClientRegistrationEnabled()) { ?>
<div class="ct-guest">
    <i class="icon-user"></i>
    <span><strong><?php echo __('¿Tienes más solicitudes?'); ?></strong>
    <?php echo sprintf(__('%sInicia sesión%s o %screa una cuenta%s para verlas todas en un solo lugar.'),
        '<a href="'.ROOT_PATH.'login.php?e='.urlencode($thisclient->getEmail()).'">', '</a>',
        '<a href="account.php?do=create">', '</a>'); ?></span>
</div>
<?php } ?>

<div class="ct-grid">
<aside class="ct-side">
    <div class="ct-card">
        <dl class="ct-dl">
            <div><dt><?php echo __('Número de seguimiento'); ?></dt><dd>#<?php echo $ticket->getNumber(); ?></dd></div>
            <div><dt><?php echo __('Área'); ?></dt><dd><?php echo Format::htmlchars($dept instanceof Dept ? $dept->getName() : ''); ?></dd></div>
            <div><dt><?php echo __('Creada'); ?></dt><dd><?php echo Format::datetime($ticket->getCreateDate()); ?></dd></div>
            <div><dt><?php echo __('Nombre'); ?></dt><dd><?php echo mb_convert_case(Format::htmlchars($ticket->getName()), MB_CASE_TITLE); ?></dd></div>
            <div><dt><?php echo __('Correo'); ?></dt><dd><?php echo Format::htmlchars($ticket->getEmail()); ?></dd></div>
<?php if ($phone = $ticket->getPhoneNumber()) { ?>
            <div><dt><?php echo __('Teléfono'); ?></dt><dd><?php echo $phone; ?></dd></div>
<?php } ?>
<?php
foreach (DynamicFormEntry::forTicket($ticket->getId()) as $form) {
    $answers = $form->getAnswers()->exclude(Q::any(array(
        'field__flags__hasbit' => DynamicFormField::FLAG_EXT_STORED,
        'field__name__in' => array('subject', 'priority', 'message'),
        Q::not(array('field__flags__hasbit' => DynamicFormField::FLAG_CLIENT_VIEW)),
    )));
    foreach ($answers as $a) {
        if (!($v = $a->display())) continue; ?>
            <div><dt><?php echo Format::htmlchars($a->getField()->get('label')); ?></dt><dd><?php echo $v; ?></dd></div>
<?php }
} ?>
        </dl>
    </div>
    <div class="ct-actions">
        <a href="tickets.php?a=print&id=<?php echo $ticket->getId(); ?>"><i class="icon-print"></i> <?php echo __('Imprimir'); ?></a>
<?php if ($canEdit) { ?>
        <a href="tickets.php?a=edit&id=<?php echo $ticket->getId(); ?>"><i class="icon-edit"></i> <?php echo __('Editar datos'); ?></a>
<?php } ?>
        <a href="tickets.php?id=<?php echo $ticket->getId(); ?>"><i class="icon-refresh"></i> <?php echo __('Actualizar'); ?></a>
    </div>
</aside>
<div class="ct-main">
  <?php
    $email = $thisclient->getUserName();
    $clientId = TicketUser::lookupByEmail($email)->getId();

    $ticket->getThread()->render(array('M', 'R', 'user_id' => $clientId), array(
                    'mode' => Thread::MODE_CLIENT,
                    'html-id' => 'ticketThread')
                );
if ($blockReply = $ticket->isChild() && $ticket->getMergeType() != 'visual')
    $warn = sprintf(__('This Ticket is Merged into another Ticket. Please go to the %s%d%s to reply.'),
        '<a href="tickets.php?id=', $ticket->getPid(), '" style="text-decoration:underline">Parent</a>');
  ?>

<div class="clear" style="padding-bottom:10px;"></div>
<?php if($errors['err']) { ?>
    <div id="msg_error"><?php echo $errors['err']; ?></div>
<?php }elseif($msg) { ?>
    <div id="msg_notice"><?php echo $msg; ?></div>
<?php }elseif($warn) { ?>
    <div id="msg_warning"><?php echo $warn; ?></div>
<?php }
if ((!$ticket->isClosed() || $ticket->isReopenable()) && !$blockReply) { ?>
<form id="reply" action="tickets.php?id=<?php echo $ticket->getId();
?>#reply" name="reply" method="post" enctype="multipart/form-data">
    <?php csrf_token(); ?>
    <h2><?php echo __('Responder');?></h2>
    <input type="hidden" name="id" value="<?php echo $ticket->getId(); ?>">
    <input type="hidden" name="a" value="reply">
    <div>
        <p><em><?php
         echo __('Cuéntanos todos los detalles que puedan ayudarnos.'); ?></em>
        <font class="error">*&nbsp;<?php echo $errors['message']; ?></font>
        </p>
        <textarea name="<?php echo $messageField->getFormName(); ?>" id="message" cols="50" rows="9" wrap="soft"
            class="<?php if ($cfg->isRichTextEnabled()) echo 'richtext';
                ?> draft" <?php
list($draft, $attrs) = Draft::getDraftAndDataAttrs('ticket.client', $ticket->getId(), $info['message']);
echo $attrs; ?>><?php echo $draft ?: $info['message'];
            ?></textarea>
    <?php
    if ($messageField->isAttachmentsEnabled()) {
        print $attachments->render(array('client'=>true));
    } ?>
    </div>
<?php
  if ($ticket->isClosed() && $ticket->isReopenable()) { ?>
    <div class="warning-banner">
        <?php echo __('Ticket will be reopened on message post'); ?>
    </div>
<?php } ?>
    <p class="ct-reply-actions">
        <button type="submit" class="ap-open-submit"><?php echo __('Enviar respuesta');?></button>
    </p>
</form>
<?php
} ?>
</div>
</div>
</div>
<script type="text/javascript">
<?php
// Hover support for all inline images
$urls = array();
foreach ($ticket->getThread()->getEntries() as $entry) {
    // Internal notes are not part of the client thread. Do not issue
    // download URLs for their inline attachments in the page script.
    if (!in_array($entry->getType(), array('M', 'R'))
            && $entry->getUserId() != $clientId)
        continue;
    foreach ($entry->attachments as $attachment) {
        if (!$attachment->inline)
            continue;
        $file = $attachment->getFile();
        $urls[strtolower($file->getKey())] = array(
            'download_url' => $file->getDownloadUrl(['id' => $attachment->getId()]),
            'filename' => $attachment->getFilename(),
        );
    }
} ?>
showImagesInline(<?php echo JsonDataEncoder::encode($urls); ?>);
</script>
