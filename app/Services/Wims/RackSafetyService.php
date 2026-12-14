<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class RackSafetyService
{
    private const SEVERITIES = ['Critical', 'High', 'Medium', 'Low'];

    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public static function severities(): array
    {
        return self::SEVERITIES;
    }

    public function createTemplate(array $data, TenantContext $ctx): int
    {
        $code = trim((string) ($data['code'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new DomainException('Template code and name are required.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('wims_inspection_templates')->insert([
            'company_id'     => $ctx->companyId,
            'code'           => $code,
            'name'           => $name,
            'frequency_days' => max(1, (int) ($data['frequency_days'] ?? 30)),
            'description'    => $data['description'] ?? null,
            'is_active'      => 1,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $templateId = (int) $this->db->insertID();

        $questions = $data['questions'] ?? [];
        $order     = 1;
        foreach ($questions as $q) {
            $text = trim((string) ($q['question_text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $this->db->table('wims_inspection_questions')->insert([
                'company_id'             => $ctx->companyId,
                'template_id'            => $templateId,
                'question_order'         => $order++,
                'question_text'          => $text,
                'response_type'          => (string) ($q['response_type'] ?? 'pass_fail_na'),
                'default_severity'       => in_array($q['default_severity'] ?? 'Medium', self::SEVERITIES, true) ? $q['default_severity'] : 'Medium',
                'requires_photo_on_fail' => !empty($q['requires_photo_on_fail']) ? 1 : 0,
                'is_required'            => !empty($q['is_required']) ? 1 : 0,
                'created_at'             => $now,
            ]);
        }

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_CREATE, 'inspection_template', (string) $templateId, null, ['code' => $code, 'name' => $name], $ctx->ipAddress, $ctx->requestId);
        $this->db->transComplete();

        return $templateId;
    }

    public function scheduleInspection(array $data, TenantContext $ctx): int
    {
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $rackId      = (int) ($data['rack_id'] ?? 0);
        $templateId  = !empty($data['template_id']) ? (int) $data['template_id'] : null;
        if ($warehouseId <= 0 || $rackId <= 0) {
            throw new DomainException('warehouse_id and rack_id are required.');
        }

        $scheduledDate = (string) ($data['scheduled_date'] ?? gmdate('Y-m-d'));
        $dueDate       = (string) ($data['due_date'] ?? gmdate('Y-m-d', strtotime($scheduledDate . ' +7 days')));
        $now           = gmdate('Y-m-d H:i:s');

        $this->db->table('wims_rack_inspections')->insert([
            'company_id'        => $ctx->companyId,
            'warehouse_id'      => $warehouseId,
            'rack_id'           => $rackId,
            'position_id'       => !empty($data['position_id']) ? (int) $data['position_id'] : null,
            'template_id'       => $templateId,
            'inspection_date'   => $scheduledDate,
            'scheduled_date'    => $scheduledDate,
            'due_date'          => $dueDate,
            'assigned_to'       => !empty($data['assigned_to']) ? (int) $data['assigned_to'] : null,
            'severity'          => 'Low',
            'finding_title'     => trim((string) ($data['finding_title'] ?? 'Scheduled Rack Inspection')),
            'inspection_status' => 'scheduled',
            'blocks_location'   => 0,
            'sync_status'       => 'synced',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function markOverdueInspections(int $companyId): int
    {
        $today = gmdate('Y-m-d');
        $this->db->table('wims_rack_inspections')
            ->where('company_id', $companyId)
            ->whereIn('inspection_status', ['scheduled', 'in_progress'])
            ->where('due_date <', $today)
            ->update(['inspection_status' => 'overdue', 'updated_at' => gmdate('Y-m-d H:i:s')]);

        return $this->db->affectedRows();
    }

    public function ensureRackQrToken(int $rackId, int $companyId): string
    {
        $rack = $this->db->table('wims_racks')->where('company_id', $companyId)->where('id', $rackId)->get()->getRowArray();
        if (!$rack) {
            throw new DomainException('Rack not found.');
        }
        $token = trim((string) ($rack['qr_token'] ?? ''));
        if ($token === '') {
            $token = 'RK-' . bin2hex(random_bytes(16));
            $this->db->table('wims_racks')->where('id', $rackId)->update(['qr_token' => $token]);
        }
        return $token;
    }

    public function resolveQrToken(string $token, int $companyId): array
    {
        $t = trim($token);
        if ($t === '') {
            throw new DomainException('QR token is required.');
        }

        $rack = $this->db->table('wims_racks')
            ->where('company_id', $companyId)
            ->where('qr_token', $t)
            ->get()
            ->getRowArray();

        $position = null;
        if (!$rack) {
            $position = $this->db->table('wims_positions')
                ->where('company_id', $companyId)
                ->where('qr_token', $t)
                ->get()
                ->getRowArray();
            if ($position) {
                $rack = $this->db->table('wims_racks')->where('id', (int) $position['rack_id'])->get()->getRowArray();
            }
        }

        if (!$rack) {
            throw new DomainException('Invalid or unknown rack/position QR token.');
        }

        $rackId = (int) $rack['id'];
        return [
            'rack'               => $rack,
            'position'           => $position,
            'open_actions'       => $this->db->table('wims_corrective_actions')->where('company_id', $companyId)->where('rack_id', $rackId)->whereIn('status', ['open', 'in_progress'])->get()->getResultArray(),
            'recent_inspections' => $this->db->table('wims_rack_inspections')->where('company_id', $companyId)->where('rack_id', $rackId)->orderBy('id', 'DESC')->limit(10)->get()->getResultArray(),
            'status_history'     => $this->db->table('wims_rack_status_history')->where('company_id', $companyId)->where('rack_id', $rackId)->orderBy('id', 'DESC')->limit(15)->get()->getResultArray(),
        ];
    }

    public function submitInspection(array $payload, TenantContext $ctx): array
    {
        $clientSubId = trim((string) ($payload['client_submission_id'] ?? ''));
        if ($clientSubId !== '') {
            $existing = $this->db->table('wims_rack_inspections')
                ->where('company_id', $ctx->companyId)
                ->where('client_submission_id', $clientSubId)
                ->get()
                ->getRowArray();
            if ($existing) {
                return ['duplicate' => true, 'inspection' => $existing];
            }
        }

        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $rackId      = (int) ($payload['rack_id'] ?? 0);
        $positionId  = !empty($payload['position_id']) ? (int) $payload['position_id'] : null;
        if ($warehouseId <= 0 || $rackId <= 0) {
            throw new DomainException('warehouse_id and rack_id are required.');
        }

        $severity = in_array($payload['severity'] ?? 'Low', self::SEVERITIES, true) ? (string) $payload['severity'] : 'Low';
        $responses = $payload['responses'] ?? [];
        foreach ($responses as $resp) {
            if (!empty($resp['is_finding']) && ($resp['severity'] ?? '') === 'Critical') {
                $severity = 'Critical';
            }
        }

        $isCritical = $severity === 'Critical';
        $now        = gmdate('Y-m-d H:i:s');
        $today      = gmdate('Y-m-d');

        $this->db->transStart();
        $this->db->table('wims_rack_inspections')->insert([
            'company_id'           => $ctx->companyId,
            'warehouse_id'         => $warehouseId,
            'rack_id'              => $rackId,
            'position_id'          => $positionId,
            'template_id'          => !empty($payload['template_id']) ? (int) $payload['template_id'] : null,
            'inspection_date'      => (string) ($payload['inspection_date'] ?? $today),
            'inspector_id'         => $ctx->userId,
            'inspector_name'       => (string) ($payload['inspector_name'] ?? 'Inspector #' . $ctx->userId),
            'severity'             => $severity,
            'finding_title'        => trim((string) ($payload['finding_title'] ?? 'Rack Inspection')),
            'finding_details'      => $payload['finding_details'] ?? null,
            'photo_path'           => $payload['photo_path'] ?? null,
            'inspection_status'    => $isCritical ? 'Open' : 'completed',
            'blocks_location'      => $isCritical ? 1 : 0,
            'client_submission_id' => $clientSubId !== '' ? $clientSubId : null,
            'sync_status'          => 'synced',
            'completed_at'         => $now,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $inspectionId = (int) $this->db->insertID();

        foreach ($responses as $resp) {
            $this->db->table('wims_inspection_responses')->insert([
                'company_id'    => $ctx->companyId,
                'inspection_id' => $inspectionId,
                'question_id'   => (int) ($resp['question_id'] ?? 0),
                'answer_value'  => (string) ($resp['answer_value'] ?? 'pass'),
                'is_finding'    => !empty($resp['is_finding']) ? 1 : 0,
                'severity'      => (string) ($resp['severity'] ?? 'Low'),
                'notes'         => $resp['notes'] ?? null,
                'photo_path'    => $resp['photo_path'] ?? null,
                'created_at'    => $now,
            ]);
        }

        if ($isCritical) {
            $this->applySafetyBlock($ctx->companyId, $warehouseId, $rackId, $positionId, 'Critical inspection finding', 'inspection', $inspectionId, $ctx->userId);
            $this->createCorrectiveAction($ctx->companyId, $warehouseId, $rackId, $positionId, 'inspection', $inspectionId, (string) ($payload['finding_title'] ?? 'Critical inspection finding'), 'Critical', !empty($payload['owner_user_id']) ? (int) $payload['owner_user_id'] : $ctx->userId, $ctx);
        } else {
            $this->db->table('wims_racks')->where('id', $rackId)->update([
                'last_inspection_date' => $today,
                'next_inspection_date' => gmdate('Y-m-d', strtotime($today . ' +30 days')),
            ]);
        }

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_CREATE, 'rack_inspection', (string) $inspectionId, null, ['severity' => $severity, 'blocked' => $isCritical], $ctx->ipAddress, $ctx->requestId);
        $this->db->transComplete();

        return [
            'duplicate'  => false,
            'inspection' => $this->db->table('wims_rack_inspections')->where('id', $inspectionId)->get()->getRowArray(),
        ];
    }

    public function reportDamage(array $payload, TenantContext $ctx): array
    {
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $rackId      = (int) ($payload['rack_id'] ?? 0);
        $positionId  = !empty($payload['position_id']) ? (int) $payload['position_id'] : null;
        $severity    = in_array($payload['severity'] ?? 'Medium', self::SEVERITIES, true) ? (string) $payload['severity'] : 'Medium';
        $desc        = trim((string) ($payload['description'] ?? ''));

        if ($warehouseId <= 0 || $rackId <= 0 || $desc === '') {
            throw new DomainException('warehouse_id, rack_id, and description are required.');
        }

        $now        = gmdate('Y-m-d H:i:s');
        $isCritical = $severity === 'Critical';
        $photos     = $payload['photo_paths'] ?? [];

        $this->db->transStart();
        $this->db->table('wims_damage_reports')->insert([
            'company_id'            => $ctx->companyId,
            'warehouse_id'          => $warehouseId,
            'rack_id'               => $rackId,
            'bay_id'                => !empty($payload['bay_id']) ? (int) $payload['bay_id'] : null,
            'level_id'              => !empty($payload['level_id']) ? (int) $payload['level_id'] : null,
            'position_id'           => $positionId,
            'category'              => trim((string) ($payload['category'] ?? 'Structural')),
            'description'           => $desc,
            'severity'              => $severity,
            'photo_paths_json'      => json_encode($photos, JSON_UNESCAPED_SLASHES),
            'responsible_person_id' => !empty($payload['responsible_person_id']) ? (int) $payload['responsible_person_id'] : null,
            'notified_at'           => $now,
            'reported_by'           => $ctx->userId,
            'status'                => 'open',
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
        $reportId = (int) $this->db->insertID();

        if ($isCritical) {
            $this->applySafetyBlock($ctx->companyId, $warehouseId, $rackId, $positionId, 'Critical damage: ' . mb_substr($desc, 0, 120), 'damage_report', $reportId, $ctx->userId);
            $this->createCorrectiveAction($ctx->companyId, $warehouseId, $rackId, $positionId, 'damage_report', $reportId, 'Critical Damage: ' . ($payload['category'] ?? 'Structural'), 'Critical', !empty($payload['responsible_person_id']) ? (int) $payload['responsible_person_id'] : $ctx->userId, $ctx);
        }

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_CREATE, 'damage_report', (string) $reportId, null, ['severity' => $severity, 'blocked' => $isCritical], $ctx->ipAddress, $ctx->requestId);
        $this->db->transComplete();

        return $this->db->table('wims_damage_reports')->where('id', $reportId)->get()->getRowArray();
    }

    public function assignMaintenance(array $payload, TenantContext $ctx): int
    {
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $rackId      = (int) ($payload['rack_id'] ?? 0);
        if ($warehouseId <= 0 || $rackId <= 0) {
            throw new DomainException('warehouse_id and rack_id are required.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $wo  = 'WO-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $this->db->table('wims_rack_maintenance')->insert([
            'company_id'           => $ctx->companyId,
            'warehouse_id'         => $warehouseId,
            'rack_id'              => $rackId,
            'position_id'          => !empty($payload['position_id']) ? (int) $payload['position_id'] : null,
            'corrective_action_id' => !empty($payload['corrective_action_id']) ? (int) $payload['corrective_action_id'] : null,
            'assigned_to'          => !empty($payload['assigned_to']) ? (int) $payload['assigned_to'] : $ctx->userId,
            'work_order_no'        => $wo,
            'description'          => trim((string) ($payload['description'] ?? 'Rack repair')),
            'before_photo_path'    => $payload['before_photo_path'] ?? null,
            'repair_cost'          => number_format((float) ($payload['repair_cost'] ?? 0), 2, '.', ''),
            'status'               => 'assigned',
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * Completing a repair NEVER clears a safety block.
     * Only clearSafetyBlock() with racks.safety.clear permission can unblock.
     */
    public function completeMaintenance(int $maintenanceId, array $payload, TenantContext $ctx): array
    {
        $wo = $this->db->table('wims_rack_maintenance')
            ->where('company_id', $ctx->companyId)
            ->where('id', $maintenanceId)
            ->get()
            ->getRowArray();
        if (!$wo) {
            throw new DomainException('Maintenance work order not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('wims_rack_maintenance')->where('id', $maintenanceId)->update([
            'after_photo_path' => $payload['after_photo_path'] ?? $wo['after_photo_path'],
            'repair_cost'      => number_format((float) ($payload['repair_cost'] ?? $wo['repair_cost']), 2, '.', ''),
            'status'           => 'completed',
            'completed_by'     => $ctx->userId,
            'completed_at'     => $now,
            'updated_at'       => $now,
        ]);

        if (!empty($wo['corrective_action_id'])) {
            $this->db->table('wims_corrective_actions')
                ->where('id', (int) $wo['corrective_action_id'])
                ->update(['status' => 'completed', 'completed_at' => $now, 'updated_at' => $now]);
        }

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_UPDATE, 'rack_maintenance', (string) $maintenanceId, ['status' => $wo['status']], ['status' => 'completed', 'note' => 'Block retained pending safety clearance'], $ctx->ipAddress, $ctx->requestId);
        $this->db->transComplete();

        return $this->db->table('wims_rack_maintenance')->where('id', $maintenanceId)->get()->getRowArray();
    }

    public function clearSafetyBlock(int $rackId, ?int $positionId, string $reason, TenantContext $ctx): void
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainException('Clearance reason is required.');
        }

        $this->db->transStart();
        $rack = $this->db->table('wims_racks')->where('company_id', $ctx->companyId)->where('id', $rackId)->get()->getRowArray();
        if (!$rack) {
            throw new DomainException('Rack not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        if ($positionId !== null && $positionId > 0) {
            $pos = $this->db->table('wims_positions')->where('company_id', $ctx->companyId)->where('id', $positionId)->get()->getRowArray();
            if (!$pos) {
                throw new DomainException('Position not found.');
            }
            $from = (string) ($pos['position_status'] ?? WimsStatus::ACTIVE);
            $this->db->table('wims_positions')->where('id', $positionId)->update([
                'position_status' => WimsStatus::ACTIVE,
                'block_reason'    => null,
            ]);
            $this->recordStatusHistory($ctx->companyId, (int) $rack['warehouse_id'], $rackId, $positionId, $from, WimsStatus::ACTIVE, $cleanReason, 'safety_clearance', $positionId, $ctx->userId);
        } else {
            $from = (string) ($rack['inspection_status'] ?? WimsStatus::INSPECTION_VALID);
            $this->db->table('wims_racks')->where('id', $rackId)->update([
                'inspection_status' => WimsStatus::INSPECTION_VALID,
                'safety_status'     => WimsStatus::INSPECTION_VALID,
                'updated_at'        => $now,
            ]);
            $this->recordStatusHistory($ctx->companyId, (int) $rack['warehouse_id'], $rackId, null, $from, WimsStatus::INSPECTION_VALID, $cleanReason, 'safety_clearance', $rackId, $ctx->userId);
        }

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_APPROVE, 'rack_safety_clearance', (string) ($positionId ?? $rackId), ['status' => WimsStatus::INSPECTION_BLOCKED], ['status' => WimsStatus::INSPECTION_VALID, 'reason' => $cleanReason], $ctx->ipAddress, $ctx->requestId);
        $this->db->transComplete();
    }

    private function applySafetyBlock(int $companyId, int $warehouseId, int $rackId, ?int $positionId, string $reason, string $sourceType, int $sourceId, ?int $userId): void
    {
        if ($positionId !== null && $positionId > 0) {
            $pos  = $this->db->table('wims_positions')->where('id', $positionId)->get()->getRowArray();
            $from = (string) ($pos['position_status'] ?? WimsStatus::ACTIVE);
            $this->db->table('wims_positions')->where('id', $positionId)->update([
                'position_status' => WimsStatus::INSPECTION_BLOCKED,
                'block_reason'    => $reason,
            ]);
            $this->recordStatusHistory($companyId, $warehouseId, $rackId, $positionId, $from, WimsStatus::INSPECTION_BLOCKED, $reason, $sourceType, $sourceId, $userId);
            return;
        }

        $rack = $this->db->table('wims_racks')->where('id', $rackId)->get()->getRowArray();
        $from = (string) ($rack['inspection_status'] ?? WimsStatus::INSPECTION_VALID);
        $this->db->table('wims_racks')->where('id', $rackId)->update([
            'inspection_status' => WimsStatus::INSPECTION_BLOCKED,
            'safety_status'     => WimsStatus::INSPECTION_BLOCKED,
            'updated_at'        => gmdate('Y-m-d H:i:s'),
        ]);
        $this->recordStatusHistory($companyId, $warehouseId, $rackId, null, $from, WimsStatus::INSPECTION_BLOCKED, $reason, $sourceType, $sourceId, $userId);
    }

    private function createCorrectiveAction(int $companyId, int $warehouseId, int $rackId, ?int $positionId, string $sourceType, int $sourceId, string $title, string $severity, ?int $ownerId, TenantContext $ctx): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_corrective_actions')->insert([
            'company_id'    => $companyId,
            'warehouse_id'  => $warehouseId,
            'rack_id'       => $rackId,
            'position_id'   => $positionId,
            'source_type'   => $sourceType,
            'source_id'     => $sourceId,
            'title'         => $title,
            'severity'      => $severity,
            'owner_user_id' => $ownerId ?? $ctx->userId,
            'target_date'   => gmdate('Y-m-d', strtotime('+3 days')),
            'status'        => 'open',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private function recordStatusHistory(int $companyId, int $warehouseId, int $rackId, ?int $positionId, string $from, string $to, string $reason, string $sourceType, ?int $sourceId, ?int $userId): void
    {
        $this->db->table('wims_rack_status_history')->insert([
            'company_id'   => $companyId,
            'warehouse_id' => $warehouseId,
            'rack_id'      => $rackId,
            'position_id'  => $positionId,
            'from_status'  => $from,
            'to_status'    => $to,
            'reason'       => $reason,
            'source_type'  => $sourceType,
            'source_id'    => $sourceId,
            'changed_by'   => $userId,
            'created_at'   => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
