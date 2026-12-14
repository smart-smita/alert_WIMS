<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class LayoutEditorService
{
    private BaseConnection $db;
    private AuditService $audit;
    private VisualSceneService $scene;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
        $this->scene = new VisualSceneService($db);
    }

    public function listVersions(int $companyId, int $warehouseId): array
    {
        return $this->db->table('wims_layout_versions')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();
    }

    public function createDraft(int $companyId, int $warehouseId, TenantContext $ctx): int
    {
        $maxVer = (int) ($this->db->table('wims_layout_versions')
            ->selectMax('version_number')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->get()->getRowArray()['version_number'] ?? 0);

        $published = $this->db->table('wims_layout_versions')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'published')
            ->orderBy('version_number', 'DESC')
            ->get()->getRowArray();

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        $this->db->table('wims_layout_versions')->insert([
            'company_id'     => $companyId,
            'warehouse_id'   => $warehouseId,
            'version_number' => $maxVer + 1,
            'status'         => 'draft',
            'author_id'      => $ctx->userId ?: null,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $draftId = (int) $this->db->insertID();

        if ($published) {
            $objs = $this->db->table('wims_map_objects')
                ->where('company_id', $companyId)
                ->where('layout_version_id', (int) $published['id'])
                ->get()->getResultArray();

            foreach ($objs as $o) {
                unset($o['id']);
                $o['layout_version_id'] = $draftId;
                $o['created_at']        = $now;
                $o['updated_at']        = $now;
                $this->db->table('wims_map_objects')->insert($o);
            }
        }

        $this->audit->record($companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'layout_draft', (string) $draftId, null, ['warehouse_id' => $warehouseId, 'version_number' => $maxVer + 1], $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $draftId;
    }

    public function upsertObject(int $companyId, int $draftId, ?int $objectId, array $input, TenantContext $ctx): int
    {
        $draft = $this->db->table('wims_layout_versions')
            ->where('company_id', $companyId)
            ->where('id', $draftId)
            ->where('status', 'draft')
            ->get()->getRowArray();

        if (!$draft) {
            throw new DomainException('DRAFT_NOT_FOUND');
        }

        $now  = gmdate('Y-m-d H:i:s');
        $data = [
            'company_id'        => $companyId,
            'warehouse_id'      => (int) $draft['warehouse_id'],
            'layout_version_id' => $draftId,
            'object_type'       => (string) ($input['object_type'] ?? 'rack'),
            'ref_table'         => $input['ref_table'] ?? null,
            'ref_id'            => !empty($input['ref_id']) ? (int) $input['ref_id'] : null,
            'label'             => trim((string) ($input['label'] ?? '')),
            'x'                 => (float) ($input['x'] ?? 0),
            'y'                 => (float) ($input['y'] ?? 0),
            'z'                 => (float) ($input['z'] ?? 0),
            'width'             => max(0.2, (float) ($input['width'] ?? 2.0)),
            'height'            => max(0.2, (float) ($input['height'] ?? 4.0)),
            'depth'             => max(0.2, (float) ($input['depth'] ?? 1.2)),
            'rotation'          => (float) ($input['rotation'] ?? 0),
            'visible'           => isset($input['visible']) ? (int) $input['visible'] : 1,
            'updated_at'        => $now,
        ];

        $this->db->transBegin();
        if ($objectId !== null && $objectId > 0) {
            $before = $this->db->table('wims_map_objects')->where('company_id', $companyId)->where('layout_version_id', $draftId)->where('id', $objectId)->get()->getRowArray();
            if (!$before) {
                $this->db->transRollback();
                throw new DomainException('NOT_FOUND');
            }
            $this->db->table('wims_map_objects')->where('id', $objectId)->update($data);
            $id = $objectId;
            $this->audit->record($companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'map_object', (string) $id, $before, $data, $ctx->ipAddress, $ctx->requestId);
        } else {
            $data['created_at'] = $now;
            $this->db->table('wims_map_objects')->insert($data);
            $id = (int) $this->db->insertID();
            $this->audit->record($companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'map_object', (string) $id, null, $data, $ctx->ipAddress, $ctx->requestId);
        }
        $this->db->transCommit();
        return $id;
    }

    public function validateDraft(int $companyId, int $draftId): array
    {
        $draft = $this->db->table('wims_layout_versions')->where('company_id', $companyId)->where('id', $draftId)->get()->getRowArray();
        if (!$draft) {
            throw new DomainException('DRAFT_NOT_FOUND');
        }

        $dims   = $this->scene->getWarehouseDimensionsMetres($companyId, (int) $draft['warehouse_id']);
        $objs   = $this->db->table('wims_map_objects')->where('company_id', $companyId)->where('layout_version_id', $draftId)->where('visible', 1)->get()->getResultArray();
        $errors = [];

        $limits = $this->db->table('wims_warehouse_load_limits')
            ->where('company_id', $companyId)
            ->where('warehouse_id', (int) $draft['warehouse_id'])
            ->get()->getRowArray();

        $count = count($objs);
        for ($i = 0; $i < $count; $i++) {
            $a = $objs[$i];
            $ax1 = (float) $a['x'];
            $az1 = (float) $a['z'];
            $ax2 = $ax1 + (float) $a['width'];
            $az2 = $az1 + (float) $a['depth'];
            $ay2 = (float) $a['y'] + (float) $a['height'];

            if ($ax1 < 0 || $az1 < 0 || $ax2 > $dims['length_m'] || $az2 > $dims['width_m']) {
                $errors[] = ['code' => 'BOUNDARY_EXCEEDED', 'object_id' => (int) $a['id'], 'message' => "Object {$a['label']} exceeds warehouse boundary."];
            }
            if ($ay2 > $dims['height_m']) {
                $errors[] = ['code' => 'HEIGHT_EXCEEDED', 'object_id' => (int) $a['id'], 'message' => "Object {$a['label']} exceeds warehouse height."];
            }

            if ($limits && $limits['rack_limit_kg'] !== null && ($a['ref_table'] ?? '') === 'wims_racks' && !empty($a['ref_id'])) {
                $rack = $this->db->table('wims_racks')->where('id', (int) $a['ref_id'])->get()->getRowArray();
                if ($rack && (float) $rack['max_load_kg'] > (float) $limits['rack_limit_kg']) {
                    $errors[] = ['code' => 'LOAD_LIMIT_EXCEEDED', 'object_id' => (int) $a['id'], 'message' => "Rack {$rack['rack_code']} exceeds approved rack load limit."];
                }
            }

            for ($j = $i + 1; $j < $count; $j++) {
                $b   = $objs[$j];
                $bx1 = (float) $b['x'];
                $bz1 = (float) $b['z'];
                $bx2 = $bx1 + (float) $b['width'];
                $bz2 = $bz1 + (float) $b['depth'];

                if ($ax1 < $bx2 && $ax2 > $bx1 && $az1 < $bz2 && $az2 > $bz1) {
                    $errors[] = ['code' => 'OBJECT_OVERLAP', 'object_id' => (int) $a['id'], 'message' => "Object {$a['label']} overlaps {$b['label']}."];
                }
            }
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }

    public function publishDraft(int $companyId, int $draftId, string $reason, TenantContext $ctx): array
    {
        $draft = $this->db->table('wims_layout_versions')->where('company_id', $companyId)->where('id', $draftId)->where('status', 'draft')->get()->getRowArray();
        if (!$draft) {
            throw new DomainException('DRAFT_NOT_FOUND');
        }

        $validation = $this->validateDraft($companyId, $draftId);
        if (!$validation['valid']) {
            throw new DomainException('LAYOUT_VALIDATION_FAILED: ' . $validation['errors'][0]['code']);
        }

        $whId      = (int) $draft['warehouse_id'];
        $published = $this->db->table('wims_layout_versions')->where('company_id', $companyId)->where('warehouse_id', $whId)->where('status', 'published')->orderBy('version_number', 'DESC')->get()->getRowArray();

        if ($published) {
            $relocationId = $this->checkAndCreateRelocationIfStockMoved($companyId, $whId, $draftId, (int) $published['id'], $reason, $ctx);
            if ($relocationId !== null) {
                throw new DomainException('RELOCATION_REQUIRED:' . $relocationId);
            }
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        if ($published) {
            $this->db->table('wims_layout_versions')->where('id', (int) $published['id'])->update(['status' => 'archived', 'updated_at' => $now]);
        }

        $this->db->table('wims_layout_versions')->where('id', $draftId)->update([
            'status'       => 'published',
            'reason'       => $reason,
            'published_by' => $ctx->userId ?: null,
            'published_at' => $now,
            'updated_at'   => $now,
        ]);

        $this->audit->record($companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'layout_version', (string) $draftId, $draft, ['status' => 'published', 'reason' => $reason], $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();

        return ['published_version_id' => $draftId, 'version_number' => (int) $draft['version_number']];
    }

    private function checkAndCreateRelocationIfStockMoved(int $companyId, int $whId, int $draftId, int $publishedId, string $reason, TenantContext $ctx): ?int
    {
        if (!$this->db->tableExists('wims_inventory_balances') || !$this->db->tableExists('wims_positions')) {
            return null;
        }

        $pubObjs   = $this->db->table('wims_map_objects')->where('company_id', $companyId)->where('layout_version_id', $publishedId)->where('ref_table', 'wims_racks')->get()->getResultArray();
        $draftObjs = $this->db->table('wims_map_objects')->where('company_id', $companyId)->where('layout_version_id', $draftId)->where('ref_table', 'wims_racks')->get()->getResultArray();

        $draftByRef = [];
        foreach ($draftObjs as $do) {
            $draftByRef[(int) $do['ref_id']] = $do;
        }

        $affectedRackIds = [];
        foreach ($pubObjs as $po) {
            $rackId = (int) $po['ref_id'];
            $do     = $draftByRef[$rackId] ?? null;
            $moved  = $do === null
                || (int) $do['visible'] === 0
                || abs((float) $do['x'] - (float) $po['x']) > 0.001
                || abs((float) $do['z'] - (float) $po['z']) > 0.001
                || abs((float) $do['rotation'] - (float) $po['rotation']) > 0.001;

            if ($moved) {
                $affectedRackIds[] = $rackId;
            }
        }

        if ($affectedRackIds === []) {
            return null;
        }

        $stockedRows = $this->db->table('wims_inventory_balances b')
            ->select('b.position_id, b.product_id, b.qty_on_hand, p.rack_id')
            ->join('wims_positions p', 'p.id = b.position_id', 'inner')
            ->whereIn('p.rack_id', $affectedRackIds)
            ->where('b.qty_on_hand >', 0)
            ->get()->getResultArray();

        if ($stockedRows === []) {
            return null;
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        $this->db->table('wims_relocation_requests')->insert([
            'company_id'        => $companyId,
            'warehouse_id'      => $whId,
            'layout_version_id' => $draftId,
            'status'            => 'pending',
            'requested_by'      => $ctx->userId ?: null,
            'reason'            => $reason ?: 'Layout change affects stocked racks',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        $reqId = (int) $this->db->insertID();

        foreach ($stockedRows as $sr) {
            $this->db->table('wims_relocation_lines')->insert([
                'company_id'            => $companyId,
                'relocation_request_id' => $reqId,
                'rack_id'               => (int) $sr['rack_id'],
                'from_position_id'      => (int) $sr['position_id'],
                'to_position_id'        => null,
                'product_id'            => (int) $sr['product_id'],
                'qty'                   => (float) $sr['qty_on_hand'],
                'task_status'           => 'pending',
                'created_at'            => $now,
            ]);
        }
        $this->db->transCommit();

        return $reqId;
    }
}

