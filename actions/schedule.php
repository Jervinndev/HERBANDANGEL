<?php
// Handles appointment actions; role permissions and branch scope are checked here and by the router.
$modulePermissions = ['appointment_create' => 'schedule', 'appointment_status' => 'schedule', 'appointment_delete' => 'schedule'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);
switch ($action) {
        case 'appointment_create':
            if (!can_manage()) throw new RuntimeException('Only managers can create appointments.');
            $branch = require_branch_match(post_int('branch_id', 1));
            $customer = post_int('customer_id', 1);
            $motorcycle = post_int('motorcycle_id', 1);
            $scheduled = strtotime(post_string('scheduled_at', 30));
            if ($scheduled === false || $scheduled < time()) throw new InvalidArgumentException('Appointment must be in the future.');
            $mechanic = filter_var($_POST['mechanic_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
            $duration = post_int('duration_minutes', 15);
            $notes = post_string('notes', 255, false);
            $branchCheck = $pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');
            $branchCheck->execute([$branch]);
            if (!$branchCheck->fetchColumn()) throw new InvalidArgumentException('Choose an active branch.');
            $motorcycleCheck = $pdo->prepare('SELECT id FROM motorcycles WHERE id=? AND customer_id=?');
            $motorcycleCheck->execute([$motorcycle, $customer]);
            if (!$motorcycleCheck->fetchColumn()) throw new InvalidArgumentException('The motorcycle must belong to the selected customer.');
            if ($mechanic) {
                $check = $pdo->prepare("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.branch_id=? AND u.is_active=1 AND r.role_key='mechanic'");
                $check->execute([$mechanic, $branch]);
                if (!$check->fetchColumn()) throw new InvalidArgumentException('Selected mechanic is not available at this branch.');
            }
            if ($mechanic) {
                $check = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE mechanic_id=? AND status IN ('Scheduled','Confirmed') AND scheduled_at < DATE_ADD(?,INTERVAL ? MINUTE) AND DATE_ADD(scheduled_at,INTERVAL duration_minutes MINUTE) > ?");
                $date = date('Y-m-d H:i:s', $scheduled);
                $check->execute([$mechanic, $date, $duration, $date]);
                if ((int)$check->fetchColumn() > 0) throw new RuntimeException('The mechanic already has an appointment at that time.');
            }
            $pdo->prepare('INSERT INTO appointments (branch_id,customer_id,motorcycle_id,mechanic_id,scheduled_at,duration_minutes,notes) VALUES (?,?,?,?,?,?,?)')
                ->execute([$branch, $customer, $motorcycle, $mechanic, date('Y-m-d H:i:s', $scheduled), $duration, $notes ?: null]);
            log_activity($pdo, 'appointment_created', 'appointment', (string)$pdo->lastInsertId());
            flash('success', 'Appointment scheduled.');
            break;
        case 'appointment_status':
            $id = post_int('appointment_id', 1);
            $status = post_string('status', 20);
            if (!in_array($status, ['Scheduled', 'Confirmed', 'Completed', 'Cancelled', 'No Show'], true)) throw new InvalidArgumentException('Invalid appointment status.');
            $stmt = $pdo->prepare('SELECT branch_id FROM appointments WHERE id=?');
            $stmt->execute([$id]);
            $appointment = $stmt->fetch();
            if (!$appointment) throw new RuntimeException('Appointment not found.');
            if (!is_owner() && (int)$appointment['branch_id'] !== (int)$user['branch_id']) throw new RuntimeException('This appointment is outside your branch.');
            $pdo->prepare('UPDATE appointments SET status=? WHERE id=?')->execute([$status, $id]);
            log_activity($pdo, 'appointment_status_updated', 'appointment', (string)$id, $status);
            flash('success', 'Appointment status updated.');
            break;
        case 'appointment_delete':
            if (!can_manage()) throw new RuntimeException('Only managers may delete appointments.');
            $id = post_int('appointment_id', 1);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT branch_id,status,scheduled_at,job_order_id FROM appointments WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $appointment = $stmt->fetch();
            if (!$appointment) throw new RuntimeException('Appointment not found.');
            if (!is_owner() && (int)$appointment['branch_id'] !== (int)$user['branch_id']) {
                throw new RuntimeException('This appointment is outside your branch.');
            }
            if (!in_array($appointment['status'], ['Scheduled', 'Confirmed'], true)
                || strtotime($appointment['scheduled_at']) < time()
                || $appointment['job_order_id'] !== null) {
                throw new RuntimeException('Only future appointments without a linked job can be deleted. Keep completed or historical records.');
            }
            $pdo->prepare('DELETE FROM appointments WHERE id=?')->execute([$id]);
            $pdo->commit();
            log_activity($pdo, 'appointment_deleted', 'appointment', (string)$id);
            flash('success', 'Unused future appointment deleted.');
            break;
}
