<?php
if (!defined('OSTCLIENTINC')) die('Access Denied');
require_once CLIENTINC_DIR . 'kb-helpers.inc.php';

$categories = Category::objects()
    ->filter(array('ispublic__in' => array(Category::VISIBILITY_PUBLIC, Category::VISIBILITY_FEATURED),
                   'category_pid__isnull' => true))
    ->order_by('-ispublic', 'name');
$colors = array('is-blue', 'is-green', 'is-orange', 'is-purple', 'is-pink', 'is-teal');

ap_kb_head(__('Guías y respuestas'),
    __('Respuestas rápidas a las preguntas más comunes. Busca o explora por tema.'));
?>
<div class="kb-page">
<?php
$shown = 0;
ob_start();
foreach ($categories as $i => $C) {
    $faqs = FAQ::allPublic()->filter(array('category_id' => $C->getId()))
        ->order_by('-ispublished', 'question');
    $total = $faqs->count();
    $subs = $C->getPublicSubCategories();
    if (!$total && !$subs) continue;
    $desc = trim(strip_tags($C->getLocalDescriptionWithImages()));
    $shown++; ?>
    <section class="kb-cat">
        <a class="kb-cat-head" href="faq.php?cid=<?php echo $C->getId(); ?>">
            <span class="as-tile-icon <?php echo $colors[$shown % count($colors)]; ?>"><i class="<?php echo ap_kb_icon($C->getLocalName()); ?>"></i></span>
            <span class="kb-cat-text">
                <strong><?php echo Format::htmlchars($C->getLocalName()); ?></strong>
<?php if ($desc) { ?>
                <small><?php echo Format::htmlchars($desc); ?></small>
<?php } ?>
            </span>
        </a>
        <ul class="kb-qlist">
<?php foreach ($faqs->limit(4) as $F) { ?>
            <li><a href="faq.php?id=<?php echo $F->getId(); ?>"><?php
                echo Format::htmlchars($F->getLocalQuestion() ?: $F->getQuestion()); ?></a></li>
<?php } ?>
<?php if ($subs) foreach ($subs as $c) { ?>
            <li class="is-sub"><a href="faq.php?cid=<?php echo $c->getId(); ?>"><i class="icon-folder-close-alt"></i> <?php
                echo Format::htmlchars($c->getLocalName()); ?></a></li>
<?php } ?>
        </ul>
        <a class="kb-cat-more" href="faq.php?cid=<?php echo $C->getId(); ?>"><?php
            echo sprintf(_N('Ver %d artículo', 'Ver los %d artículos', $total), $total); ?> <i class="icon-angle-right"></i></a>
    </section>
<?php }
$grid = ob_get_clean();
if ($shown) { ?>
    <div class="kb-cats"><?php echo $grid; ?></div>
<?php } else { ?>
    <p class="kb-empty"><?php echo __('Todavía no hay guías publicadas.'); ?></p>
<?php } ?>
    <?php ap_kb_contact(); ?>
</div>
