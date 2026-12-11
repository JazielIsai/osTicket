<?php
/*********************************************************************
    index.php

    Helpdesk landing page. Please customize it to fit your needs.

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2013 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
**********************************************************************/
require('client.inc.php');

require_once INCLUDE_DIR . 'class.page.php';

$section = 'home';
require(CLIENTINC_DIR.'header.inc.php');
?>
<section class="portal-hero">
    <h1 class="portal-hero-title"><?php echo __('¿Cómo podemos ayudarte?'); ?></h1>
    <p class="portal-hero-sub"><?php echo __('Busca una respuesta, abre una solicitud o revisa el estado de las que ya enviaste.'); ?></p>
<?php if ($cfg && $cfg->isKnowledgebaseEnabled()) { ?>
    <form method="get" action="kb/faq.php" class="portal-hero-search" role="search">
        <input type="hidden" name="a" value="search"/>
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" name="q" aria-label="<?php echo __('Search our knowledge base'); ?>"
            placeholder="<?php echo __('Search our knowledge base'); ?>"/>
        <button type="submit"><?php echo __('Search'); ?></button>
    </form>
<?php } ?>
    <div class="portal-actions">
<?php if ($cfg->getClientRegistrationMode() != 'disabled' || !$cfg->isClientLoginRequired()) { ?>
        <a class="portal-action" href="open.php">
            <span class="portal-action-icon is-blue"><i class="icon-plus"></i></span>
            <span class="portal-action-text"><strong><?php echo __('Open a New Ticket'); ?></strong>
            <small><?php echo __('Cuéntanos qué pasa y te respondemos por correo.'); ?></small></span>
        </a>
<?php } ?>
        <a class="portal-action" href="<?php echo $thisclient ? 'tickets.php' : 'view.php'; ?>">
            <span class="portal-action-icon is-green"><i class="icon-ticket"></i></span>
            <span class="portal-action-text"><strong><?php echo $thisclient ? __('Mis solicitudes') : __('Check Ticket Status'); ?></strong>
            <small><?php echo __('Consulta avances y respuestas en línea.'); ?></small></span>
        </a>
<?php if ($cfg && $cfg->isKnowledgebaseEnabled()) { ?>
        <a class="portal-action" href="kb/index.php">
            <span class="portal-action-icon is-orange"><i class="icon-book"></i></span>
            <span class="portal-action-text"><strong><?php echo __('Knowledgebase'); ?></strong>
            <small><?php echo __('Guías y respuestas a preguntas frecuentes.'); ?></small></span>
        </a>
<?php } ?>
    </div>
</section>
<div id="landing_page">
<?php $BUTTONS = false; include CLIENTINC_DIR.'templates/sidebar.tmpl.php'; ?>
<div class="main-content">
<div class="thread-body">
<?php
    if($cfg && ($page = $cfg->getLandingPage()))
        echo $page->getBodyWithImages();
    else
        echo  '<h1>'.__('Welcome to the Support Center').'</h1>';
    ?>
    </div>
</div>
<div class="clear"></div>

<div>
<?php
if($cfg && $cfg->isKnowledgebaseEnabled()){
    //FIXME: provide ability to feature or select random FAQs ??
?>
<br/><br/>
<?php
$cats = Category::getFeatured();
if ($cats->all()) { ?>
<h1><?php echo __('Featured Knowledge Base Articles'); ?></h1>
<?php
}

    foreach ($cats as $C) { ?>
    <div class="featured-category front-page">
        <i class="icon-folder-open icon-2x"></i>
        <div class="category-name">
            <?php echo $C->getName(); ?>
        </div>
<?php foreach ($C->getTopArticles() as $F) { ?>
        <div class="article-headline">
            <div class="article-title"><a href="<?php echo ROOT_PATH;
                ?>kb/faq.php?id=<?php echo $F->getId(); ?>"><?php
                echo $F->getQuestion(); ?></a></div>
            <div class="article-teaser"><?php echo $F->getTeaser(); ?></div>
        </div>
<?php } ?>
    </div>
<?php
    }
}
?>
</div>
</div>

<?php require(CLIENTINC_DIR.'footer.inc.php'); ?>
