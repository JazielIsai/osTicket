<?php
if(!defined('OSTCLIENTINC') || !is_object($thisclient) || !$thisclient->isValid()) die('Access Denied');

$settings = &$_SESSION['client:Q'];

// Unpack search, filter, and sort requests
if (isset($_REQUEST['clear']))
    $settings = array();
if (isset($_REQUEST['keywords'])) {
    $settings['keywords'] = $_REQUEST['keywords'];
}
if (isset($_REQUEST['topic_id'])) {
    $settings['topic_id'] = $_REQUEST['topic_id'];
}
if (isset($_REQUEST['status'])) {
    $settings['status'] = $_REQUEST['status'];
}

$org_tickets = $thisclient->canSeeOrgTickets();
if ($settings['keywords']) {
    // Don't show stat counts for searches
    $openTickets = $closedTickets = -1;
}
elseif ($settings['topic_id']) {
    $openTickets = $thisclient->getNumTopicTicketsInState($settings['topic_id'],
        'open', $org_tickets);
    $closedTickets = $thisclient->getNumTopicTicketsInState($settings['topic_id'],
        'closed', $org_tickets);
}
else {
    $openTickets = $thisclient->getNumOpenTickets($org_tickets);
    $closedTickets = $thisclient->getNumClosedTickets($org_tickets);
}

$tickets = Ticket::objects();

$qs = array();
$status=null;

$sortOptions=array('id'=>'number', 'subject'=>'cdata__subject',
                    'status'=>'status__name', 'dept'=>'dept__name','date'=>'created');
$orderWays=array('DESC'=>'-','ASC'=>'');
//Sorting options...
$order_by=$order=null;
$sort=($_REQUEST['sort'] && $sortOptions[strtolower($_REQUEST['sort'])])?strtolower($_REQUEST['sort']):'date';
if($sort && $sortOptions[$sort])
    $order_by =$sortOptions[$sort];

$order_by=$order_by ?: $sortOptions['date'];
if ($_REQUEST['order'] && !is_null($orderWays[strtoupper($_REQUEST['order'])]))
    $order = $orderWays[strtoupper($_REQUEST['order'])];
else
    $order = $orderWays['DESC'];

$x=$sort.'_sort';
$$x=' class="'.strtolower($_REQUEST['order'] ?: 'desc').'" ';

$basic_filter = Ticket::objects();
if ($settings['topic_id']) {
    $basic_filter = $basic_filter->filter(array('topic_id' => $settings['topic_id']));
}

if ($settings['status'])
    $status = strtolower($settings['status']);
    switch ($status) {
    default:
        $status = 'open';
    case 'open':
    case 'closed':
		$results_type = ($status == 'closed') ? __('Closed Tickets') : __('Open Tickets');
        $basic_filter->filter(array('status__state' => $status));
        break;
}

// Add visibility constraints — use a union query to use multiple indexes,
// use UNION without "ALL" (false as second parameter to union()) to imply
// unique values
$visibility = $basic_filter->copy()
    ->values_flat('ticket_id')
    ->filter(array('user_id' => $thisclient->getId()));

// Add visibility of Tickets where the User is a Collaborator if enabled
if ($cfg->collaboratorTicketsVisibility())
    $visibility = $visibility
    ->union($basic_filter->copy()
        ->values_flat('ticket_id')
        ->filter(array('thread__collaborators__user_id' => $thisclient->getId()))
    , false);

if ($thisclient->canSeeOrgTickets()) {
    $visibility = $visibility->union(
        $basic_filter->copy()->values_flat('ticket_id')
            ->filter(array('user__org_id' => $thisclient->getOrgId()))
    , false);
}

// Perform basic search
if ($settings['keywords']) {
    $q = trim($settings['keywords']);
    if (is_numeric($q)) {
        $tickets->filter(array('number__startswith'=>$q));
    } elseif (strlen($q) > 2) { //Deep search!
        // Use the search engine to perform the search
        $tickets = $ost->searcher->find($q, $tickets, true, ['boolean' => false]);
    }
}

$tickets->distinct('ticket_id');

TicketForm::ensureDynamicDataView();

$total=$visibility->count();
$page=($_GET['p'] && is_numeric($_GET['p']))?$_GET['p']:1;
$pageNav=new Pagenate($total, $page, PAGE_LIMIT);
$qstr = '&amp;'. Http::build_query($qs);
$qs += array('sort' => $_REQUEST['sort'], 'order' => $_REQUEST['order']);
$pageNav->setURL('tickets.php', $qs);
$tickets->filter(array('ticket_id__in' => $visibility));
$pageNav->paginate($tickets);

$showing =$total ? $pageNav->showing() : "";
if(!$results_type)
{
	$results_type=ucfirst($status).' '.__('Tickets');
}
$showing.=($status)?(' '.$results_type):' '.__('All Tickets');
if($search)
    $showing=__('Search Results').": $showing";

$negorder=$order=='-'?'ASC':'DESC'; //Negate the sorting

$tickets->order_by($order.$order_by);
$tickets->values(
    'ticket_id', 'number', 'created', 'isanswered', 'source', 'status_id',
    'status__state', 'status__name', 'cdata__subject', 'dept_id',
    'dept__name', 'dept__ispublic', 'user__default_email__address', 'user_id'
);

?>
<div class="ct-list">
<header class="ct-list-head">
    <div>
        <h1 class="ct-title"><?php echo __('Mis solicitudes'); ?></h1>
        <p class="kb-lead"><?php echo __('Aquí ves el avance de todo lo que nos has escrito.'); ?></p>
    </div>
    <a class="kb-contact-btn" href="open.php"><i class="icon-plus"></i>&nbsp; <?php echo __('Nueva solicitud'); ?></a>
</header>

<div class="ct-toolbar">
    <nav class="ct-seg" aria-label="<?php echo __('Estado'); ?>">
        <a class="<?php if ($status == 'open') echo 'active'; ?>"
            href="?<?php echo Http::build_query(array('a' => 'search', 'status' => 'open')); ?>"><?php
            echo __('Abiertas'); ?> <em><?php echo (int) $openTickets; ?></em></a>
        <a class="<?php if ($status == 'closed') echo 'active'; ?>"
            href="?<?php echo Http::build_query(array('a' => 'search', 'status' => 'closed')); ?>"><?php
            echo __('Cerradas'); ?> <em><?php echo (int) $closedTickets; ?></em></a>
    </nav>
    <form action="tickets.php" method="get" id="ticketSearchForm" class="ct-search" role="search">
        <input type="hidden" name="a" value="search">
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" name="keywords" value="<?php echo Format::htmlchars($settings['keywords']); ?>"
            placeholder="<?php echo __('Buscar por asunto o número'); ?>" aria-label="<?php echo __('Buscar'); ?>">
<?php
$topicOpts = array();
foreach (Topic::getHelpTopics(true) as $id => $name) {
    if ($thisclient->getNumTopicTickets($id, $org_tickets)) $topicOpts[$id] = $name;
}
if (count($topicOpts) > 1) { ?>
        <select name="topic_id" class="nowarn" onchange="this.form.submit();" aria-label="<?php echo __('Tema'); ?>">
            <option value=""><?php echo __('Todos los temas'); ?></option>
<?php foreach ($topicOpts as $id => $name) { ?>
            <option value="<?php echo $id; ?>" <?php if ($settings['topic_id'] == $id) echo 'selected'; ?>><?php echo Format::htmlchars($name); ?></option>
<?php } ?>
        </select>
<?php } ?>
    </form>
</div>
<?php if ($settings['keywords'] || $settings['topic_id'] || $_REQUEST['sort']) { ?>
<p class="ct-clear"><a href="?clear"><i class="icon-remove-circle"></i> <?php echo __('Quitar filtros'); ?></a></p>
<?php } ?>

<?php
$subject_field = TicketForm::objects()->one()->getField('subject');
$defaultDept = Dept::getDefaultDeptName();
if ($tickets->exists(true)) { ?>
<ul class="ct-tickets">
<?php foreach ($tickets as $T) {
        $dept = $T['dept__ispublic']
            ? Dept::getLocalById($T['dept_id'], 'name', $T['dept__name'])
            : $defaultDept;
        $subject = $subject_field->display(
            $subject_field->to_php($T['cdata__subject']) ?: $T['cdata__subject']);
        $stLabel = TicketStatus::getLocalById($T['status_id'], 'value', $T['status__name']);
        $isOpen = !strcasecmp($T['status__state'], 'open');
        $answered = $T['isanswered'] && $isOpen;
        $isCollab = $thisclient->getId() != $T['user_id']; ?>
    <li><a href="tickets.php?id=<?php echo $T['ticket_id']; ?>" class="<?php if ($answered) echo 'is-new'; ?>">
        <span class="ct-t-main">
            <span class="ct-t-subj"><?php if ($isCollab) echo '<i class="icon-group" title="'.__('Compartida contigo').'"></i> '; echo $subject; ?></span>
            <span class="ct-t-meta">#<?php echo $T['number']; ?> · <?php echo Format::htmlchars($dept); ?> · <?php echo Format::date($T['created']); ?></span>
        </span>
        <span class="ct-pill is-<?php echo $isOpen ? ($answered ? 'answered' : 'open') : 'closed'; ?>"><?php
            echo $answered ? __('Te respondimos') : Format::htmlchars($stLabel); ?></span>
        <i class="icon-angle-right ct-t-go" aria-hidden="true"></i>
    </a></li>
<?php } ?>
</ul>
<?php if ($total && $pageNav->getNumPages() > 1) { ?>
<div class="ct-pages"><?php echo $pageNav->getPageLinks(); ?></div>
<?php } ?>
<?php } else { ?>
<div class="kb-noresults">
    <span class="as-tile-icon is-blue"><i class="icon-inbox"></i></span>
    <strong><?php echo ($settings['keywords'] || $settings['topic_id'])
        ? __('No hay solicitudes que coincidan.') : ($status == 'closed' ? __('No tienes solicitudes cerradas.') : __('No tienes solicitudes abiertas.')); ?></strong>
    <small><?php echo __('Cuando nos escribas, aquí podrás seguir el avance.'); ?></small>
    <a href="open.php"><?php echo __('Contactar a soporte'); ?></a>
</div>
<?php } ?>
</div>
