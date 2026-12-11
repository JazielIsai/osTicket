<script type="text/javascript" src="js/raphael-min.js"></script>
<script type="text/javascript" src="js/g.raphael.js"></script>
<script type="text/javascript" src="js/g.line-min.js"></script>
<script type="text/javascript" src="js/g.dot-min.js"></script>
<script type="text/javascript" src="js/dashboard.inc.js"></script>

<link rel="stylesheet" type="text/css" href="css/dashboard.css?v=<?php echo @filemtime(ROOT_DIR."scp/css/dashboard.css"); ?>"/>

<section class="dashboard-lead">
    <div class="dashboard-lead-copy">
        <h1><?php echo __('Qué requiere atención'); ?></h1>
        <p><?php echo __('Vista actual de los tickets abiertos en tus departamentos.'); ?></p>
    </div>
    <div class="dashboard-kpis">
        <div class="dashboard-kpi dashboard-kpi-alert"><span class="icon-time" aria-hidden="true"></span><strong><?php echo $summary['overdue']; ?></strong><span><?php echo __('Vencidos'); ?></span></div>
        <div class="dashboard-kpi"><span class="icon-comment" aria-hidden="true"></span><strong><?php echo $summary['unanswered']; ?></strong><span><?php echo __('Esperando respuesta'); ?></span></div>
        <div class="dashboard-kpi"><span class="icon-user" aria-hidden="true"></span><strong><?php echo $summary['unassigned']; ?></strong><span><?php echo __('Sin asignar'); ?></span></div>
        <div class="dashboard-kpi"><span class="icon-inbox" aria-hidden="true"></span><strong><?php echo $summary['open']; ?></strong><span><?php echo __('Tickets abiertos'); ?></span></div>
    </div>
</section>

<section class="dashboard-priority">
    <div class="dashboard-section-title">
        <div><h2><?php echo __('Tickets por revisar'); ?></h2><p><?php echo __('Primero aparecen los tickets vencidos y después los que esperan respuesta.'); ?></p></div>
        <a href="tickets.php"><?php echo __('Ver todos los tickets'); ?> <span aria-hidden="true">&rarr;</span></a>
    </div>
    <?php if ($priorityTickets) { ?>
    <div class="dashboard-table-scroll"><table class="dashboard-priority-table">
        <thead><tr><th><?php echo __('Ticket'); ?></th><th><?php echo __('Departamento'); ?></th><th><?php echo __('Atención'); ?></th><th><?php echo __('Última actividad'); ?></th></tr></thead>
        <tbody>
        <?php foreach ($priorityTickets as $ticket) { ?>
        <tr>
            <td><a href="tickets.php?id=<?php echo (int) $ticket['ticket_id']; ?>"><strong>#<?php echo Format::htmlchars($ticket['number']); ?></strong><span><?php echo Format::htmlchars($ticket['subject'] ?: __('Sin asunto')); ?></span></a></td>
            <td><?php echo Format::htmlchars($ticket['department'] ?: '—'); ?></td>
            <td><?php
                if ($ticket['isoverdue']) echo '<span class="dashboard-badge danger">'.__('Vencidos').'</span> ';
                if (!$ticket['isanswered']) echo '<span class="dashboard-badge">'.__('Esperando respuesta').'</span> ';
                if (!$ticket['staff_id'] && !$ticket['team_id']) echo '<span class="dashboard-badge neutral">'.__('Sin asignar').'</span>';
            ?></td>
            <td><?php echo Format::datetime($ticket['activity']); ?></td>
        </tr>
        <?php } ?>
        </tbody>
    </table></div>
    <?php } else { ?><p class="dashboard-empty"><?php echo __('No hay tickets que requieran atención inmediata.'); ?></p><?php } ?>
</section>

<div class="dashboard-section-title dashboard-analysis-title"><div><h2><?php echo __('Tendencias y carga de trabajo'); ?></h2><p><?php echo __('Selecciona un período para consultar la actividad y el tiempo de respuesta.'); ?></p></div></div>
<form method="post" action="dashboard.php">
<?php echo csrf_token(); ?>
<div id="basic_search" class="dashboard-filter">
    <label class="dashboard-field">
        <span><?php echo __('Desde'); ?></span>
        <input type="text" class="dp input-medium search-query"
            name="start" placeholder="<?php echo __('Último mes');?>"
            value="<?php echo Format::htmlchars($report->getStartDate()); ?>" />
    </label>
    <label class="dashboard-field">
        <span><?php echo __('Período'); ?></span>
        <select name="period">
            <?php
            $periodNames = array('now' => __('Hasta hoy'), '+7 days' => __('Una semana'),
                '+14 days' => __('Dos semanas'), '+1 month' => __('Un mes'),
                '+3 months' => __('Un trimestre'));
            foreach ($report::$end_choices as $val=>$desc)
                echo '<option value="'.Format::htmlchars($val).'">'
                    .Format::htmlchars($periodNames[$val] ?? __($desc)).'</option>'; ?>
        </select>
    </label>
    <button class="button action-button" type="submit"><?php echo __('Actualizar');?></button>
    <i class="help-tip icon-question-sign" href="#report_timeframe"></i>
</div>

<section class="dashboard-metrics" aria-label="<?php echo __('Tiempos de respuesta'); ?>">
    <div class="dashboard-card dashboard-metric">
        <span class="dashboard-metric-icon icon-comments" aria-hidden="true"></span>
        <h3><?php echo __('Primera respuesta'); ?></h3>
        <strong><?php
            echo $summary['first_response_minutes'] === null ? '—'
                : number_format($summary['first_response_minutes'] / 60, 1).' '.__('horas');
        ?></strong>
        <p><?php echo sprintf(__('%d tickets respondidos en el período'), $summary['responded']); ?></p>
    </div>
    <div class="dashboard-card dashboard-metric">
        <span class="dashboard-metric-icon warn icon-time" aria-hidden="true"></span>
        <h3><?php echo __('Tiempo sin respuesta'); ?></h3>
        <strong><?php
            echo $responseBacklog['wait_minutes'] === null ? '—'
                : number_format($responseBacklog['wait_minutes'] / 60, 1).' '.__('horas');
        ?></strong>
        <p><?php echo __('Promedio desde el último mensaje del cliente.'); ?></p>
        <?php if ($responseBacklog['older_24h']) { ?>
        <span class="dashboard-badge danger"><?php echo sprintf(__('%d llevan más de 24 h'), $responseBacklog['older_24h']); ?></span>
        <?php } ?>
    </div>
    <div class="dashboard-card dashboard-comparison">
        <h3><?php echo __('Comparación con el período anterior'); ?></h3>
        <table><thead><tr><th><?php echo __('Evento'); ?></th><th><?php echo __('Actual'); ?></th><th><?php echo __('Anterior'); ?></th><th><?php echo __('Cambio'); ?></th></tr></thead><tbody>
        <?php foreach (array('created' => __('Abiertos'), 'closed' => __('Cerrados'), 'overdue' => __('Vencidos')) as $event => $label) {
            $current = $periodComparison[$event]['current'];
            $previous = $periodComparison[$event]['previous'];
            $change = $current - $previous;
        ?>
            <tr><th><?php echo $label; ?></th><td><?php echo $current; ?></td><td><?php echo $previous; ?></td><td><span class="dashboard-delta <?php echo $change > 0 ? 'up' : ($change < 0 ? 'down' : 'flat'); ?>"><?php echo $change > 0 ? '+' : ''; echo $change; ?></span></td></tr>
        <?php } ?>
        </tbody></table>
    </div>
</section>
<p class="dashboard-footnote"><?php echo __('Los conteos se actualizan en tiempo real. La primera respuesta se calcula con los tickets creados en el período y su primera respuesta pública de un agente.'); ?></p>

<section class="dashboard-workload">
    <?php foreach (array(
        __('Carga por departamento') => $departmentWorkload,
        __('Carga por agente') => $agentWorkload
    ) as $title => $rows) {
        $max = 1;
        foreach ($rows as $row) $max = max($max, (int) $row['total']);
    ?>
    <div class="dashboard-card">
        <h3><?php echo Format::htmlchars($title); ?></h3>
        <?php if (!$rows) { ?>
            <p class="dashboard-muted"><?php echo __('No hay tickets abiertos asignados'); ?></p>
        <?php } else { ?>
        <ul class="dashboard-bars">
        <?php foreach ($rows as $row) { ?>
            <li>
                <div class="dashboard-bar-label"><span><?php echo Format::htmlchars($row['name']); ?></span>
                    <span><strong><?php echo (int) $row['total']; ?></strong><?php
                    if ($row['overdue']) echo ' · <em>'.sprintf(__('%d vencidos'), $row['overdue']).'</em>'; ?></span></div>
                <div class="dashboard-bar"><span style="width:<?php echo round(100 * $row['total'] / $max); ?>%"></span></div>
            </li>
        <?php } ?>
        </ul>
        <?php } ?>
    </div>
    <?php } ?>
</section>

<section class="dashboard-charts">
    <div class="dashboard-card dashboard-donut-card">
        <h3><?php echo __('Distribución de la primera respuesta'); ?></h3>
        <?php
        $donutParts = array(
            '1h' => array(__('Menos de 1 hora'), 'var(--ap-green)'),
            '8h' => array(__('1 a 8 horas'), 'var(--ap-blue)'),
            '24h' => array(__('8 a 24 horas'), 'var(--ap-orange)'),
            'more' => array(__('Más de 24 horas'), 'var(--ap-red)'),
            'none' => array(__('Sin respuesta aún'), '#d1d1d6'),
        );
        $donutTotal = array_sum($responseDistribution);
        ?>
        <div class="dashboard-donut">
            <svg viewBox="0 0 42 42" role="img" aria-label="<?php echo __('Distribución de la primera respuesta'); ?>">
                <circle cx="21" cy="21" r="15.915" fill="none" stroke="var(--ap-fill)" stroke-width="5"></circle>
                <?php
                $offset = 25;
                if ($donutTotal) foreach ($donutParts as $key => $part) {
                    $pct = 100 * $responseDistribution[$key] / $donutTotal;
                    if (!$pct) continue; ?>
                <circle cx="21" cy="21" r="15.915" fill="none" stroke="<?php echo $part[1]; ?>" stroke-width="5"
                    stroke-dasharray="<?php echo round($pct, 2).' '.round(100 - $pct, 2); ?>"
                    stroke-dashoffset="<?php echo round($offset, 2); ?>"><title><?php
                    echo Format::htmlchars($part[0]).': '.$responseDistribution[$key]; ?></title></circle>
                <?php $offset -= $pct; } ?>
            </svg>
            <div class="dashboard-donut-center"><strong><?php echo $donutTotal; ?></strong><span><?php echo __('tickets'); ?></span></div>
        </div>
        <ul class="dashboard-legend">
        <?php foreach ($donutParts as $key => $part) { ?>
            <li><i style="background:<?php echo $part[1]; ?>"></i><span><?php echo Format::htmlchars($part[0]); ?></span>
                <strong><?php echo $donutTotal ? round(100 * $responseDistribution[$key] / $donutTotal, 1) : 0; ?>%</strong></li>
        <?php } ?>
        </ul>
    </div>

    <div class="dashboard-card dashboard-agents-card">
        <h3><?php echo __('Rendimiento por agente'); ?></h3>
        <?php if (!$agentPerformance) { ?>
            <p class="dashboard-muted"><?php echo __('Ningún agente ha cerrado tickets en el período seleccionado.'); ?></p>
        <?php } else { ?>
        <ul class="dashboard-agents">
        <?php foreach ($agentPerformance as $agent) {
            $initials = '';
            foreach (preg_split('/\s+/', $agent['name']) as $w)
                if ($w !== '' && mb_strlen($initials) < 2) $initials .= mb_strtoupper(mb_substr($w, 0, 1)); ?>
            <li>
                <span class="dashboard-avatar"><?php echo Format::htmlchars($initials); ?>
                    <i class="<?php echo $agent['available'] ? 'on' : 'off'; ?>"></i></span>
                <div><strong><?php echo Format::htmlchars($agent['name']); ?></strong>
                    <small><?php echo sprintf(__('%d resueltos'), $agent['resolved']);
                    if ($agent['hours'] !== null) echo ' · '.sprintf(__('%s h promedio'), number_format($agent['hours'], 1)); ?></small></div>
                <span class="dashboard-badge neutral"><?php echo sprintf(__('%d abiertos'), $agent['open']); ?></span>
            </li>
        <?php } ?>
        </ul>
        <?php } ?>
    </div>

    <div class="dashboard-card dashboard-volume-card">
        <div class="dashboard-card-head">
            <h3><?php echo __('Volumen de tickets'); ?></h3>
            <ul class="dashboard-legend inline">
                <li><i style="background:var(--ap-blue)"></i><?php echo __('Creados'); ?></li>
                <li><i style="background:var(--ap-green)"></i><?php echo __('Cerrados'); ?></li>
            </ul>
        </div>
        <?php
        $monthNames = array('', __('Ene'), __('Feb'), __('Mar'), __('Abr'), __('May'), __('Jun'),
            __('Jul'), __('Ago'), __('Sep'), __('Oct'), __('Nov'), __('Dic'));
        $volMax = 1;
        foreach ($monthlyVolume as $m) $volMax = max($volMax, $m['created'], $m['closed']);
        ?>
        <div class="dashboard-columns" role="img" aria-label="<?php echo __('Tickets creados y cerrados por mes'); ?>">
        <?php foreach ($monthlyVolume as $m) { ?>
            <div class="dashboard-column" title="<?php echo $monthNames[$m['label']].': '.sprintf(__('%d creados, %d cerrados'), $m['created'], $m['closed']); ?>">
                <div class="dashboard-column-bars">
                    <span class="created" style="height:<?php echo round(100 * $m['created'] / $volMax); ?>%"></span>
                    <span class="closed" style="height:<?php echo round(100 * $m['closed'] / $volMax); ?>%"></span>
                </div>
                <small><?php echo $monthNames[$m['label']]; ?></small>
            </div>
        <?php } ?>
        </div>
    </div>

    <div class="dashboard-card dashboard-channels-card">
        <h3><?php echo __('Tickets por canal'); ?></h3>
        <?php
        $channelInfo = array(
            'Email' => array(__('Correo'), 'icon-envelope'),
            'Web' => array(__('Portal de clientes'), 'icon-globe'),
            'Phone' => array(__('Teléfono'), 'icon-phone'),
            'API' => array(__('API'), 'icon-cogs'),
            'Other' => array(__('Otro'), 'icon-comments'),
        );
        $channelMax = $channels ? max($channels) : 1;
        if (!$channels) { ?>
            <p class="dashboard-muted"><?php echo __('No hay tickets nuevos en el período seleccionado.'); ?></p>
        <?php } else { ?>
        <ul class="dashboard-bars">
        <?php foreach ($channels as $source => $total) {
            $info = $channelInfo[$source] ?? array($source, 'icon-comments'); ?>
            <li>
                <div class="dashboard-bar-label"><span><i class="<?php echo $info[1]; ?>"></i> <?php echo Format::htmlchars($info[0]); ?></span><strong><?php echo $total; ?></strong></div>
                <div class="dashboard-bar"><span style="width:<?php echo round(100 * $total / $channelMax); ?>%"></span></div>
            </li>
        <?php } ?>
        </ul>
        <?php } ?>
    </div>
</section>

<div class="dashboard-section-title"><div><h2><?php echo __('Actividad de tickets'); ?>&nbsp;<i class="help-tip icon-question-sign" href="#ticket_activity"></i></h2></div></div>
<?php if (count($plots['times']) > 1) { ?>
<div class="dashboard-card dashboard-chart">
    <div id="line-chart-here" style="height:300px"></div>
    <div id="line-chart-legend"></div>
</div>
<?php } else { ?>
<p class="dashboard-empty-chart"><?php echo __('La tendencia aparecerá cuando haya actividad en al menos dos días del período seleccionado.'); ?></p>
<?php } ?>

<div class="dashboard-card dashboard-stats-card">
<h2><?php echo __('Estadísticas'); ?>&nbsp;<i class="help-tip icon-question-sign" href="#statistics"></i></h2>
<p><?php echo __('Estadísticas de tickets por departamento, tema de ayuda y agente.');?></p>
<p class="dashboard-muted"><b><?php echo __('Rango: '); ?></b>
  <?php
  $range = array();
  foreach ($report->getDateRange() as $date)
  {
    $date = str_ireplace('FROM_UNIXTIME(', '',$date);
    $date = str_ireplace(')', '',$date);
    $date = new DateTime('@'.$date);
    $date->setTimeZone(new DateTimeZone($cfg->getTimezone()));
    $timezone = $date->format('e');
    $range[] = $date->format('F j, Y');
  }
  echo __($range[0] . ' - ' . $range[1] .  ' (' . Format::timezone($timezone) . ')');
?>

<ul class="clean tabs">
<?php
$first = true;
$groups = $report->enumTabularGroups();
foreach ($groups as $g=>$desc) { ?>
    <li class="<?php echo $first ? 'active' : ''; ?>"><a href="#<?php echo Format::slugify($g); ?>"
        ><?php echo Format::htmlchars($desc); ?></a></li>
<?php
    $first = false;
} ?>
</ul>

<?php
$first = true;
foreach ($groups as $g=>$desc) {
    $data = $report->getTabularData($g); ?>
    <div class="tab_content <?php echo (!$first) ? 'hidden' : ''; ?>" id="<?php echo Format::slugify($g); ?>">
    <div class="dashboard-stats-scroll"><table class="dashboard-stats table"><tbody><tr>
<?php
    foreach ($data['columns'] as $j=>$c) {
      ?>
        <th <?php if ($j === 0) echo 'width="30%" class="flush-left"'; ?>><?php echo Format::htmlchars($c);
        switch ($c) {
          case 'Opened':
            ?>
              <i class="help-tip icon-question-sign" href="#opened"></i>
            <?php
            break;
          case 'Assigned':
            ?>
              <i class="help-tip icon-question-sign" href="#assigned"></i>
            <?php
            break;
            case 'Overdue':
              ?>
                <i class="help-tip icon-question-sign" href="#overdue"></i>
              <?php
              break;
            case 'Closed':
              ?>
                <i class="help-tip icon-question-sign" href="#closed"></i>
              <?php
              break;
            case 'Reopened':
              ?>
                <i class="help-tip icon-question-sign" href="#reopened"></i>
              <?php
              break;
            case 'Deleted':
              ?>
                <i class="help-tip icon-question-sign" href="#deleted"></i>
              <?php
              break;
            case 'Service Time':
              ?>
                <i class="help-tip icon-question-sign" href="#service_time"></i>
              <?php
              break;
            case 'Response Time':
              ?>
                <i class="help-tip icon-question-sign" href="#response_time"></i>
              <?php
              break;
        }
        ?></th>
<?php
    } ?>
    </tr></tbody>
    <tbody>
<?php
    foreach ($data['data'] as $i=>$row) {
        echo '<tr>';
        foreach ($row as $j=>$td) {
            if ($j === 0) { ?>
                <th class="flush-left"><?php echo Format::htmlchars($td); ?></th>
<?php       }
            else { ?>
                <td><?php echo Format::htmlchars($td);
                if ($td) { // TODO Add head map
                }
                echo '</td>';
            }
        }
        echo '</tr>';
    }
    $first = false; ?>
    </tbody></table></div>
    <div style="margin-top: 5px"><button type="submit" class="link button" name="export"
        value="<?php echo Format::htmlchars($g); ?>">
        <i class="icon-download"></i>
        <?php echo __('Exportar'); ?></a></div>
    </div>
<?php
}
?>
</div>
</form>
<script>
    <?php if (count($plots['times']) > 1) { ?>
    $.drawPlots(<?php echo JsonDataEncoder::encode($plots); ?>);
    <?php } ?>
    // Set Selected Period For Dashboard Stats and Export
    <?php if ($report && $report->end) { ?>
        $("#basic_search select option").each(function(){
            // Remove default selection
            if ($(this)[0].selected)
                $(this).removeAttr('selected');
            // Set the selected period by the option's value (periods equal
            // option's values)
            if ($(this).val() == "<?php echo $report->end; ?>")
                $(this).attr("selected","selected");
        });
    <?php } ?>
</script>
