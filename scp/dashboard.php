<?php
/*********************************************************************
    dashboard.php

    Staff's Dashboard - basic stats...etc.

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2013 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
**********************************************************************/
require('staff.inc.php');

require_once INCLUDE_DIR . 'class.report.php';
require_once INCLUDE_DIR . 'class.export.php';

$start = isset($_POST['start']) && is_string($_POST['start'])
    ? $_POST['start'] : null;
$period = isset($_POST['period']) && is_string($_POST['period'])
    ? $_POST['period'] : 'now';
$report = new OverviewReport($start, $period);

if (isset($_POST['export'])) {
    $export = $_POST['export'];
    if (!is_string($export)
            || !array_key_exists($export, $report->enumTabularGroups())) {
        Http::response(400, __('Grupo de informe no válido'));
        exit;
    }

    $data = $report->getTabularData($export);
    $delimiter = ',';
    if (class_exists('NumberFormatter')) {
        $nf = NumberFormatter::create(Internationalization::getCurrentLocale(),
            NumberFormatter::DECIMAL);
        if ($nf->getSymbol(NumberFormatter::DECIMAL_SEPARATOR_SYMBOL) == ',')
            $delimiter = ';';
    }

    Http::download(sprintf('stats-%s-%s.csv',
        Format::slugify($export), date('Ymd')), 'text/csv');
    $output = fopen('php://output', 'w');
    fputs($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output,
        array_map(array('CsvExporter', 'escapeCell'), $data['columns']),
        $delimiter, '"', '');
    foreach ($data['data'] as $row)
        fputcsv($output,
            array_map(array('CsvExporter', 'escapeCell'), $row),
            $delimiter, '"', '');
    fclose($output);
    exit;
}

$plots = $report->getPlotData();
require_once INCLUDE_DIR . 'class.dashboardmetrics.php';
$metrics = new DashboardMetrics($thisstaff);
$summary = $metrics->getSummary($report->getDateRange());
$priorityTickets = $metrics->getPriorityTickets();
$responseBacklog = $metrics->getResponseBacklog();
$periodComparison = $metrics->getPeriodComparison($report->getDateRange());
$departmentWorkload = $metrics->getWorkload('department');
$agentWorkload = $metrics->getWorkload('staff');
$responseDistribution = $metrics->getResponseDistribution($report->getDateRange());
$monthlyVolume = $metrics->getMonthlyVolume();
$channels = $metrics->getChannels($report->getDateRange());
$agentPerformance = $metrics->getAgentPerformance($report->getDateRange());

$nav->setTabActive('dashboard');
$ost->addExtraHeader('<meta name="tip-namespace" content="dashboard.dashboard" />',
    "$('#content').data('tipNamespace', 'dashboard.dashboard');");

require(STAFFINC_DIR.'header.inc.php');
require_once(STAFFINC_DIR.'dashboard.inc.php');
include(STAFFINC_DIR.'footer.inc.php');
