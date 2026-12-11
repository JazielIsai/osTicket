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
<?php
$kbOn = $cfg && $cfg->isKnowledgebaseEnabled();
$canOpen = $cfg->getClientRegistrationMode() != 'disabled' || !$cfg->isClientLoginRequired();
$statusUrl = $thisclient ? 'tickets.php' : 'view.php';

// Top-level public KB categories become the icon row.
$topics = array();
if ($kbOn) {
    $cats = Category::objects()
        ->filter(array('ispublic__in' => array(Category::VISIBILITY_PUBLIC, Category::VISIBILITY_FEATURED),
                       'category_pid__isnull' => true))
        ->order_by('-ispublic', 'name')
        ->limit(6);
    foreach ($cats as $C) {
        $n = mb_strtolower($C->getLocalName());
        $icon = 'icon-book';
        foreach (array('cuenta|acceso|usuario|contrase|login|account|password' => 'icon-user',
                       'factur|pago|cobro|billing|invoice|payment' => 'icon-credit-card',
                       'env[ií]o|pedido|orden|shipping|order' => 'icon-truck',
                       'seguridad|security|privacidad' => 'icon-lock',
                       'red|internet|conexi|network|wifi' => 'icon-signal',
                       'correo|email|mail' => 'icon-envelope',
                       'software|app|instala|descarga' => 'icon-download-alt',
                       'hardware|equipo|dispositivo|device' => 'icon-laptop') as $re => $ic) {
            if (preg_match('/'.$re.'/u', $n)) { $icon = $ic; break; }
        }
        $topics[] = array('href' => 'kb/faq.php?cid='.$C->getId(),
                          'name' => $C->getLocalName(), 'icon' => $icon);
    }
}

// Popular topics: featured articles first, then other published ones.
$popular = $kbOn ? FAQ::allPublic()->order_by('-ispublished', '-updated')->limit(6) : array();
$colors = array('is-blue', 'is-green', 'is-orange', 'is-purple', 'is-pink', 'is-teal');
?>
<div class="as-home">
<section class="as-hero">
    <h1 class="as-title"><?php echo Format::htmlchars($cfg->getTitle()); ?></h1>
    <p class="as-sub"><?php echo __('¿Con qué necesitas ayuda? Elige un tema o busca una respuesta.'); ?></p>

    <nav class="as-tiles" aria-label="<?php echo __('Temas de ayuda'); ?>">
<?php foreach ($topics as $i => $t) { ?>
        <a class="as-tile" href="<?php echo $t['href']; ?>">
            <span class="as-tile-icon <?php echo $colors[$i % count($colors)]; ?>"><i class="<?php echo $t['icon']; ?>"></i></span>
            <span class="as-tile-label"><?php echo Format::htmlchars($t['name']); ?></span>
        </a>
<?php } ?>
<?php if ($canOpen) { ?>
        <a class="as-tile" href="open.php">
            <span class="as-tile-icon is-blue"><i class="icon-plus"></i></span>
            <span class="as-tile-label"><?php echo __('Open a New Ticket'); ?></span>
        </a>
<?php } ?>
        <a class="as-tile" href="<?php echo $statusUrl; ?>">
            <span class="as-tile-icon is-green"><i class="icon-ticket"></i></span>
            <span class="as-tile-label"><?php echo $thisclient ? __('Mis solicitudes') : __('Check Ticket Status'); ?></span>
        </a>
<?php if ($kbOn) { ?>
        <a class="as-tile" href="kb/index.php">
            <span class="as-tile-icon is-orange"><i class="icon-book"></i></span>
            <span class="as-tile-label"><?php echo __('Knowledgebase'); ?></span>
        </a>
<?php } ?>
    </nav>

<?php if ($kbOn) { ?>
    <form method="get" action="kb/faq.php" class="as-search" role="search">
        <input type="hidden" name="a" value="search"/>
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" name="q" aria-label="<?php echo __('Search our knowledge base'); ?>"
            placeholder="<?php echo __('Buscar en el Centro de soporte'); ?>"/>
    </form>
<?php } ?>
</section>

<?php if ($popular && count($popular)) { ?>
<section class="as-section">
    <h2 class="as-h2"><?php echo __('Temas populares'); ?></h2>
    <div class="as-popular">
<?php foreach ($popular as $F) { ?>
        <a class="as-card" href="kb/faq.php?id=<?php echo $F->getId(); ?>">
            <span class="as-card-kicker"><?php echo Format::htmlchars($F->getCategory()->getLocalName()); ?></span>
            <span class="as-card-title"><?php echo Format::htmlchars($F->getLocalQuestion()); ?></span>
            <span class="as-card-more"><?php echo __('Leer más'); ?> <i class="icon-angle-right"></i></span>
        </a>
<?php } ?>
    </div>
</section>
<?php } ?>

<section class="as-section as-contact">
    <h2 class="as-h2"><?php echo __('¿Aún necesitas ayuda?'); ?></h2>
    <p class="as-lead"><?php echo __('Nuestro equipo está listo para atenderte. Cada solicitud recibe un número para que sigas su avance.'); ?></p>
    <div class="as-contact-grid">
<?php if ($canOpen) { ?>
        <a class="as-contact-card" href="open.php">
            <span class="as-tile-icon is-blue"><i class="icon-edit"></i></span>
            <strong><?php echo __('Open a New Ticket'); ?></strong>
            <small><?php echo __('Cuéntanos qué pasa y te respondemos por correo.'); ?></small>
        </a>
<?php } ?>
        <a class="as-contact-card" href="<?php echo $statusUrl; ?>">
            <span class="as-tile-icon is-green"><i class="icon-ticket"></i></span>
            <strong><?php echo $thisclient ? __('Mis solicitudes') : __('Check Ticket Status'); ?></strong>
            <small><?php echo __('Consulta avances y respuestas en línea.'); ?></small>
        </a>
<?php if ($kbOn) { ?>
        <a class="as-contact-card" href="kb/index.php">
            <span class="as-tile-icon is-orange"><i class="icon-book"></i></span>
            <strong><?php echo __('Knowledgebase'); ?></strong>
            <small><?php echo __('Guías y respuestas a preguntas frecuentes.'); ?></small>
        </a>
<?php } ?>
    </div>
</section>

<?php if ($cfg && ($page = $cfg->getLandingPage())) { ?>
<section class="as-section as-about thread-body">
    <?php echo $page->getBodyWithImages(); ?>
</section>
<?php } ?>
</div>

<?php require(CLIENTINC_DIR.'footer.inc.php'); ?>
