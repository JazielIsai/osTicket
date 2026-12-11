<?php

/** Current ticket workload and first response metrics for the staff dashboard. */
class DashboardMetrics {
    private $staff;
    private $departmentIds;

    function __construct($staff) {
        $this->staff = $staff;
        $this->departmentIds = array_map('intval', $staff->getDepts());
    }

    private function departmentFilter($alias='t') {
        if (!$this->departmentIds)
            return ' AND 1=0';
        $filter = ' AND '.$alias.'.dept_id IN ('.implode(',', $this->departmentIds).')';
        if ($this->staff->isAccessLimited()) {
            $assigned = array($alias.'.staff_id='.(int) $this->staff->getId());
            $teams = array_map('intval', $this->staff->getTeams());
            if ($teams)
                $assigned[] = $alias.'.team_id IN ('.implode(',', $teams).')';
            $filter .= ' AND ('.implode(' OR ', $assigned).')';
        }
        return $filter;
    }

    function getSummary($range) {
        list($start, $stop) = $range;
        $result = array('open' => 0, 'overdue' => 0,
            'unanswered' => 0, 'unassigned' => 0,
            'first_response_minutes' => null, 'responded' => 0);

        $query = 'SELECT COUNT(*) AS open_count, '
            .'COALESCE(SUM(t.isoverdue), 0) AS overdue_count, '
            .'COALESCE(SUM(t.isanswered=0), 0) AS unanswered_count, '
            .'COALESCE(SUM(t.staff_id=0 AND t.team_id=0), 0) AS unassigned_count '
            .'FROM '.TICKET_TABLE.' t '
            .'JOIN '.TICKET_STATUS_TABLE.' s ON s.id=t.status_id '
            .'WHERE s.state=\'open\''.$this->departmentFilter();
        if ($res = db_query($query)) {
            if ($row = db_fetch_array($res)) {
                $result['open'] = (int) $row['open_count'];
                $result['overdue'] = (int) $row['overdue_count'];
                $result['unanswered'] = (int) $row['unanswered_count'];
                $result['unassigned'] = (int) $row['unassigned_count'];
            }
        }

        // A first response is the first public reply from an agent, not a note.
        $query = 'SELECT COUNT(first_reply) AS responded, '
            .'AVG(TIMESTAMPDIFF(MINUTE, created, first_reply)) AS minutes '
            .'FROM (SELECT t.created, (SELECT MIN(e.created) '
            .'FROM '.THREAD_TABLE.' th '
            .'JOIN '.THREAD_ENTRY_TABLE.' e ON e.thread_id=th.id '
            .'WHERE th.object_type=\'T\' AND th.object_id=t.ticket_id '
            .'AND e.type=\'R\' AND e.staff_id>0) AS first_reply '
            .'FROM '.TICKET_TABLE.' t '
            .'WHERE t.created BETWEEN '.$start.' AND '.$stop
            .$this->departmentFilter().') responses';
        if ($res = db_query($query)) {
            if ($row = db_fetch_array($res)) {
                $result['responded'] = (int) $row['responded'];
                if ($row['minutes'] !== null)
                    $result['first_response_minutes'] = (float) $row['minutes'];
            }
        }
        return $result;
    }

    function getPriorityTickets($limit=8) {
        $limit = max(1, min(20, (int) $limit));
        $query = 'SELECT t.ticket_id, t.number, c.subject, d.name AS department, '
            .'t.isoverdue, t.isanswered, t.staff_id, t.team_id, '
            .'t.created, COALESCE(t.lastupdate, t.created) AS activity '
            .'FROM '.TICKET_TABLE.' t '
            .'JOIN '.TICKET_STATUS_TABLE.' s ON s.id=t.status_id '
            .'LEFT JOIN '.TICKET_CDATA_TABLE.' c ON c.ticket_id=t.ticket_id '
            .'LEFT JOIN '.DEPT_TABLE.' d ON d.id=t.dept_id '
            .'WHERE s.state=\'open\''.$this->departmentFilter()
            .' AND (t.isoverdue=1 OR t.isanswered=0 '
            .'OR (t.staff_id=0 AND t.team_id=0))'
            .' ORDER BY t.isoverdue DESC, t.isanswered ASC, '
            .'(t.staff_id=0 AND t.team_id=0) DESC, activity ASC '
            .'LIMIT '.$limit;
        $rows = array();
        if ($res = db_query($query)) {
            while ($row = db_fetch_array($res))
                $rows[] = $row;
        }
        return $rows;
    }

    function getResponseBacklog() {
        $waitingSince = 'COALESCE((SELECT MAX(th.lastmessage) '
            .'FROM '.THREAD_TABLE.' th WHERE th.object_type=\'T\' '
            .'AND th.object_id=t.ticket_id), t.created)';
        $query = 'SELECT COUNT(*) AS waiting, '
            .'COALESCE(SUM(TIMESTAMPDIFF(HOUR, '.$waitingSince.', UTC_TIMESTAMP()) >= 24), 0) AS older_24h, '
            .'AVG(TIMESTAMPDIFF(MINUTE, '.$waitingSince.', UTC_TIMESTAMP())) AS wait_minutes '
            .'FROM '.TICKET_TABLE.' t '
            .'JOIN '.TICKET_STATUS_TABLE.' s ON s.id=t.status_id '
            .'WHERE s.state=\'open\' AND t.isanswered=0'.$this->departmentFilter();
        $result = array('waiting' => 0, 'older_24h' => 0, 'wait_minutes' => null);
        if ($res = db_query($query)) {
            if ($row = db_fetch_array($res)) {
                $result['waiting'] = (int) $row['waiting'];
                $result['older_24h'] = (int) $row['older_24h'];
                if ($row['wait_minutes'] !== null)
                    $result['wait_minutes'] = (float) $row['wait_minutes'];
            }
        }
        return $result;
    }

    function getPeriodComparison($range) {
        list($start, $stop) = $range;
        $previousStart = 'DATE_SUB('.$start.', INTERVAL TIMESTAMPDIFF(SECOND, '
            .$start.', '.$stop.') SECOND)';
        $counts = array(
            'created' => array('current' => 0, 'previous' => 0),
            'closed' => array('current' => 0, 'previous' => 0),
            'overdue' => array('current' => 0, 'previous' => 0),
        );
        $query = 'SELECT e.name, '
            .'COUNT(DISTINCT CASE WHEN te.timestamp >= '.$start
            .' AND te.timestamp < '.$stop.' THEN te.thread_id END) AS current_count, '
            .'COUNT(DISTINCT CASE WHEN te.timestamp >= '.$previousStart
            .' AND te.timestamp < '.$start.' THEN te.thread_id END) AS previous_count '
            .'FROM '.THREAD_EVENT_TABLE.' te '
            .'JOIN '.EVENT_TABLE.' e ON e.id=te.event_id '
            .'JOIN '.THREAD_TABLE.' th ON th.id=te.thread_id AND th.object_type=\'T\' '
            .'JOIN '.TICKET_TABLE.' t ON t.ticket_id=th.object_id '
            .'WHERE te.thread_type=\'T\' AND te.annulled=0 '
            .'AND e.name IN (\'created\',\'closed\',\'overdue\') '
            .'AND te.timestamp >= '.$previousStart.' AND te.timestamp < '.$stop
            .$this->departmentFilter().' GROUP BY e.name';
        if ($res = db_query($query)) {
            while ($row = db_fetch_array($res)) {
                $counts[$row['name']] = array(
                    'current' => (int) $row['current_count'],
                    'previous' => (int) $row['previous_count']);
            }
        }
        return $counts;
    }

    function getWorkload($group) {
        $allowed = $this->departmentFilter();
        if ($group === 'staff') {
            $visibleDepts = $this->staff->getManagedDepartments();
            if ($this->staff->hasPerm(ReportModel::PERM_AGENTS))
                $visibleDepts = array_merge($visibleDepts, $this->departmentIds);
            $visibleDepts = array_map('intval', $visibleDepts);
            $scope = ' AND t.staff_id='.(int) $this->staff->getId();
            if ($visibleDepts)
                $scope = ' AND (t.staff_id='.(int) $this->staff->getId()
                    .' OR t.dept_id IN ('.implode(',', $visibleDepts).'))';
            $query = 'SELECT a.firstname, a.lastname, COUNT(*) AS total, '
                .'COALESCE(SUM(t.isoverdue), 0) AS overdue '
                .'FROM '.TICKET_TABLE.' t '
                .'JOIN '.TICKET_STATUS_TABLE.' s ON s.id=t.status_id '
                .'JOIN '.STAFF_TABLE.' a ON a.staff_id=t.staff_id '
                .'WHERE s.state=\'open\''.$allowed.$scope
                .' GROUP BY a.staff_id, a.firstname, a.lastname '
                .'ORDER BY total DESC, a.firstname, a.lastname LIMIT 10';
        } elseif ($group === 'department') {
            $query = 'SELECT d.name, COUNT(*) AS total, '
                .'COALESCE(SUM(t.isoverdue), 0) AS overdue '
                .'FROM '.TICKET_TABLE.' t '
                .'JOIN '.TICKET_STATUS_TABLE.' s ON s.id=t.status_id '
                .'JOIN '.DEPT_TABLE.' d ON d.id=t.dept_id '
                .'WHERE s.state=\'open\''.$allowed
                .' GROUP BY d.id, d.name ORDER BY total DESC, d.name LIMIT 10';
        } else {
            return array();
        }

        $rows = array();
        if ($res = db_query($query)) {
            while ($row = db_fetch_array($res)) {
                $rows[] = array(
                    'name' => isset($row['name']) ? $row['name']
                        : trim($row['firstname'].' '.$row['lastname']),
                    'total' => (int) $row['total'],
                    'overdue' => (int) $row['overdue']);
            }
        }
        return $rows;
    }

    /** First response time of tickets created in the range, in buckets. */
    function getResponseDistribution($range) {
        list($start, $stop) = $range;
        $buckets = array('1h' => 0, '8h' => 0, '24h' => 0, 'more' => 0, 'none' => 0);
        $query = 'SELECT CASE WHEN first_reply IS NULL THEN \'none\' '
            .'WHEN TIMESTAMPDIFF(MINUTE, created, first_reply) < 60 THEN \'1h\' '
            .'WHEN TIMESTAMPDIFF(MINUTE, created, first_reply) < 480 THEN \'8h\' '
            .'WHEN TIMESTAMPDIFF(MINUTE, created, first_reply) < 1440 THEN \'24h\' '
            .'ELSE \'more\' END AS bucket, COUNT(*) AS total '
            .'FROM (SELECT t.created, (SELECT MIN(e.created) '
            .'FROM '.THREAD_TABLE.' th '
            .'JOIN '.THREAD_ENTRY_TABLE.' e ON e.thread_id=th.id '
            .'WHERE th.object_type=\'T\' AND th.object_id=t.ticket_id '
            .'AND e.type=\'R\' AND e.staff_id>0) AS first_reply '
            .'FROM '.TICKET_TABLE.' t '
            .'WHERE t.created BETWEEN '.$start.' AND '.$stop
            .$this->departmentFilter().') responses GROUP BY bucket';
        if ($res = db_query($query))
            while ($row = db_fetch_array($res))
                $buckets[$row['bucket']] = (int) $row['total'];
        return $buckets;
    }

    /** Tickets created and closed per month over the last twelve months. */
    function getMonthlyVolume() {
        $months = array();
        $first = new DateTime('first day of this month');
        $first->modify('-11 months');
        for ($i = 0, $d = clone $first; $i < 12; $i++, $d->modify('+1 month'))
            $months[$d->format('Y-m')] = array('created' => 0, 'closed' => 0,
                'label' => $d->format('n'));
        $since = db_input($first->format('Y-m-01 00:00:00'));
        foreach (array('created' => 't.created', 'closed' => 't.closed') as $key => $col) {
            $query = 'SELECT DATE_FORMAT('.$col.', \'%Y-%m\') AS month, COUNT(*) AS total '
                .'FROM '.TICKET_TABLE.' t WHERE '.$col.' >= '.$since
                .$this->departmentFilter().' GROUP BY month';
            if ($res = db_query($query))
                while ($row = db_fetch_array($res))
                    if (isset($months[$row['month']]))
                        $months[$row['month']][$key] = (int) $row['total'];
        }
        return $months;
    }

    /** Source (channel) of tickets created in the range. */
    function getChannels($range) {
        list($start, $stop) = $range;
        $rows = array();
        $query = 'SELECT t.source, COUNT(*) AS total FROM '.TICKET_TABLE.' t '
            .'WHERE t.created BETWEEN '.$start.' AND '.$stop
            .$this->departmentFilter().' GROUP BY t.source ORDER BY total DESC';
        if ($res = db_query($query))
            while ($row = db_fetch_array($res))
                $rows[$row['source']] = (int) $row['total'];
        return $rows;
    }

    /** Tickets each agent closed in the range and their average resolution time. */
    function getAgentPerformance($range, $limit=6) {
        list($start, $stop) = $range;
        $rows = array();
        $query = 'SELECT a.staff_id, a.firstname, a.lastname, a.isactive, a.onvacation, '
            .'COUNT(*) AS resolved, '
            .'AVG(TIMESTAMPDIFF(MINUTE, t.created, t.closed)) AS minutes, '
            .'(SELECT COUNT(*) FROM '.TICKET_TABLE.' o '
            .'JOIN '.TICKET_STATUS_TABLE.' os ON os.id=o.status_id '
            .'WHERE os.state=\'open\' AND o.staff_id=a.staff_id) AS open_now '
            .'FROM '.TICKET_TABLE.' t '
            .'JOIN '.STAFF_TABLE.' a ON a.staff_id=t.staff_id '
            .'WHERE t.closed BETWEEN '.$start.' AND '.$stop
            .$this->departmentFilter()
            .' GROUP BY a.staff_id, a.firstname, a.lastname, a.isactive, a.onvacation '
            .'ORDER BY resolved DESC LIMIT '.(int) $limit;
        if ($res = db_query($query)) {
            while ($row = db_fetch_array($res)) {
                $rows[] = array(
                    'name' => trim($row['firstname'].' '.$row['lastname']),
                    'resolved' => (int) $row['resolved'],
                    'hours' => $row['minutes'] === null ? null : $row['minutes'] / 60,
                    'open' => (int) $row['open_now'],
                    'available' => $row['isactive'] && !$row['onvacation']);
            }
        }
        return $rows;
    }
}
