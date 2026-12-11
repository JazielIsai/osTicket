<?php
if (!defined('OSTCLIENTINC') || !$faq || !$faq->isPublished()) die('Access Denied');
require_once CLIENTINC_DIR . 'kb-helpers.inc.php';

$category = $faq->getCategory();
$crumbs = array();
if ($category->parent)
    $crumbs[$category->parent->getLocalName()] = 'faq.php?cid='.$category->parent->getId();
$crumbs[$category->getLocalName()] = 'faq.php?cid='.$category->getId();

$related = FAQ::allPublic()
    ->filter(array('category_id' => $category->getId()))
    ->exclude(array('faq_id' => $faq->getId()))
    ->order_by('-ispublished', 'question')
    ->limit(5);
?>
<header class="kb-head kb-head-article">
    <nav class="kb-crumbs" aria-label="<?php echo __('Ruta'); ?>">
        <a href="index.php"><?php echo __('Guías y respuestas'); ?></a>
<?php foreach ($crumbs as $label => $href) { ?>
        <i class="icon-angle-right" aria-hidden="true"></i>
        <a href="<?php echo $href; ?>"><?php echo Format::htmlchars($label); ?></a>
<?php } ?>
    </nav>
</header>
<div class="kb-page kb-two">
<article class="kb-article">
    <h1 class="kb-title"><?php echo Format::htmlchars($faq->getLocalQuestion()); ?></h1>
    <p class="kb-updated"><i class="icon-time"></i> <?php echo sprintf(__('Actualizado %s'),
        Format::relativeTime(Misc::db2gmtime($faq->getUpdateDate()))); ?></p>
    <div class="kb-answer thread-body">
        <?php echo $faq->getLocalAnswerWithImages(); ?>
    </div>
<?php if ($attachments = $faq->getLocalAttachments()->all()) { ?>
    <div class="kb-files">
        <h2><?php echo __('Archivos'); ?></h2>
<?php foreach ($attachments as $att) { ?>
        <a class="no-pjax" href="<?php echo $att->file->getDownloadUrl(['id' => $att->getId()]); ?>">
            <i class="icon-paper-clip"></i> <?php echo Format::htmlchars($att->getFilename()); ?></a>
<?php } ?>
    </div>
<?php } ?>
</article>
<aside class="kb-side">
<?php if (count($related)) { ?>
    <h2 class="kb-side-title"><?php echo sprintf(__('Más sobre %s'), Format::htmlchars($category->getLocalName())); ?></h2>
    <ul class="kb-side-list kb-related">
<?php foreach ($related as $R) { ?>
        <li><a href="faq.php?id=<?php echo $R->getId(); ?>"><span><?php
            echo Format::htmlchars($R->getLocalQuestion()); ?></span></a></li>
<?php } ?>
    </ul>
<?php } ?>
    <form method="get" action="faq.php" class="as-search kb-search kb-search-side" role="search">
        <input type="hidden" name="a" value="search"/>
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" name="q" aria-label="<?php echo __('Buscar en guías y respuestas'); ?>"
            placeholder="<?php echo __('Buscar otra pregunta'); ?>"/>
    </form>
</aside>
</div>
<?php ap_kb_contact(); ?>
