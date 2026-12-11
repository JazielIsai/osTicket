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
/*
 * Service expectations shown on the home page. Edit to match your team.
 */
$supportHours = __('Lunes a viernes, 9:00 a 18:00');
$responseTime = __('Respondemos en menos de 24 horas hábiles');

$kbOn = $cfg && $cfg->isKnowledgebaseEnabled();
$canOpen = $cfg->getClientRegistrationMode() != 'disabled' || !$cfg->isClientLoginRequired();
$isMember = $thisclient && $thisclient->isValid() && !$thisclient->isGuest();
$statusUrl = $isMember ? 'tickets.php' : 'view.php';

// Topics: top-level public KB categories, with a short description.
$topics = array();
if ($kbOn) {
    $cats = Category::objects()
        ->filter(array('ispublic__in' => array(Category::VISIBILITY_PUBLIC, Category::VISIBILITY_FEATURED),
                       'category_pid__isnull' => true))
        ->order_by('-ispublic', 'name')
        ->limit(8);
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
        $desc = trim(preg_replace('/\s+/u', ' ', strip_tags($C->getLocalDescriptionWithImages())));
        if (!$desc) {
            $qs = array();
            foreach (FAQ::allPublic()->filter(array('category_id' => $C->getId()))->limit(3) as $F)
                $qs[] = rtrim($F->getLocalQuestion(), '?¿ ');
            $desc = implode(', ', array_map(function ($q) { return ltrim($q, '¿'); }, $qs));
        }
        if (mb_strlen($desc) > 70) $desc = rtrim(mb_substr($desc, 0, 68)).'…';
        $topics[] = array('href' => 'kb/faq.php?cid='.$C->getId(),
                          'name' => $C->getLocalName(), 'icon' => $icon, 'desc' => $desc);
    }
}

// All public questions: feed the live search and the popular list.
$faqIndex = array();
$popular = array();
if ($kbOn) {
    foreach (FAQ::allPublic()->order_by('-ispublished', '-updated')->limit(300) as $F) {
        $item = array('q' => $F->getLocalQuestion(), 'c' => $F->getCategory()->getLocalName(),
                      'u' => 'kb/faq.php?id='.$F->getId());
        $faqIndex[] = $item;
        if (count($popular) < 6) $popular[] = $item;
    }
}

// Signed-in users see their open requests first.
$myOpen = array();
if ($isMember) {
    $myOpen = Ticket::objects()
        ->filter(array('user_id' => $thisclient->getId(), 'status__state' => 'open'))
        ->order_by('-lastupdate')
        ->limit(5)
        ->values('ticket_id', 'number', 'cdata__subject', 'status__name', 'isanswered', 'lastupdate');
    $myOpen = iterator_to_array($myOpen);
}

$colors = array('is-blue', 'is-green', 'is-orange', 'is-purple', 'is-pink', 'is-teal');
?>
<div class="as-home">
<section class="as-hero">
<?php if ($isMember) { ?>
    <p class="as-hello"><?php echo sprintf(__('Hola, %s'), Format::htmlchars($thisclient->getName()->getFirst() ?: $thisclient->getName())); ?></p>
<?php } ?>
    <h1 class="as-title"><?php echo __('¿Cómo podemos ayudarte?'); ?></h1>
    <p class="as-sub"><?php echo __('Busca una respuesta o elige un tema. Si no encuentras lo que necesitas, escríbenos.'); ?></p>

<?php if ($kbOn) { ?>
    <form method="get" action="kb/faq.php" class="as-search" role="search" autocomplete="off">
        <input type="hidden" name="a" value="search"/>
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" name="q" id="as-q" aria-label="<?php echo __('Buscar en guías y respuestas'); ?>"
            aria-controls="as-suggest" aria-expanded="false" aria-autocomplete="list"
            placeholder="<?php echo __('Describe tu problema, por ejemplo: olvidé mi contraseña'); ?>"/>
        <ul class="as-suggest" id="as-suggest" role="listbox" hidden></ul>
    </form>
<?php } ?>
</section>

<?php if ($isMember) { ?>
<section class="as-section as-mine">
    <div class="as-mine-head">
        <h2 class="as-h2"><?php echo __('Tus solicitudes abiertas'); ?></h2>
        <a href="tickets.php"><?php echo __('Ver todas'); ?> <i class="icon-angle-right"></i></a>
    </div>
<?php if ($myOpen) { ?>
    <ul class="as-mine-list">
<?php foreach ($myOpen as $T) { ?>
        <li><a href="tickets.php?id=<?php echo (int) $T['ticket_id']; ?>">
            <span class="as-mine-num">#<?php echo Format::htmlchars($T['number']); ?></span>
            <span class="as-mine-subj"><?php echo Format::htmlchars($T['cdata__subject'] ?: __('(sin asunto)')); ?></span>
            <span class="as-mine-state <?php echo $T['isanswered'] ? 'is-answered' : 'is-waiting'; ?>"><?php
                echo $T['isanswered'] ? __('Te respondimos') : __('En revisión'); ?></span>
            <span class="as-mine-date"><?php echo Format::relativeTime(Misc::db2gmtime($T['lastupdate'])); ?></span>
        </a></li>
<?php } ?>
    </ul>
<?php } else { ?>
    <p class="as-empty"><?php echo __('No tienes solicitudes abiertas. ¡Todo en orden!'); ?></p>
<?php } ?>
</section>
<?php } ?>

<?php if ($topics) { ?>
<section class="as-section">
    <h2 class="as-h2"><?php echo __('Explora por tema'); ?></h2>
    <nav class="as-topics" aria-label="<?php echo __('Temas de ayuda'); ?>">
<?php foreach ($topics as $i => $t) { ?>
        <a class="as-topic" href="<?php echo $t['href']; ?>">
            <span class="as-tile-icon <?php echo $colors[$i % count($colors)]; ?>"><i class="<?php echo $t['icon']; ?>"></i></span>
            <span class="as-topic-text">
                <strong><?php echo Format::htmlchars($t['name']); ?></strong>
<?php if ($t['desc']) { ?>
                <small><?php echo Format::htmlchars($t['desc']); ?></small>
<?php } ?>
            </span>
            <i class="icon-angle-right as-topic-go" aria-hidden="true"></i>
        </a>
<?php } ?>
    </nav>
</section>
<?php } ?>

<?php if (count($popular) >= 3) { ?>
<section class="as-section">
    <h2 class="as-h2"><?php echo __('Preguntas frecuentes'); ?></h2>
    <div class="as-popular">
<?php foreach ($popular as $P) { ?>
        <a class="as-card" href="<?php echo $P['u']; ?>">
            <span class="as-card-kicker"><?php echo Format::htmlchars($P['c']); ?></span>
            <span class="as-card-title"><?php echo Format::htmlchars($P['q']); ?></span>
            <span class="as-card-more"><?php echo __('Leer respuesta'); ?> <i class="icon-angle-right"></i></span>
        </a>
<?php } ?>
    </div>
</section>
<?php } ?>

<section class="as-section as-how">
    <h2 class="as-h2"><?php echo __('¿Cómo funciona?'); ?></h2>
    <ol class="as-steps">
        <li><span class="as-step-n">1</span><strong><?php echo __('Cuéntanos qué pasa'); ?></strong>
            <small><?php echo __('Llena un formulario corto con tu correo y una descripción del problema.'); ?></small></li>
        <li><span class="as-step-n">2</span><strong><?php echo __('Recibes un número de seguimiento'); ?></strong>
            <small><?php echo __('Te lo enviamos por correo para que puedas consultar el avance cuando quieras.'); ?></small></li>
        <li><span class="as-step-n">3</span><strong><?php echo __('Te respondemos'); ?></strong>
            <small><?php echo __('Nuestro equipo te contesta por correo y aquí mismo, en tu solicitud.'); ?></small></li>
    </ol>
</section>

<section class="as-section as-contact">
    <h2 class="as-h2"><?php echo __('¿Aún necesitas ayuda?'); ?></h2>
    <p class="as-lead"><?php echo __('Escríbenos y una persona de nuestro equipo revisará tu caso.'); ?></p>
    <div class="as-contact-grid">
<?php if ($canOpen) { ?>
        <a class="as-contact-card is-primary" href="open.php">
            <span class="as-tile-icon is-blue"><i class="icon-edit"></i></span>
            <strong><?php echo __('Contactar a soporte'); ?></strong>
            <small><?php echo __('Reporta un problema o haz una pregunta.'); ?></small>
        </a>
<?php } ?>
        <a class="as-contact-card" href="<?php echo $statusUrl; ?>">
            <span class="as-tile-icon is-green"><i class="icon-ticket"></i></span>
            <strong><?php echo $isMember ? __('Mis solicitudes') : __('Seguir mi solicitud'); ?></strong>
            <small><?php echo $isMember ? __('Revisa el avance y las respuestas de tus casos.')
                : __('Usa tu correo y tu número de seguimiento.'); ?></small>
        </a>
    </div>
    <ul class="as-expect">
        <li><i class="icon-time"></i> <?php echo Format::htmlchars($supportHours); ?></li>
        <li><i class="icon-envelope-alt"></i> <?php echo Format::htmlchars($responseTime); ?></li>
    </ul>
</section>

<?php if ($cfg && ($page = $cfg->getLandingPage())) { ?>
<section class="as-section as-about thread-body">
    <?php echo $page->getBodyWithImages(); ?>
</section>
<?php } ?>
</div>
<?php if ($faqIndex) { ?>
<script>
(function () {
    var data = <?php echo json_encode($faqIndex, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_UNESCAPED_UNICODE); ?>;
    var input = document.getElementById('as-q'), list = document.getElementById('as-suggest');
    if (!input || !list) return;
    var active = -1, shown = [];
    function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ¿?¡!]/g, ''); }
    var idx = data.map(function (d) { return norm(d.q + ' ' + d.c); });
    function esc(s) { var e = document.createElement('span'); e.textContent = s; return e.innerHTML; }
    function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; }
    function render() {
        var words = norm(input.value).split(/\s+/).filter(function (w) { return w.length > 1; });
        if (!words.length) { close(); return; }
        shown = [];
        idx.forEach(function (t, i) {
            var hits = words.filter(function (w) { return t.indexOf(w) !== -1; }).length;
            if (hits) shown.push({ d: data[i], s: hits });
        });
        shown.sort(function (a, b) { return b.s - a.s; });
        shown = shown.slice(0, 6);
        var html = shown.map(function (r, i) {
            return '<li role="option" id="as-opt-' + i + '"><a href="' + r.d.u + '"><span>' + esc(r.d.q) +
                '</span><small>' + esc(r.d.c) + '</small></a></li>';
        }).join('');
        html += '<li class="as-suggest-all"><a href="#" data-all="1"><i class="icon-search"></i> ' +
            esc(<?php echo json_encode(__('Buscar'), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_UNESCAPED_UNICODE); ?>) + ' “' + esc(input.value.trim()) + '”</a></li>';
        list.innerHTML = html;
        list.hidden = false; input.setAttribute('aria-expanded', 'true'); active = -1;
    }
    function move(d) {
        var items = list.querySelectorAll('li');
        if (!items.length) return;
        if (active >= 0) items[active].classList.remove('is-active');
        active = (active + d + items.length) % items.length;
        items[active].classList.add('is-active');
        items[active].scrollIntoView({ block: 'nearest' });
    }
    input.addEventListener('input', render);
    input.addEventListener('focus', render);
    input.addEventListener('keydown', function (e) {
        if (list.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
        else if (e.key === 'Escape') { close(); }
        else if (e.key === 'Enter' && active >= 0) {
            var a = list.querySelectorAll('li')[active].querySelector('a');
            if (!a.dataset.all) { e.preventDefault(); location.href = a.href; }
        }
    });
    list.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-all]');
        if (a) { e.preventDefault(); input.form.submit(); }
    });
    document.addEventListener('click', function (e) { if (!input.form.contains(e.target)) close(); });
})();
</script>
<?php } ?>

<?php require(CLIENTINC_DIR.'footer.inc.php'); ?>
