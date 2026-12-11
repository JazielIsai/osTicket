<?php
/*
 * Shared pieces for the "Guías y respuestas" (knowledge base) pages.
 */
if (!defined('OSTCLIENTINC')) die('Access Denied');

if (!function_exists('ap_kb_icon')) {
    // Icon for a category, picked from its name.
    function ap_kb_icon($name) {
        $n = mb_strtolower($name);
        foreach (array('cuenta|acceso|usuario|contrase|login|account|password' => 'icon-user',
                       'factur|pago|cobro|billing|invoice|payment' => 'icon-credit-card',
                       'env[ií]o|pedido|orden|shipping|order' => 'icon-truck',
                       'seguridad|security|privacidad' => 'icon-lock',
                       'red|internet|conexi|network|wifi' => 'icon-signal',
                       'correo|email|mail' => 'icon-envelope',
                       'software|app|instala|descarga' => 'icon-download-alt',
                       'hardware|equipo|dispositivo|device' => 'icon-laptop') as $re => $ic)
            if (preg_match('/'.$re.'/u', $n)) return $ic;
        return 'icon-book';
    }

    // Header with breadcrumbs, title, optional lead and the search box.
    function ap_kb_head($title, $lead = '', $crumbs = array(), $q = '') { ?>
<header class="kb-head">
<?php if ($crumbs) { ?>
    <nav class="kb-crumbs" aria-label="<?php echo __('Ruta'); ?>">
        <a href="index.php"><?php echo __('Guías y respuestas'); ?></a>
<?php foreach ($crumbs as $label => $href) { ?>
        <i class="icon-angle-right" aria-hidden="true"></i>
        <?php if ($href) { ?><a href="<?php echo $href; ?>"><?php echo Format::htmlchars($label); ?></a><?php }
              else { ?><span aria-current="page"><?php echo Format::htmlchars($label); ?></span><?php } ?>
<?php } ?>
    </nav>
<?php } ?>
    <h1 class="kb-title"><?php echo Format::htmlchars($title); ?></h1>
<?php if ($lead) { ?>
    <p class="kb-lead"><?php echo $lead; ?></p>
<?php } ?>
    <form method="get" action="faq.php" class="as-search kb-search" role="search">
        <input type="hidden" name="a" value="search"/>
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?php echo Format::htmlchars($q); ?>"
            aria-label="<?php echo __('Buscar en guías y respuestas'); ?>"
            placeholder="<?php echo __('Busca una pregunta, por ejemplo: factura'); ?>"/>
    </form>
</header>
<?php }

    // "Still need help?" box shown at the end of every page.
    function ap_kb_contact() {
        global $cfg; ?>
<aside class="kb-contact">
    <span class="as-tile-icon is-blue"><i class="icon-comments"></i></span>
    <div>
        <strong><?php echo __('¿No encontraste lo que buscabas?'); ?></strong>
        <small><?php echo __('Escríbenos y una persona de nuestro equipo te ayudará.'); ?></small>
    </div>
<?php if ($cfg->getClientRegistrationMode() != 'disabled' || !$cfg->isClientLoginRequired()) { ?>
    <a class="kb-contact-btn" href="../open.php"><?php echo __('Contactar a soporte'); ?></a>
<?php } ?>
</aside>
<?php }

    // Public FAQ count for a category.
    function ap_kb_count($cid) {
        return FAQ::allPublic()->filter(array('category_id' => $cid))->count();
    }
}
