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

// ---- Reading pane: conversation and quick reply for one ticket ----
function inbox_ticket($id) {
    global $thisstaff;
    $ticket = Ticket::lookup((int) $id);
    return ($ticket && $ticket->checkStaffPerm($thisstaff)) ? $ticket : null;
}

if (isset($_POST['inbox_action']) && $_POST['inbox_action'] === 'reply') {
    $errors = array();
    $ticket = inbox_ticket($_POST['ticket_id'] ?? 0);
    $body = ThreadEntryBody::clean((string) ($_POST['body'] ?? ''));
    $isNote = ($_POST['mode'] ?? '') === 'note';
    $statusId = (int) ($_POST['status_id'] ?? 0);
    $status = $statusId ? TicketStatus::lookup($statusId) : null;
    $role = $ticket ? $ticket->getRole($thisstaff) : null;

    if (!$ticket)
        $errors['err'] = __('Ticket no encontrado');
    elseif (!$body)
        $errors['err'] = __('Escribe un mensaje');
    elseif (!$isNote && (!$role || !$role->hasPerm(Ticket::PERM_REPLY)))
        $errors['err'] = __('No tienes permiso para responder');
    elseif ($status && $status->getState() == 'closed'
            && (!$role || !$role->hasPerm(Ticket::PERM_CLOSE)))
        $errors['err'] = __('No tienes permiso para cerrar tickets');
    elseif (($lock = $ticket->getLock()) && !$lock->isExpired()
            && $lock->getStaffId() != $thisstaff->getId())
        $errors['err'] = __('Otro agente está trabajando en este ticket');

    if (!$errors) {
        if ($isNote) {
            $ok = $ticket->postNote(array('note' => $body, 'title' => '',
                'note_status_id' => $status ? $status->getId() : 0), $errors, $thisstaff);
        } else {
            $ok = $ticket->postReply(array('response' => $body, 'reply-to' => 'all',
                'reply_status_id' => $status ? $status->getId() : 0), $errors);
        }
        if (!$ok && !$errors)
            $errors['err'] = __('No se pudo guardar el mensaje');
    }
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($errors
        ? array('ok' => false, 'error' => (string) ($errors['err'] ?? reset($errors)))
        : array('ok' => true));
    exit;
}

if (isset($_GET['preview'])) {
    $ticket = inbox_ticket($_GET['preview']);
    if (!$ticket) { Http::response(404, __('Ticket no encontrado')); exit; }
    $role = $ticket->getRole($thisstaff);
    $canReply = $role && $role->hasPerm(Ticket::PERM_REPLY);
    $canClose = $role && $role->hasPerm(Ticket::PERM_CLOSE);
    $user = $ticket->getOwner();
    $assignee = $ticket->getAssignee();
    $entries = $ticket->getThreadEntries(array('M', 'R', 'N'))->order_by('created');
    ?>
  <div class="ip-head">
    <div class="ip-title">
      <h2><?php echo Format::htmlchars($ticket->getSubject()); ?></h2>
      <a class="inbox-btn" href="tickets.php?id=<?php echo $ticket->getId(); ?>" target="_top"><i class="icon-external-link"></i> <?php echo __('Abrir completo'); ?></a>
    </div>
    <div class="ip-meta">
      <span>#<?php echo Format::htmlchars($ticket->getNumber()); ?></span>
      <span class="ip-pill ip-<?php echo $ticket->isOpen() ? 'open' : 'closed'; ?>"><?php echo Format::htmlchars($ticket->getStatus()->getLocalName()); ?></span>
      <span><i class="icon-user"></i> <?php echo Format::htmlchars($user ? $user->getName() : '—'); ?></span>
      <span><i class="icon-sitemap"></i> <?php echo Format::htmlchars($ticket->getDeptName()); ?></span>
      <span><i class="icon-flag"></i> <?php echo Format::htmlchars($ticket->getPriority()); ?></span>
      <span><i class="icon-headphones"></i> <?php echo $assignee ? Format::htmlchars((string) $assignee) : __('Sin asignar'); ?></span>
    </div>
  </div>
  <?php
    $tasks = Task::objects()->filter(array('object_id' => $ticket->getId(), 'object_type' => ObjectModel::OBJECT_TYPE_TICKET))
        ->order_by('-flags', 'duedate', 'created');
    $taskList = array();
    foreach ($tasks as $task)
        if ($task->checkStaffPerm($thisstaff)) $taskList[] = $task;
    $canTask = $role && $role->hasPerm(Task::PERM_CREATE);
    $openTasks = count(array_filter($taskList, function($t) { return $t->isOpen(); }));
    if ($taskList || $canTask) { ?>
  <details class="ip-tasks" <?php if ($openTasks) echo 'open'; ?>>
    <summary>
      <i class="icon-tasks"></i> <?php echo __('Tareas'); ?>
      <span class="inbox-count"><?php echo $openTasks; ?>/<?php echo count($taskList); ?></span>
      <?php if ($canTask) { ?>
      <button type="button" class="inbox-btn ip-task-add" data-ticket="<?php echo $ticket->getId(); ?>"><i class="icon-plus"></i> <?php echo __('Nueva tarea'); ?></button>
      <?php } ?>
    </summary>
    <?php if ($taskList) { ?>
    <ul>
      <?php foreach ($taskList as $task) {
          $due = $task->getDueDate();
          $late = $task->isOpen() && $due && strtotime($due) < Misc::gmtime(); ?>
      <li class="<?php echo $task->isOpen() ? '' : 'is-done'; ?>">
        <i class="<?php echo $task->isOpen() ? 'icon-circle-blank' : 'icon-ok-sign'; ?>"></i>
        <a href="tasks.php?id=<?php echo $task->getId(); ?>" target="_top"><?php echo Format::htmlchars($task->getTitle()); ?></a>
        <span class="ip-task-meta">
          <?php if ($a = $task->getAssignee()) { ?><span><i class="icon-user"></i> <?php echo Format::htmlchars((string) $a); ?></span><?php } ?>
          <?php if ($due) { ?><span class="<?php if ($late) echo 'is-late'; ?>"><i class="icon-calendar"></i> <?php echo Format::date($due); ?></span><?php } ?>
          <span>#<?php echo Format::htmlchars($task->getNumber()); ?></span>
        </span>
      </li>
      <?php } ?>
    </ul>
    <?php } else { ?>
    <p class="ip-tasks-empty"><?php echo __('Este ticket no tiene tareas.'); ?></p>
    <?php } ?>
  </details>
  <?php } ?>
  <div class="ip-thread">
  <?php foreach ($entries as $E) {
      $type = $E->getType();
      $who = $E->getName() ?: $E->getPoster(); ?>
    <article class="ip-msg ip-<?php echo $type == 'M' ? 'client' : ($type == 'N' ? 'note' : 'agent'); ?>">
      <header>
        <span class="ip-avatar"><?php echo Format::htmlchars(mb_strtoupper(mb_substr(trim((string) $who), 0, 1)) ?: '?'); ?></span>
        <strong><?php echo Format::htmlchars((string) $who); ?></strong>
        <?php if ($type == 'N') { ?><span class="ip-tag"><?php echo __('Nota interna'); ?></span><?php } ?>
        <time><?php echo Format::datetime($E->getCreateDate()); ?></time>
      </header>
      <div class="ip-body thread-body"><?php echo $E->getBody()->toHtml(); ?></div>
      <?php if ($links = $E->getAttachmentsLinks()) { ?><div class="ip-files"><i class="icon-paperclip"></i> <?php echo $links; ?></div><?php } ?>
    </article>
  <?php } ?>
  </div>
  <form class="ip-reply" method="post" action="inbox.php">
    <?php echo csrf_token(); ?>
    <input type="hidden" name="inbox_action" value="reply">
    <input type="hidden" name="ticket_id" value="<?php echo $ticket->getId(); ?>">
    <div class="ip-modes" role="tablist">
      <?php if ($canReply) { ?>
      <label><input type="radio" name="mode" value="reply" checked> <?php echo __('Responder al cliente'); ?></label>
      <?php } ?>
      <label><input type="radio" name="mode" value="note" <?php if (!$canReply) echo 'checked'; ?>> <?php echo __('Nota interna'); ?></label>
    </div>
    <textarea name="body" rows="4" required placeholder="<?php echo $canReply ? __('Escribe tu respuesta…') : __('Escribe una nota interna…'); ?>"></textarea>
    <div class="ip-actions">
      <label class="ip-status"><span><?php echo __('Estado'); ?></span>
        <select name="status_id">
          <option value=""><?php echo __('Sin cambios'); ?></option>
          <?php foreach (TicketStatus::objects()->filter(array('state__in' => array('open', 'closed')))->order_by('sort') as $S) {
              if ($S->getState() == 'closed' && !$canClose) continue;
              if ($S->getId() == $ticket->getStatusId()) continue; ?>
          <option value="<?php echo $S->getId(); ?>"><?php echo Format::htmlchars($S->getLocalName()); ?></option>
          <?php } ?>
        </select></label>
      <span class="ip-error" role="alert"></span>
      <button type="submit" class="inbox-btn primary"><i class="icon-reply"></i> <?php echo __('Enviar'); ?></button>
    </div>
  </form>
<?php
    exit;
}

$visibility = $thisstaff->getTicketsVisibility();
$base = function() use ($visibility) {
    return Ticket::objects()->filter($visibility);
};

$applyFilters = function($tickets) use ($search, $filters) {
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
return $tickets;
};

// View counts follow the active filters, so they match what each view shows
foreach ($views as $key => &$v)
    $v['count'] = $applyFilters($base()->filter($v['filter']))->distinct('ticket_id')->count();
unset($v);

$tickets = $applyFilters($base()->filter($views[$current]['filter']));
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

const INBOX_PAGE = 50;
$page = max(1, min(200, (int) ($_GET['page'] ?? 1)));
$tickets = $tickets
    ->limit(INBOX_PAGE)->offset(($page - 1) * INBOX_PAGE)
    ->values('ticket_id', 'number', 'cdata__subject', 'user__name',
        'lastupdate', 'created', 'isoverdue', 'isanswered',
        'cdata__:priority__priority_color', 'cdata__:priority__priority_desc');
$tickets = iterator_to_array($tickets, false);
$currentQuery = inbox_query_string($current, $search, $filters);

// Open tasks per listed ticket, one query for the whole page
$openTasks = array();
if ($ids = array_map(function($T) { return (int) $T['ticket_id']; }, $tickets)) {
    foreach (Task::objects()->filter(array('object_id__in' => $ids,
            'object_type' => ObjectModel::OBJECT_TYPE_TICKET,
            'flags__hasbit' => TaskModel::ISOPEN))
            ->values('object_id')->annotate(array('n' => SqlAggregate::COUNT('id'))) as $r)
        $openTasks[(int) $r['object_id']] = (int) $r['n'];
}

function inbox_item($T) {
    $color = $T['cdata__:priority__priority_color'];
    if (!preg_match('/^#[0-9a-fA-F]{3,6}$/', (string) $color))
        $color = '#c7c7cc';
    $when = $T['lastupdate'] ?: $T['created']; ?>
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
          <?php if (!empty($GLOBALS['openTasks'][(int) $T['ticket_id']])) { ?><span class="inbox-tag task" title="<?php echo __('Tareas abiertas'); ?>"><i class="icon-tasks"></i> <?php echo (int) $GLOBALS['openTasks'][(int) $T['ticket_id']]; ?></span><?php } ?>
          <time><?php echo Format::datetime($when); ?></time>
        </div>
      </a></li>
<?php
}

function inbox_more($page, $matching, $query) {
    if ($page * INBOX_PAGE >= $matching) return; ?>
      <li class="inbox-more"><button type="button" class="inbox-btn" data-next="inbox.php?<?php
        echo Format::htmlchars($query.'&fragment=items&page='.($page + 1)); ?>"><?php
        echo sprintf(__('Cargar más (%d de %d)'), $page * INBOX_PAGE, $matching); ?></button></li>
<?php
}

// Next page of the list, appended by the "load more" button
if (($_GET['fragment'] ?? '') === 'items') {
    foreach ($tickets as $T) inbox_item($T);
    inbox_more($page, $matching, $currentQuery);
    exit;
}

$nav->setTabActive('inbox');
$ost->addExtraHeader('<link rel="stylesheet" href="'.ROOT_PATH
    .'scp/css/inbox.css?v='.@filemtime(ROOT_DIR.'scp/css/inbox.css').'" media="all">');
require(STAFFINC_DIR.'header.inc.php');
?>
<form method="get" action="inbox.php" class="inbox-filters no-pjax<?php if (count(array_filter($filters, 'strlen'))) echo ' is-open'; ?>" id="inbox-filters">
  <input type="hidden" name="view" value="<?php echo Format::htmlchars($current); ?>">
  <div class="inbox-filters-head">
    <span class="inbox-search inbox-search-main"><i class="icon-search"></i>
      <input type="search" name="q" value="<?php echo Format::htmlchars($search); ?>"
        placeholder="<?php echo __('Buscar por número, asunto, cliente o correo'); ?>"></span>
    <button type="button" class="inbox-btn" id="inbox-filters-toggle" aria-expanded="<?php echo $activeFilters ? 'true' : 'false'; ?>">
      <i class="icon-filter"></i> <?php echo __('Filtros'); ?>
      <?php if ($active = count(array_filter($filters, 'strlen'))) { ?><span class="inbox-count"><?php echo $active; ?></span><?php } ?></button>
    <div class="inbox-filters-actions">
      <?php if ($activeFilters) { ?><a class="inbox-btn" href="inbox.php?view=<?php echo Format::htmlchars($current); ?>"><i class="icon-undo"></i> <?php echo __('Limpiar'); ?></a><?php } ?>
      <button type="button" class="inbox-btn" id="inbox-save-btn"><i class="icon-bookmark"></i> <?php echo __('Guardar vista'); ?></button>
      <a class="inbox-btn" href="inbox.php?<?php echo Format::htmlchars(inbox_query_string($current, $search, $filters, array('export' => 1))); ?>" title="<?php echo __('Exportar CSV'); ?>"><i class="icon-download-alt"></i> <?php echo __('Exportar'); ?></a>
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
        inbox_item($T);
    }
    inbox_more($page, $matching, $currentQuery);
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
    <div class="inbox-preview" id="inbox-preview" aria-live="polite" hidden></div>
  </section>
</div>
<script type="text/javascript">
(function() {
  var inbox = document.getElementById('inbox'),
      pane = document.getElementById('inbox-preview'),
      holder = document.getElementById('inbox-placeholder'),
      current = null;

  function load(id, keepScroll) {
    pane.classList.add('is-loading');
    return fetch('inbox.php?preview=' + encodeURIComponent(id), {credentials: 'same-origin'})
      .then(function(r) { if (!r.ok) throw r; return r.text(); })
      .then(function(html) {
        if (current !== id) return;
        pane.innerHTML = html;
        var thread = pane.querySelector('.ip-thread');
        if (thread) thread.scrollTop = thread.scrollHeight;   // newest message
      })
      .catch(function() {
        pane.innerHTML = '<p class="inbox-empty"><?php echo Format::htmlchars(__('No se pudo cargar el ticket')); ?></p>';
      })
      .then(function() { pane.classList.remove('is-loading'); });
  }

  function open(link) {
    var items = document.querySelectorAll('.inbox-item.active');
    for (var i = 0; i < items.length; i++) items[i].classList.remove('active');
    link.classList.add('active');
    holder.hidden = true;
    pane.hidden = false;
    inbox.classList.add('is-reading');
    current = link.dataset.id;
    load(current);
    if (history.replaceState) {
      var url = new URL(location.href);
      url.searchParams.set('ticket', current);
      history.replaceState(null, '', url);
    }
  }

  inbox.addEventListener('click', function(e) {
    var more = e.target.closest('.inbox-more button');
    if (more) {
      more.disabled = true;
      fetch(more.dataset.next, {credentials: 'same-origin'}).then(function(r) { return r.text(); })
        .then(function(html) {
          var li = more.parentNode, tmp = document.createElement('ul');
          tmp.innerHTML = html;
          while (tmp.firstChild) li.parentNode.insertBefore(tmp.firstChild, li);
          li.remove();
        });
      return;
    }
    var link = e.target.closest('.inbox-item');
    if (!link || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    open(link);
  });

  // Keyboard: ↑/↓ (or k/j) move through the list
  document.addEventListener('keydown', function(e) {
    if (/INPUT|TEXTAREA|SELECT/.test(e.target.tagName) || e.metaKey || e.ctrlKey || e.altKey) return;
    var dir = (e.key === 'ArrowDown' || e.key === 'j') ? 1 : (e.key === 'ArrowUp' || e.key === 'k') ? -1 : 0;
    if (!dir) return;
    var items = Array.prototype.slice.call(document.querySelectorAll('.inbox-item')),
        at = items.indexOf(document.querySelector('.inbox-item.active')),
        next = items[Math.max(0, Math.min(items.length - 1, at + dir))];
    if (next) { e.preventDefault(); open(next); next.scrollIntoView({block: 'nearest'}); }
  });

  // Quick reply / internal note
  pane.addEventListener('change', function(e) {
    if (e.target.name === 'mode') {
      var ta = pane.querySelector('.ip-reply textarea');
      pane.querySelector('.ip-reply').classList.toggle('is-note', e.target.value === 'note');
      ta.placeholder = e.target.value === 'note'
        ? '<?php echo Format::htmlchars(__('Escribe una nota interna…')); ?>'
        : '<?php echo Format::htmlchars(__('Escribe tu respuesta…')); ?>';
    }
  });
  pane.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && (e.metaKey || e.ctrlKey) && e.target.tagName === 'TEXTAREA') {
      e.preventDefault();
      e.target.form.requestSubmit();
    }
  });
  pane.addEventListener('submit', function(e) {
    var form = e.target.closest('.ip-reply');
    if (!form) return;
    e.preventDefault();
    var btn = form.querySelector('button[type=submit]'), err = form.querySelector('.ip-error');
    btn.disabled = true; err.textContent = '';
    fetch('inbox.php', {method: 'POST', body: new FormData(form), credentials: 'same-origin'})
      .then(function(r) { return r.json(); })
      .then(function(res) {
        if (!res.ok) { err.textContent = res.error; btn.disabled = false; return; }
        var item = document.querySelector('.inbox-item.active .inbox-tag:not(.danger)');
        if (item && form.querySelector('input[name=mode]:checked').value === 'reply') item.remove();
        load(current);
      })
      .catch(function() {
        err.textContent = '<?php echo Format::htmlchars(__('No se pudo enviar. Inténtalo de nuevo.')); ?>';
        btn.disabled = false;
      });
  });

  // New task: osTicket's own dialog, then refresh the pane
  pane.addEventListener('click', function(e) {
    var btn = e.target.closest('.ip-task-add');
    if (!btn) return;
    e.preventDefault();
    if (!window.jQuery || !jQuery.dialog) { location.href = 'tickets.php?id=' + btn.dataset.ticket + '#tasks'; return; }
    jQuery.dialog('ajax.php/tickets/' + btn.dataset.ticket + '/add-task', [201], function() { load(current); },
      {size: 'large'});
  });

  document.getElementById('inbox-back').addEventListener('click', function() {
    inbox.classList.remove('is-reading');
  });

  // Filters: compact bar, the selects fold away until needed
  var filterForm = document.getElementById('inbox-filters');
  function submitFilters() {
    var fields = filterForm.querySelectorAll('select, input[type=search]');
    for (var i = 0; i < fields.length; i++) fields[i].disabled = !fields[i].value;
    filterForm.submit();
  }
  filterForm.addEventListener('change', function(e) { if (e.target.tagName === 'SELECT') submitFilters(); });
  filterForm.addEventListener('submit', function(e) { e.preventDefault(); submitFilters(); });
  document.getElementById('inbox-filters-toggle').addEventListener('click', function() {
    var open = filterForm.classList.toggle('is-open');
    this.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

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
