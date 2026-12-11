<?php
if (!defined('OSTCLIENTINC') || !$category || !$category->isPublic()) die('Access Denied');
require_once CLIENTINC_DIR . 'kb-helpers.inc.php';

$crumbs = array();
if ($category->parent)
    $crumbs[$category->parent->getLocalName()] = 'faq.php?cid='.$category->parent->getId();
$crumbs[$category->getLocalName()] = '';

$desc = Format::safe_html($category->getLocalDescriptionWithImages());
ap_kb_head($category->getLocalName(), $desc, $crumbs);

$faqs = FAQ::objects()
    ->filter(array('category' => $category))
    ->exclude(array('ispublished' => FAQ::VISIBILITY_PRIVATE))
    ->order_by('-ispublished', 'question');
$subs = array();
foreach ($category->getSubCategories(array('public' => true)) as $c)
    $subs[] = $c;
?>
<div class="kb-page kb-two">
<div class="kb-main">
<?php if ($subs) { ?>
    <div class="kb-chips">
<?php foreach ($subs as $c) { ?>
        <a href="faq.php?cid=<?php echo $c->getId(); ?>"><i class="icon-folder-close-alt"></i> <?php
            echo Format::htmlchars($c->getLocalName()); ?></a>
<?php } ?>
    </div>
<?php } ?>
<?php if ($faqs->exists(true)) { ?>
    <ul class="kb-rows">
<?php foreach ($faqs as $F) { ?>
        <li><a href="faq.php?id=<?php echo $F->getId(); ?>">
            <span><?php echo Format::htmlchars($F->getLocalQuestion() ?: $F->question); ?></span>
            <i class="icon-angle-right" aria-hidden="true"></i>
        </a></li>
<?php } ?>
    </ul>
<?php } elseif (!$subs) { ?>
    <p class="kb-empty"><?php echo __('Este tema todavía no tiene artículos.'); ?>
        <a href="index.php"><?php echo __('Ver todos los temas'); ?></a></p>
<?php } ?>
</div>
<aside class="kb-side">
    <h2 class="kb-side-title"><?php echo __('Otros temas'); ?></h2>
    <ul class="kb-side-list">
<?php foreach (Category::objects()
        ->filter(array('ispublic__in' => array(Category::VISIBILITY_PUBLIC, Category::VISIBILITY_FEATURED),
                       'category_pid__isnull' => true))
        ->order_by('name') as $C) {
        $n = ap_kb_count($C->getId());
        if (!$n) continue; ?>
        <li><a href="faq.php?cid=<?php echo $C->getId(); ?>"<?php if ($C->getId() == $category->getId()) echo ' aria-current="page"'; ?>>
            <i class="<?php echo ap_kb_icon($C->getLocalName()); ?>"></i>
            <span><?php echo Format::htmlchars($C->getLocalName()); ?></span><em><?php echo $n; ?></em></a></li>
<?php } ?>
    </ul>
</aside>
</div>
<?php ap_kb_contact(); ?>
