<?php
/**
 * Fill the local stack with demo tickets so the dashboard charts have data.
 * Development only. Run inside the app container:
 *   php docker/seed-demo-tickets.php            (preview)
 *   php docker/seed-demo-tickets.php --apply    (create 60 tickets)
 *   php docker/seed-demo-tickets.php --apply --count=2000
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__).'/main.inc.php';
require_once INCLUDE_DIR.'class.ticket.php';

$apply = in_array('--apply', $argv, true);
$count = 60;
foreach ($argv as $arg)
    if (preg_match('/^--count=(\d+)$/', $arg, $m))
        $count = max(1, min(20000, (int) $m[1]));
mt_srand(in_array('--apply', $argv, true) ? (int) (microtime(true) * 1000) : 42);

$people = array('Ana López', 'Carlos Ruiz', 'María Pérez', 'Jorge Díaz', 'Lucía Torres',
    'Pedro Gómez', 'Sofía Herrera', 'Diego Morales', 'Valeria Castro', 'Andrés Rojas');
$subjects = array('No puedo iniciar sesión', 'Error al pagar en el checkout',
    'La app móvil se cierra', 'Solicitud de modo oscuro', 'No llegan las notificaciones',
    'Duda con mi factura', 'Tiempo de espera en la base de datos', 'Cambiar mi correo',
    'El reporte mensual sale vacío', 'Problema con la exportación a CSV');
$sources = array('Web' => 40, 'Email' => 35, 'Phone' => 15, 'API' => 5, 'Other' => 5);

function pick_weighted($weights) {
    $r = mt_rand(1, array_sum($weights));
    foreach ($weights as $k => $w)
        if (($r -= $w) <= 0) return $k;
    return key($weights);
}

$staff = array();
$res = db_query('SELECT staff_id FROM '.STAFF_TABLE.' WHERE isactive=1');
while ($res && ($row = db_fetch_row($res)))
    $staff[] = (int) $row[0];
$topicId = (int) db_result(db_query('SELECT topic_id FROM '.TOPIC_TABLE.' WHERE isactive=1 ORDER BY topic_id LIMIT 1'));
$emailId = (int) $cfg->getDefaultEmailId();
$closedStatus = db_result(db_query('SELECT id FROM '.TICKET_STATUS_TABLE.' WHERE state=\'closed\' ORDER BY id LIMIT 1'));

if (!$apply) {
    printf("Se crearían %d tickets de prueba repartidos en 12 meses (%d agentes activos).\n",
        $count, count($staff));
    echo "Ejecuta con --apply para crearlos.\n";
    exit;
}

$created = 0;
for ($i = 0; $i < $count; $i++) {
    $name = $people[mt_rand(0, count($people) - 1)];
    $source = pick_weighted($sources);
    $errors = array();
    $ticket = Ticket::create(array(
        'name' => $name,
        'email' => 'demo'.mt_rand(1, 40).'@example.com',
        'subject' => $subjects[mt_rand(0, count($subjects) - 1)],
        'message' => 'Ticket de prueba generado para el tablero.',
        'source' => $source,
        'topicId' => $topicId,
        'emailId' => $emailId,
    ), $errors, 'API', false, false);
    if (!$ticket) {
        fwrite(STDERR, 'No se pudo crear: '.json_encode($errors)."\n");
        continue;
    }

    $id = (int) $ticket->getId();
    $daysAgo = mt_rand(0, 360);
    $createdAt = time() - $daysAgo * 86400 - mt_rand(0, 86400);
    $agent = $staff ? $staff[mt_rand(0, count($staff) - 1)] : 0;
    $sql = array('created='.db_input(date('Y-m-d H:i:s', $createdAt)), 'source='.db_input($source));

    // Most tickets get a first public reply after a realistic delay.
    if ($agent && mt_rand(1, 100) <= 85) {
        $delay = pick_weighted(array(30 => 38, 240 => 23, 900 => 31, 2400 => 8)) * (0.5 + mt_rand(0, 100) / 100);
        $replyAt = date('Y-m-d H:i:s', $createdAt + (int) ($delay * 60));
        db_query('INSERT INTO '.THREAD_ENTRY_TABLE.' SET thread_id='.(int) $ticket->getThreadId()
            .", staff_id=$agent, type='R', poster='Agente', title='', format='text', "
            ."body='Gracias, ya lo estamos revisando.', created=".db_input($replyAt).', updated=NOW()');
        $sql[] = "staff_id=$agent";
        $sql[] = 'isanswered=1';
        // Older tickets are usually closed.
        if ($closedStatus && ($daysAgo > 7 ? mt_rand(1, 100) <= 85 : mt_rand(1, 100) <= 30)) {
            $closedAt = min(time(), $createdAt + (int) ($delay * 60) + mt_rand(1, 72) * 3600);
            $sql[] = 'status_id='.(int) $closedStatus;
            $sql[] = 'closed='.db_input(date('Y-m-d H:i:s', $closedAt));
            $sql[] = 'isoverdue=0';
        }
    }
    db_query('UPDATE '.TICKET_TABLE.' SET '.implode(', ', $sql).' WHERE ticket_id='.$id);
    db_query('UPDATE '.THREAD_ENTRY_TABLE.' e JOIN '.THREAD_TABLE.' th ON th.id=e.thread_id '
        .'SET e.created='.db_input(date('Y-m-d H:i:s', $createdAt))
        .' WHERE th.id='.(int) $ticket->getThreadId().' AND e.type=\'M\'');
    $created++;
}
printf("Creados %d tickets de prueba.\n", $created);
