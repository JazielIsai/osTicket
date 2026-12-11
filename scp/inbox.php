<?php
/*********************************************************************
    inbox.php

    Three-pane ticket workspace: saved views, ticket list and a live
    preview of the selected ticket.

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.
**********************************************************************/
require('staff.inc.php');

$staffId = $thisstaff->getId();
$views = array(
    'mine' => array(
        'name' => __('Mis tickets'), 'hint' => __('Asignados a ti'),
        'icon' => 'icon-inbox',
        'filter' => array('status__state' => 'open', 'staff_id' => $staffId)),
    'open' => array(
        'name' => __('Abiertos'), 'hint' => __('Todos los tickets abiertos'),
        'icon' => 'icon-time',
        'filter' => array('status__state' => 'open')),
    'unanswered' => array(
        'name' => __('Esperando respuesta'), 'hint' => __('El cliente espera respuesta'),
        'icon' => 'icon-comments',
        'filter' => array('status__state' => 'open', 'isanswered' => 0)),
    'answered' => array(
        'name' => __('Respondidos'), 'hint' => __('Esperando al cliente'),
        'icon' => 'icon-ok-circle',
        'filter' => array('status__state' => 'open', 'isanswered' => 1)),
    'unassigned' => array(
        'name' => __('Sin asignar'), 'hint' => __('Nadie los ha tomado'),
        'icon' => 'icon-user',
        'filter' => array('status__state' => 'open', 'staff_id' => 0, 'team_id' => 0)),
    'overdue' => array(
        'name' => __('Vencidos'), 'hint' => __('Fuera del SLA'),
        'icon' => 'icon-warning-sign',
        'filter' => array('status__state' => 'open', 'isoverdue' => 1)),
    'closed' => array(
        'name' => __('Cerrados'), 'hint' => __('Resueltos y cerrados'),
        'icon' => 'icon-remove-circle',
        'filter' => array('status__state' => 'closed')),
);

$current = isset($_GET['view']) && is_string($_GET['view'])
        && isset($views[$_GET['view']]) ? $_GET['view'] : 'open';
$search = isset($_GET['q']) && is_string($_GET['q'])
    ? trim(mb_substr($_GET['q'], 0, 100)) : '';

$visibility = $thisstaff->getTicketsVisibility();
$base = function() use ($visibility) {
    return Ticket::objects()->filter($visibility);
};

foreach ($views as $key => &$v)
    $v['count'] = $base()->filter($v['filter'])->distinct('ticket_id')->count();
unset($v);

$tickets = $base()->filter($views[$current]['filter']);
if ($search !== '') {
    $tickets->filter(Q::any(array(
        'number__startswith' => $search,
        'cdata__subject__contains' => $search,
        'user__name__contains' => $search,
    )));
}
$tickets = $tickets->distinct('ticket_id')
    ->order_by('-lastupdate')
    ->limit(100)
    ->values('ticket_id', 'number', 'cdata__subject', 'user__name',
        'lastupdate', 'created', 'isoverdue', 'isanswered',
        'cdata__:priority__priority_color', 'cdata__:priority__priority_desc');

$nav->setTabActive('inbox');
$ost->addExtraHeader('<link rel="stylesheet" href="'.ROOT_PATH
    .'scp/css/inbox.css?v='.@filemtime(ROOT_DIR.'scp/css/inbox.css').'" media="all">');
require(STAFFINC_DIR.'header.inc.php');
?>
<div class="inbox" id="inbox">
  <aside class="inbox-views">
    <div class="inbox-pane-head">
      <h2><?php echo __('Vistas'); ?></h2>
      <p><?php echo __('Elige una vista para filtrar'); ?></p>
    </div>
    <ul>
    <?php foreach ($views as $key => $v) { ?>
      <li><a class="no-pjax <?php if ($key == $current) echo 'active'; ?>"
          href="inbox.php?view=<?php echo $key; ?>">
        <i class="<?php echo $v['icon']; ?>"></i>
        <span class="inbox-view-text">
          <strong><?php echo Format::htmlchars($v['name']); ?></strong>
          <small><?php echo Format::htmlchars($v['hint']); ?></small>
        </span>
        <span class="inbox-count"><?php echo (int) $v['count']; ?></span>
      </a></li>
    <?php } ?>
    </ul>
  </aside>

  <section class="inbox-list">
    <div class="inbox-pane-head">
      <h2><?php echo Format::htmlchars($views[$current]['name']); ?>
        <span>(<?php echo (int) $views[$current]['count']; ?>)</span></h2>
      <form method="get" action="inbox.php" class="inbox-search no-pjax">
        <input type="hidden" name="view" value="<?php echo $current; ?>">
        <i class="icon-search"></i>
        <input type="search" name="q" value="<?php echo Format::htmlchars($search); ?>"
          placeholder="<?php echo __('Buscar número, asunto o cliente'); ?>">
      </form>
    </div>
    <ul class="inbox-items">
    <?php
    $empty = true;
    foreach ($tickets as $T) {
        $empty = false;
        $color = $T['cdata__:priority__priority_color'];
        if (!preg_match('/^#[0-9a-fA-F]{3,6}$/', (string) $color))
            $color = '#c7c7cc';
        $when = $T['lastupdate'] ?: $T['created'];
    ?>
      <li><a href="tickets.php?id=<?php echo (int) $T['ticket_id']; ?>"
          data-id="<?php echo (int) $T['ticket_id']; ?>" class="no-pjax inbox-item">
        <div class="inbox-item-top">
          <strong><?php echo Format::htmlchars($T['user__name'] ?: '—'); ?></strong>
          <span class="inbox-num">#<?php echo Format::htmlchars($T['number']); ?></span>
        </div>
        <div class="inbox-subject"><?php
          echo Format::htmlchars(Format::truncate($T['cdata__subject'], 70)); ?></div>
        <div class="inbox-item-bottom">
          <span class="inbox-dot" style="background:<?php echo $color; ?>"
            title="<?php echo Format::htmlchars($T['cdata__:priority__priority_desc']); ?>"></span>
          <?php if ($T['isoverdue']) { ?><span class="inbox-tag danger"><?php echo __('Vencido'); ?></span><?php } ?>
          <?php if (!$T['isanswered']) { ?><span class="inbox-tag"><?php echo __('Sin respuesta'); ?></span><?php } ?>
          <time><?php echo Format::datetime($when); ?></time>
        </div>
      </a></li>
    <?php }
    if ($empty) { ?>
      <li class="inbox-empty"><?php echo __('No hay tickets en esta vista'); ?></li>
    <?php } ?>
    </ul>
  </section>

  <section class="inbox-detail">
    <button type="button" class="inbox-back" id="inbox-back"><i class="icon-chevron-left"></i> <?php echo __('Tickets'); ?></button>
    <div class="inbox-placeholder" id="inbox-placeholder">
      <i class="icon-envelope-alt"></i>
      <p><?php echo __('Selecciona un ticket para ver la conversación'); ?></p>
    </div>
    <iframe id="inbox-frame" title="<?php echo __('Ticket'); ?>" hidden></iframe>
  </section>
</div>
<script type="text/javascript">
(function() {
  var frame = document.getElementById('inbox-frame'),
      holder = document.getElementById('inbox-placeholder'),
      css = '#header,#nav,#sub_nav,#footer{display:none!important}'
        + 'body,#container{margin:0!important;max-width:none!important;width:auto!important;'
        + 'box-shadow:none!important;border-radius:0!important}'
        + '#content{padding:16px 20px!important}';

  function embed() {
    try {
      var doc = frame.contentDocument;
      if (!doc || doc.getElementById('inbox-embed-css')) return;
      var s = doc.createElement('style');
      s.id = 'inbox-embed-css';
      s.textContent = css;
      doc.head.appendChild(s);
    } catch (e) {}
  }
  frame.addEventListener('load', embed);

  function open(link) {
    var items = document.querySelectorAll('.inbox-item.active');
    for (var i = 0; i < items.length; i++) items[i].classList.remove('active');
    link.classList.add('active');
    holder.hidden = true;
    document.getElementById('inbox').classList.add('is-reading');
    frame.hidden = false;
    frame.src = link.getAttribute('href');
    if (history.replaceState) {
      var url = new URL(location.href);
      url.searchParams.set('ticket', link.dataset.id);
      history.replaceState(null, '', url);
    }
  }

  document.getElementById('inbox').addEventListener('click', function(e) {
    var link = e.target.closest('.inbox-item');
    if (!link || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    open(link);
  });

  document.getElementById('inbox-back').addEventListener('click', function() {
    document.getElementById('inbox').classList.remove('is-reading');
  });

  var wanted = new URLSearchParams(location.search).get('ticket'),
      first = wanted && document.querySelector('.inbox-item[data-id="'
        + parseInt(wanted, 10) + '"]');
  if (first) open(first);
})();
</script>
<?php
require(STAFFINC_DIR.'footer.inc.php');
