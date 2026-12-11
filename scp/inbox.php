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

// ---- Advanced filters (GET, so a filtered list can be bookmarked) ----
$agents = Staff::getStaffMembers(array('staff' => $thisstaff));
$depts = array();
foreach (Dept::getDepartments() as $id => $name)
    if (in_array($id, $thisstaff->getDepts()) || $thisstaff->isAdmin())
        $depts[$id] = $name;
$priorities = Priority::getPriorities();
$statuses = array();
foreach (TicketStatus::objects()->filter(array('state__in' => array('open', 'closed')))
        ->order_by('sort') as $S)
    $statuses[$S->getId()] = $S->getName();
$ranges = array('' => __('Cualquier fecha'), '1' => __('Hoy'), '7' => __('Últimos 7 días'),
    '30' => __('Últimos 30 días'), '90' => __('Últimos 90 días'), '365' => __('Último año'));

function inbox_param($key, $allowed) {
    $v = isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : '';
    return ($v !== '' && array_key_exists($v, $allowed)) ? $v : '';
}
$filters = array(
    'agent' => inbox_param('agent', array('none' => 1) + $agents),
    'dept' => inbox_param('dept', $depts),
    'priority' => inbox_param('priority', $priorities),
    'status' => inbox_param('status', $statuses),
    'range' => inbox_param('range', $ranges),
);
$activeFilters = count(array_filter($filters, 'strlen')) + ($search !== '' ? 1 : 0);

function inbox_query_string($view, $search, $filters, $extra=array()) {
    return http_build_query(array_filter(array('view' => $view, 'q' => $search)
        + $filters + $extra, 'strlen'));
}

// ---- Saved views, stored per agent ----
$configObj = $thisstaff->getConfigObj();
$saved = json_decode((string) $configObj->get('inbox_saved_views'), true) ?: array();
if ($_POST && isset($_POST['inbox_action'])) {
    if ($_POST['inbox_action'] === 'save' && ($name = trim(mb_substr((string) $_POST['name'], 0, 40)))) {
        parse_str((string) $_POST['query'], $q);
        $saved = array_values(array_filter($saved, function($v) use ($name) { return $v['name'] !== $name; }));
        array_unshift($saved, array('name' => $name, 'query' => http_build_query(array_intersect_key($q,
            array_flip(array('view', 'q', 'agent', 'dept', 'priority', 'status', 'range'))))));
        $saved = array_slice($saved, 0, 12);
        $configObj->set('inbox_saved_views', json_encode($saved));
        Http::redirect('inbox.php?'.$saved[0]['query']);
    } elseif ($_POST['inbox_action'] === 'delete') {
        $i = (int) $_POST['index'];
        array_splice($saved, $i, 1);
        $configObj->set('inbox_saved_views', json_encode($saved));
        Http::redirect('inbox.php');
    }
}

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
        'user__emails__address__contains' => $search,
    )));
}
if ($filters['agent'] === 'none')
    $tickets->filter(array('staff_id' => 0));
elseif ($filters['agent'] !== '')
    $tickets->filter(array('staff_id' => (int) $filters['agent']));
if ($filters['dept'] !== '')
    $tickets->filter(array('dept_id' => (int) $filters['dept']));
if ($filters['priority'] !== '')
    $tickets->filter(array('cdata__priority' => (int) $filters['priority']));
if ($filters['status'] !== '')
    $tickets->filter(array('status_id' => (int) $filters['status']));
if ($filters['range'] !== '')
    $tickets->filter(array('created__gte' => SqlFunction::NOW()->minus(
        SqlInterval::DAY((int) $filters['range']))));
$tickets->distinct('ticket_id')->order_by('-lastupdate');
$matching = (clone $tickets)->count();

// ---- CSV export of the current list ----
if (isset($_GET['export'])) {
    require_once INCLUDE_DIR.'class.export.php';
    $rows = $tickets->limit(5000)->values('number', 'cdata__subject', 'user__name',
        'dept__name', 'staff__firstname', 'staff__lastname',
        'cdata__:priority__priority_desc', 'status__name', 'created', 'lastupdate',
        'isoverdue', 'isanswered');
    Http::download(sprintf('tickets-%s.csv', date('Ymd-His')), 'text/csv');
    $out = fopen('php://output', 'w');
    fputs($out, chr(0xEF).chr(0xBB).chr(0xBF));
    $header = array(__('Número'), __('Asunto'), __('Cliente'), __('Departamento'),
        __('Agente'), __('Prioridad'), __('Estado'), __('Creado'), __('Última actividad'),
        __('Vencido'), __('Respondido'));
    fputcsv($out, array_map(array('CsvExporter', 'escapeCell'), $header), ',', '"', '');
    foreach ($rows as $R) {
        fputcsv($out, array_map(array('CsvExporter', 'escapeCell'), array(
            $R['number'], $R['cdata__subject'], $R['user__name'], $R['dept__name'],
            trim($R['staff__firstname'].' '.$R['staff__lastname']),
            $R['cdata__:priority__priority_desc'], $R['status__name'],
            $R['created'], $R['lastupdate'],
            $R['isoverdue'] ? __('Sí') : __('No'), $R['isanswered'] ? __('Sí') : __('No'))),
            ',', '"', '');
    }
    fclose($out);
    exit;
}

$tickets = $tickets
    ->limit(100)
    ->values('ticket_id', 'number', 'cdata__subject', 'user__name',
        'lastupdate', 'created', 'isoverdue', 'isanswered',
        'cdata__:priority__priority_color', 'cdata__:priority__priority_desc');
$currentQuery = inbox_query_string($current, $search, $filters);

$nav->setTabActive('inbox');
$ost->addExtraHeader('<link rel="stylesheet" href="'.ROOT_PATH
    .'scp/css/inbox.css?v='.@filemtime(ROOT_DIR.'scp/css/inbox.css').'" media="all">');
require(STAFFINC_DIR.'header.inc.php');
?>
<form method="get" action="inbox.php" class="inbox-filters no-pjax" id="inbox-filters">
  <input type="hidden" name="view" value="<?php echo Format::htmlchars($current); ?>">
  <div class="inbox-filters-head">
    <h2><i class="icon-filter"></i> <?php echo __('Búsqueda avanzada'); ?>
      <?php if ($activeFilters) { ?><span class="inbox-count"><?php echo $activeFilters; ?></span><?php } ?></h2>
    <div class="inbox-filters-actions">
      <a class="inbox-btn" href="inbox.php?<?php echo Format::htmlchars(inbox_query_string($current, $search, $filters, array('export' => 1))); ?>"><i class="icon-download-alt"></i> <?php echo __('Exportar'); ?></a>
      <a class="inbox-btn" href="inbox.php?view=<?php echo Format::htmlchars($current); ?>"><i class="icon-undo"></i> <?php echo __('Limpiar filtros'); ?></a>
      <button type="button" class="inbox-btn" id="inbox-save-btn"><i class="icon-bookmark"></i> <?php echo __('Guardar vista'); ?></button>
    </div>
  </div>
  <div class="inbox-filters-grid">
    <?php
    $selects = array(
        'agent' => array(__('Agente'), array('' => __('Todos los agentes'), 'none' => __('Sin asignar')) + $agents),
        'dept' => array(__('Departamento'), array('' => __('Todos los departamentos')) + $depts),
        'priority' => array(__('Prioridad'), array('' => __('Todas las prioridades')) + $priorities),
        'status' => array(__('Estado'), array('' => __('Todos los estados')) + $statuses),
        'range' => array(__('Creado'), $ranges),
    );
    foreach ($selects as $key => $sel) { ?>
    <label><span><?php echo $sel[0]; ?></span>
      <select name="<?php echo $key; ?>">
        <?php foreach ($sel[1] as $val => $label) { ?>
        <option value="<?php echo Format::htmlchars($val); ?>" <?php
          if ((string) $filters[$key] === (string) $val) echo 'selected'; ?>><?php echo Format::htmlchars($label); ?></option>
        <?php } ?>
      </select></label>
    <?php } ?>
    <label class="inbox-filters-search"><span><?php echo __('Buscar'); ?></span>
      <span class="inbox-search"><i class="icon-search"></i>
      <input type="search" name="q" value="<?php echo Format::htmlchars($search); ?>"
        placeholder="<?php echo __('Número, asunto, cliente o correo'); ?>"></span></label>
  </div>
</form>
<form method="post" action="inbox.php" class="inbox-save no-pjax" id="inbox-save" hidden>
  <?php echo csrf_token(); ?>
  <input type="hidden" name="inbox_action" value="save">
  <input type="hidden" name="query" value="<?php echo Format::htmlchars($currentQuery); ?>">
  <input type="text" name="name" maxlength="40" required placeholder="<?php echo __('Nombre de la vista'); ?>">
  <button type="submit" class="inbox-btn primary"><?php echo __('Guardar'); ?></button>
  <button type="button" class="inbox-btn" id="inbox-save-cancel"><?php echo __('Cancelar'); ?></button>
</form>
<div class="inbox" id="inbox">
  <aside class="inbox-views">
    <div class="inbox-pane-head">
      <h2><?php echo __('Vistas'); ?></h2>
      <p><?php echo __('Elige una vista para filtrar'); ?></p>
    </div>
    <ul>
    <?php foreach ($views as $key => $v) { ?>
      <li><a class="no-pjax <?php if ($key == $current) echo 'active'; ?>"
          href="inbox.php?<?php echo Format::htmlchars(inbox_query_string($key, $search, $filters)); ?>">
        <i class="<?php echo $v['icon']; ?>"></i>
        <span class="inbox-view-text">
          <strong><?php echo Format::htmlchars($v['name']); ?></strong>
          <small><?php echo Format::htmlchars($v['hint']); ?></small>
        </span>
        <span class="inbox-count"><?php echo (int) $v['count']; ?></span>
      </a></li>
    <?php } ?>
    </ul>
    <?php if ($saved) { ?>
    <div class="inbox-pane-head inbox-saved-head"><h3><?php echo __('Mis vistas'); ?></h3></div>
    <ul class="inbox-saved">
    <?php foreach ($saved as $i => $sv) { ?>
      <li><a class="no-pjax <?php if ($sv['query'] === $currentQuery) echo 'active'; ?>" href="inbox.php?<?php echo Format::htmlchars($sv['query']); ?>">
        <i class="icon-bookmark"></i><span class="inbox-view-text"><strong><?php echo Format::htmlchars($sv['name']); ?></strong></span></a>
        <form method="post" action="inbox.php" class="no-pjax" onsubmit="return confirm('<?php echo Format::htmlchars(__('¿Eliminar esta vista?')); ?>')">
          <?php echo csrf_token(); ?><input type="hidden" name="inbox_action" value="delete">
          <input type="hidden" name="index" value="<?php echo (int) $i; ?>">
          <button type="submit" title="<?php echo __('Eliminar'); ?>"><i class="icon-remove"></i></button></form></li>
    <?php } ?>
    </ul>
    <?php } ?>
  </aside>

  <section class="inbox-list">
    <div class="inbox-pane-head">
      <h2><?php echo Format::htmlchars($views[$current]['name']); ?>
        <span>(<?php echo (int) $matching; ?>)</span></h2>
      <p><?php echo $activeFilters
          ? sprintf(__('%d tickets coinciden con los filtros'), $matching)
          : sprintf(__('%d tickets'), $matching); ?></p>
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
      <li class="inbox-empty"><?php echo $activeFilters ? __('Ningún ticket coincide con los filtros') : __('No hay tickets en esta vista'); ?></li>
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

  var filterForm = document.getElementById('inbox-filters');
  function submitFilters() {
    var fields = filterForm.querySelectorAll('select, input[type=search]');
    for (var i = 0; i < fields.length; i++) fields[i].disabled = !fields[i].value;
    filterForm.submit();
  }
  filterForm.addEventListener('change', function(e) { if (e.target.tagName === 'SELECT') submitFilters(); });
  filterForm.addEventListener('submit', function(e) { e.preventDefault(); submitFilters(); });

  var saveForm = document.getElementById('inbox-save');
  document.getElementById('inbox-save-btn').addEventListener('click', function() {
    saveForm.hidden = false;
    saveForm.querySelector('input[name=name]').focus();
  });
  document.getElementById('inbox-save-cancel').addEventListener('click', function() {
    saveForm.hidden = true;
  });

  var wanted = new URLSearchParams(location.search).get('ticket'),
      first = wanted && document.querySelector('.inbox-item[data-id="'
        + parseInt(wanted, 10) + '"]');
  if (first) open(first);
})();
</script>
<?php
require(STAFFINC_DIR.'footer.inc.php');
