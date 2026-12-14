<?php

if(!defined('OSTCLIENTINC') || !$thisclient || !$ticket || !$ticket->checkUserAccess($thisclient)) die('Access Denied!');

?>
<div class="ct-formpage">
<header class="ct-formhead">
    <nav class="kb-crumbs" aria-label="<?php echo __('Ruta'); ?>">
        <a href="tickets.php"><?php echo __('Mis solicitudes'); ?></a>
        <i class="icon-angle-right" aria-hidden="true"></i>
        <a href="tickets.php?id=<?php echo $ticket->getId(); ?>">#<?php echo $ticket->getNumber(); ?></a>
        <i class="icon-angle-right" aria-hidden="true"></i>
        <span aria-current="page"><?php echo __('Editar'); ?></span>
    </nav>
    <h1 class="ct-title"><?php echo __('Editar datos de la solicitud'); ?></h1>
    <p class="kb-lead"><?php echo __('Corrige o completa la información. Para contarnos algo nuevo, mejor respóndenos en la solicitud.'); ?></p>
</header>

<form action="tickets.php" method="post" class="ct-form">
    <?php echo csrf_token(); ?>
    <input type="hidden" name="a" value="edit"/>
    <input type="hidden" name="id" value="<?php echo Format::htmlchars($_REQUEST['id']); ?>"/>
<table>
    <tbody id="dynamic-form">
    <?php if ($forms)
        foreach ($forms as $form) {
            $form->render(['staff' => false]);
    } ?>
    </tbody>
</table>
<div class="ct-form-actions">
    <a class="ap-open-cancel" href="tickets.php?id=<?php echo $ticket->getId(); ?>"><?php echo __('Cancelar'); ?></a>
    <button type="submit" class="ap-open-submit"><?php echo __('Guardar cambios'); ?></button>
</div>
</form>
</div>
