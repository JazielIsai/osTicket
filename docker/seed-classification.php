<?php
/**
 * Seed a small, editable routing baseline for the local osTicket stack.
 * Run with `php docker/seed-classification.php` to preview, then `--apply`.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__).'/main.inc.php';
require_once INCLUDE_DIR.'class.sla.php';
require_once INCLUDE_DIR.'class.topic.php';
require_once INCLUDE_DIR.'class.filter.php';

$apply = in_array('--apply', $argv, true);
$definitions = array(
    'sla' => array(
        'Acceso urgente (4 h)' => 4,
        'Incidencia (8 h)' => 8,
        'Consulta general (24 h)' => 24,
    ),
    'filters' => array(
        array('name' => 'Acceso: soporte urgente', 'topic' => 'Access Issue',
            'department' => 'Support', 'priority' => 'high', 'sla' => 'Acceso urgente (4 h)', 'order' => 10),
        array('name' => 'Problemas: mantenimiento', 'topic' => 'Report a Problem',
            'department' => 'Maintenance', 'priority' => 'high', 'sla' => 'Incidencia (8 h)', 'order' => 20),
        array('name' => 'Consultas generales', 'topic' => 'General Inquiry',
            'department' => 'Support', 'priority' => 'normal', 'sla' => 'Consulta general (24 h)', 'order' => 30),
        array('name' => 'Comentarios', 'topic' => 'Feedback',
            'department' => 'Support', 'priority' => 'normal', 'sla' => 'Consulta general (24 h)', 'order' => 40),
        array('name' => 'Correo de soporte (respaldo)', 'email' => 'support@example.com',
            'department' => 'Support', 'priority' => 'normal', 'sla' => 'Consulta general (24 h)', 'order' => 90),
    ),
);

function seed_lookup($table, $idColumn, $nameColumn, $name) {
    $res = db_query('SELECT '.$idColumn.' FROM '.$table.' WHERE '.$nameColumn.'='.db_input($name).' LIMIT 1');
    if (!$res || !($row = db_fetch_row($res)))
        throw new RuntimeException('No existe: '.$name);
    return (int) $row[0];
}

function seed_action($filter, $type, $configuration, $sort) {
    $action = new FilterAction(array(
        'filter_id' => $filter->getId(), 'type' => $type, 'sort' => $sort,
        'configuration' => JsonDataEncoder::encode($configuration),
    ));
    if (!$action->save())
        throw new RuntimeException('No se pudo guardar la acción '.$type);
}

try {
    // Validate dependencies before writing anything.
    foreach ($definitions['filters'] as &$definition) {
        $definition['department_id'] = seed_lookup(DEPT_TABLE, 'id', 'name', $definition['department']);
        $definition['priority_id'] = seed_lookup(PRIORITY_TABLE, 'priority_id', 'priority', $definition['priority']);
        if (isset($definition['topic']))
            $definition['topic_id'] = seed_lookup(TOPIC_TABLE, 'topic_id', 'topic', $definition['topic']);
        if (isset($definition['email']))
            $definition['email_id'] = seed_lookup(EMAIL_TABLE, 'email_id', 'email', $definition['email']);
    }
    unset($definition);

    echo $apply ? "Aplicando clasificación local:\n" : "Vista previa de clasificación local:\n";
    foreach ($definitions['sla'] as $name => $hours)
        echo "  SLA: $name ($hours horas, 24/7)\n";
    foreach ($definitions['filters'] as $definition)
        echo '  Filtro: '.$definition['name'].' → '.$definition['department']
            .', '.$definition['priority'].', '.$definition['sla']."\n";

    if (!$apply) {
        echo "No se cambió la base de datos. Ejecuta con --apply para crear las reglas.\n";
        exit(0);
    }

    db_query('START TRANSACTION');
    foreach ($definitions['sla'] as $name => $hours) {
        if (SLA::getIdByName($name))
            continue;
        $errors = array();
        $sla = SLA::create();
        if (!$sla->update(array(
            'name' => $name, 'grace_period' => $hours, 'schedule_id' => 2,
            'isactive' => 1, 'enable_priority_escalation' => 0,
            'notes' => 'Configuración inicial editable del proyecto.',
        ), $errors))
            throw new RuntimeException('SLA '.$name.': '.json_encode($errors));
    }

    foreach ($definitions['filters'] as $definition) {
        if (Filter::getByName($definition['name']))
            continue;
        $slaId = SLA::getIdByName($definition['sla']);
        if (!$slaId)
            throw new RuntimeException('Falta SLA: '.$definition['sla']);
        $filter = new Filter(array(
            'name' => $definition['name'], 'notes' => 'Regla inicial editable del proyecto.',
            'target' => isset($definition['email']) ? 'Email' : 'Any',
            'email_id' => $definition['email_id'] ?? 0,
            'isactive' => 1, 'execorder' => $definition['order'],
            'match_all_rules' => 1, 'stop_onmatch' => 1,
        ));
        if (!$filter->save())
            throw new RuntimeException('No se pudo crear el filtro '.$definition['name']);
        if (isset($definition['topic'])) {
            if (!$filter->addRule('topicId', 'equal', (string) $definition['topic_id']))
                throw new RuntimeException('No se pudo crear la regla '.$definition['name']);
        } else {
            // The Email target and email_id restrict this fallback to the test mailbox.
            if (!$filter->addRule('email', 'match', '/.+@.+/'))
                throw new RuntimeException('No se pudo crear la regla '.$definition['name']);
        }
        seed_action($filter, 'dept', array('dept_id' => $definition['department_id']), 1);
        seed_action($filter, 'pri', array('priority' => $definition['priority_id']), 2);
        seed_action($filter, 'sla', array('sla_id' => $slaId), 3);
    }
    db_query('COMMIT');
    echo "Reglas verificadas o creadas. Puedes editarlas en Admin Panel > Manage > Ticket Filters y SLA Plans.\n";
} catch (Throwable $e) {
    if ($apply)
        db_query('ROLLBACK');
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}
