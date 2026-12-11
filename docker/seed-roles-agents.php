<?php
/**
 * Create test roles and one test agent per role in the local stack.
 * Development only. Safe to re-run (existing roles/agents are updated).
 * Run inside the app container:
 *   php docker/seed-roles-agents.php            (preview)
 *   php docker/seed-roles-agents.php --apply
 *
 * Every test agent signs in with the password below (local stack only).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

const TEST_AGENT_PASSWORD = 'Prueba1234!';

require dirname(__DIR__).'/main.inc.php';
require_once INCLUDE_DIR.'class.staff.php';
require_once INCLUDE_DIR.'class.role.php';

$apply = in_array('--apply', $argv, true);

$ticketAll = array('ticket.assign', 'ticket.close', 'ticket.create', 'ticket.delete',
    'ticket.edit', 'thread.edit', 'ticket.link', 'ticket.markanswered', 'ticket.merge',
    'ticket.reply', 'ticket.refer', 'ticket.release', 'ticket.transfer');
$taskAll = array('task.assign', 'task.close', 'task.create', 'task.delete', 'task.edit',
    'task.reply', 'task.transfer');

$roles = array(
    'Supervisor' => array(
        'notes' => 'Supervisa la cola: asigna, transfiere, fusiona y cierra. Sin borrar tickets.',
        'perms' => array_merge(array_diff($ticketAll, array('ticket.delete')),
            array_diff($taskAll, array('task.delete')), array('canned.manage')),
    ),
    'Agente de soporte' => array(
        'notes' => 'Primer nivel: responde, crea y cierra sus tickets.',
        'perms' => array('ticket.create', 'ticket.reply', 'ticket.close', 'ticket.markanswered',
            'ticket.link', 'task.create', 'task.reply', 'task.close'),
    ),
    'Agente junior' => array(
        'notes' => 'En formación: responde y deja notas, sin cerrar ni reasignar.',
        'perms' => array('ticket.reply', 'task.reply'),
    ),
    'Facturación' => array(
        'notes' => 'Atiende cobros: responde, transfiere a Soporte y cierra.',
        'perms' => array('ticket.create', 'ticket.reply', 'ticket.close', 'ticket.transfer',
            'ticket.markanswered'),
    ),
    'Auditor (solo lectura)' => array(
        'notes' => 'Puede ver tickets y tareas para auditoría, sin modificarlos.',
        'perms' => array(),
    ),
);

$depts = array();
foreach (Dept::objects()->values_flat('id', 'name') as $row)
    $depts[$row[1]] = (int) $row[0];
$support = $depts['Support'] ?? reset($depts);
$sales = $depts['Sales'] ?? $support;

// username => [first, last, role, dept, staff-level perms]
$agents = array(
    'supervisor' => array('Laura', 'Méndez', 'Supervisor', $support,
        array('user.create', 'user.edit', 'user.manage', 'org.create', 'org.edit', 'faq.manage',
            'stats.agents', 'emails.banlist', 'search.all', 'visibility.agents', 'visibility.departments')),
    'agente1' => array('Miguel', 'Ortega', 'Agente de soporte', $support,
        array('user.create', 'user.edit', 'org.create')),
    'agente2' => array('Paula', 'Navarro', 'Agente de soporte', $support,
        array('user.create', 'user.edit')),
    'junior' => array('Tomás', 'Vega', 'Agente junior', $support, array()),
    'facturacion' => array('Elena', 'Ríos', 'Facturación', $sales, array('user.edit')),
    'auditor' => array('Raúl', 'Campos', 'Auditor (solo lectura)', $support,
        array('stats.agents', 'search.all')),
);

printf("%s %d roles and %d agents\n", $apply ? 'Creating' : 'Would create',
    count($roles), count($agents));
if (!$apply) {
    foreach ($agents as $u => $a)
        printf("  %-12s %s %s  [%s]\n", $u, $a[0], $a[1], $a[2]);
    echo "Re-run with --apply.\n";
    exit;
}

$roleIds = array();
foreach ($roles as $name => $def) {
    $role = Role::lookup(array('name' => $name)) ?: Role::create(array('name' => $name));
    $role->flags = Role::FLAG_ENABLED;
    $role->notes = $def['notes'];
    $role->updatePerms($def['perms']);
    $role->updated = SqlFunction::NOW();
    $role->save();
    $roleIds[$name] = $role->getId();
    printf("  role  #%d %s\n", $role->getId(), $name);
}

foreach ($agents as $username => $a) {
    list($first, $last, $roleName, $dept, $perms) = $a;
    $staff = Staff::lookup(array('username' => $username)) ?: Staff::create(array(
        'username' => $username,
        'timezone' => 'America/Mexico_City',
        'lang' => 'es_MX',
        'max_page_size' => 25,
    ));
    $staff->firstname = $first;
    $staff->lastname = $last;
    $staff->email = $username.'@example.com';
    $staff->dept_id = $dept;
    $staff->role_id = $roleIds[$roleName];
    $staff->isactive = 1;
    $staff->isadmin = 0;
    $staff->isvisible = 1;
    $staff->onvacation = 0;
    $staff->change_passwd = 0;
    $staff->passwd = Passwd::hash(TEST_AGENT_PASSWORD);
    $staff->updatePerms($perms);
    $staff->updated = SqlFunction::NOW();
    $staff->save();
    printf("  agent #%d %-12s %s %s  [%s]\n", $staff->getId(), $username, $first, $last, $roleName);
}
echo "Done. Agents sign in with the password in TEST_AGENT_PASSWORD.\n";
