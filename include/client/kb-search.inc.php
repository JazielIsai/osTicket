<?php
if (!defined('OSTCLIENTINC')) die('Access Denied');
require_once CLIENTINC_DIR . 'kb-helpers.inc.php';

$q = trim((string) $_REQUEST['q']);
$count = $faqs->count();
if ($q !== '')
    $title = sprintf(__('Resultados para “%s”'), $q);
elseif ($_REQUEST['topicId'] && ($T = Topic::lookup((int) $_REQUEST['topicId'])))
    $title = $T->getFullName();
else
    $title = __('Resultados');

ap_kb_head($title,
    $count ? sprintf(_N('Encontramos %d artículo.', 'Encontramos %d artículos.', $count), $count) : '',
    array(__('Búsqueda') => ''), $q);
?>
<div class="kb-page">
<?php if ($count) { ?>
    <ul class="kb-rows kb-results">
<?php foreach ($faqs as $F) {
        $cat = $F->getCategory(); ?>
        <li><a href="faq.php?id=<?php echo $F->getId(); ?>">
            <span>
                <small><?php echo Format::htmlchars($cat ? $cat->getLocalName() : ''); ?></small>
                <?php echo Format::htmlchars($F->getLocalQuestion() ?: $F->getQuestion()); ?>
<?php if ($t = trim(strip_tags($F->getTeaser()))) { ?>
                <em><?php echo Format::htmlchars($t); ?></em>
<?php } ?>
            </span>
            <i class="icon-angle-right" aria-hidden="true"></i>
        </a></li>
<?php } ?>
    </ul>
<?php } else { ?>
    <div class="kb-noresults">
        <span class="as-tile-icon is-orange"><i class="icon-search"></i></span>
        <strong><?php echo __('No encontramos artículos con esa búsqueda.'); ?></strong>
        <small><?php echo __('Prueba con otras palabras o con algo más corto, por ejemplo “contraseña” o “factura”.'); ?></small>
        <a href="index.php"><?php echo __('Ver todos los temas'); ?></a>
    </div>
<?php } ?>
    <?php ap_kb_contact(); ?>
</div>
