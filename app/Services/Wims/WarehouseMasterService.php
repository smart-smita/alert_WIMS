<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

final class WarehouseMasterService
{
    private const MAX_FILE_BYTES = 10485760; // 10 MB
    private const ALLOWED_EXT    = ['pdf', 'jpg', 'jpeg', 'png', 'xlsx', 'csv', 'docx'];

    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function listForCompany(int $companyId): array
    {
        return $this->db->table('wims_warehouses w')
            ->select('w.*, c.name AS category_name')
            ->join('wims_warehouse_categories c', 'c.id = w.category_id', 'left')
            ->where('w.company_id', $companyId)
            ->orderBy('w.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function findForCompany(int $companyId, int $warehouseId): ?array
    {
        $row = $this->db->table('wims_warehouses w')
            ->select('w.*, c.name AS category_name')
            ->join('wims_warehouse_categories c', 'c.id = w.category_id', 'left')
            ->where('w.company_id', $companyId)
            ->where('w.id', $warehouseId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function create(array $input, TenantContext $ctx): int
    {
        $code = strtoupper(trim((string) ($input['warehouse_code'] ?? '')));
        $name = trim((string) ($input['warehouse_name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'             => $ctx->companyId,
            'category_id'            => !empty($input['category_id']) ? (int) $input['category_id'] : null,
            'warehouse_code'         => $code,
            'warehouse_name'         => $name,
            'ownership_type'         => in_array($input['ownership_type'] ?? '', ['owned', 'leased', 'third_party'], true) ? $input['ownership_type'] : 'owned',
            'address'                => trim((string) ($input['address'] ?? '')),
            'gps_lat'                => $input['gps_lat'] !== '' && isset($input['gps_lat']) ? (float) $input['gps_lat'] : null,
            'gps_lng'                => $input['gps_lng'] !== '' && isset($input['gps_lng']) ? (float) $input['gps_lng'] : null,
            'manager_name'           => trim((string) ($input['manager_name'] ?? '')),
            'contact_phone'          => trim((string) ($input['contact_phone'] ?? '')),
            'contact_email'          => trim((string) ($input['contact_email'] ?? '')),
            'operating_hours'        => trim((string) ($input['operating_hours'] ?? '')),
            'total_capacity_pallets' => (int) ($input['total_capacity_pallets'] ?? 0),
            'status'                 => WimsStatus::ACTIVE,
            'created_by'             => $ctx->userId ?: null,
            'created_at'             => $now,
            'updated_at'             => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_warehouses')->insert($row);
        $whId = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'warehouse', (string) $whId, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();

        return $whId;
    }

    public function update(int $warehouseId, array $input, TenantContext $ctx): void
    {
        $before = $this->findForCompany($ctx->companyId, $warehouseId);
        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        $after = [
            'category_id'     => !empty($input['category_id']) ? (int) $input['category_id'] : $before['category_id'],
            'warehouse_name'  => trim((string) ($input['warehouse_name'] ?? $before['warehouse_name'])),
            'ownership_type'  => in_array($input['ownership_type'] ?? '', ['owned', 'leased', 'third_party'], true) ? $input['ownership_type'] : $before['ownership_type'],
            'address'         => trim((string) ($input['address'] ?? ($before['address'] ?? ''))),
            'manager_name'    => trim((string) ($input['manager_name'] ?? ($before['manager_name'] ?? ''))),
            'contact_phone'   => trim((string) ($input['contact_phone'] ?? ($before['contact_phone'] ?? ''))),
            'contact_email'   => trim((string) ($input['contact_email'] ?? ($before['contact_email'] ?? ''))),
            'operating_hours' => trim((string) ($input['operating_hours'] ?? ($before['operating_hours'] ?? ''))),
            'updated_at'      => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->transBegin();
        $this->db->table('wims_warehouses')->where('company_id', $ctx->companyId)->where('id', $warehouseId)->update($after);
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'warehouse', (string) $warehouseId, $before, array_merge($before, $after), $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }

    public function deleteOrDeactivate(int $warehouseId, TenantContext $ctx): void
    {
        $before = $this->findForCompany($ctx->companyId, $warehouseId);
        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        if ($this->db->tableExists('wims_stock_transactions')) {
            $txnCount = $this->db->table('wims_stock_transactions')
                ->where('warehouse_id', $warehouseId)
                ->countAllResults();
            if ($txnCount > 0) {
                throw new DomainException('WAREHOUSE_HAS_TRANSACTIONS');
            }
        }

        $after = ['status' => WimsStatus::INACTIVE, 'updated_at' => gmdate('Y-m-d H:i:s')];

        $this->db->transBegin();
        $this->db->table('wims_warehouses')->where('company_id', $ctx->companyId)->where('id', $warehouseId)->update($after);
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_DEACTIVATE, 'warehouse', (string) $warehouseId, $before, array_merge($before, $after), $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }

    public function saveMeasurements(int $warehouseId, array $input, TenantContext $ctx): void
    {
        if (!$this->findForCompany($ctx->companyId, $warehouseId)) {
            throw new DomainException('NOT_FOUND');
        }

        $len      = (float) ($input['length_val'] ?? 0);
        $wid      = (float) ($input['width_val'] ?? 0);
        $hgt      = (float) ($input['height_val'] ?? 0);
        $lenUnit  = in_array($input['length_unit'] ?? '', ['m', 'ft'], true) ? $input['length_unit'] : 'm';
        $areaUnit = $lenUnit === 'ft' ? 'sq ft' : 'sq m';
        $volUnit  = $lenUnit === 'ft' ? 'cu ft' : 'cu m';

        $totalArea  = (float) ($input['total_floor_area'] ?? ($len * $wid));
        $usableArea = (float) ($input['usable_storage_area'] ?? $totalArea);
        $nonStorage = max(0.0, $totalArea - $usableArea);
        $volume     = (float) ($input['storage_volume'] ?? ($usableArea * $hgt));

        $before = $this->db->table('wims_warehouse_measurements')->where('company_id', $ctx->companyId)->where('warehouse_id', $warehouseId)->get()->getRowArray();

        $data = [
            'company_id'          => $ctx->companyId,
            'warehouse_id'        => $warehouseId,
            'length_val'          => $len,
            'width_val'           => $wid,
            'height_val'          => $hgt,
            'length_unit'         => $lenUnit,
            'total_floor_area'    => $totalArea,
            'usable_storage_area' => $usableArea,
            'non_storage_area'    => $nonStorage,
            'area_unit'           => $areaUnit,
            'storage_volume'      => $volume,
            'volume_unit'         => $volUnit,
            'updated_by'          => $ctx->userId ?: null,
            'updated_at'          => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->transBegin();
        if ($before) {
            $this->db->table('wims_warehouse_measurements')->where('id', (int) $before['id'])->update($data);
        } else {
            $this->db->table('wims_warehouse_measurements')->insert($data);
        }
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'warehouse_measurements', (string) $warehouseId, $before ?: null, $data, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }

    public function saveLoadLimits(int $warehouseId, array $input, TenantContext $ctx): void
    {
        if (!$this->findForCompany($ctx->companyId, $warehouseId)) {
            throw new DomainException('NOT_FOUND');
        }

        $approvedBy  = trim((string) ($input['approved_by_name'] ?? ''));
        $approvalRef = trim((string) ($input['approval_reference'] ?? ''));
        if ($approvedBy === '' || $approvalRef === '') {
            throw new DomainException('APPROVAL_REFERENCE_REQUIRED');
        }

        $before = $this->db->table('wims_warehouse_load_limits')->where('company_id', $ctx->companyId)->where('warehouse_id', $warehouseId)->get()->getRowArray();
        $now    = gmdate('Y-m-d H:i:s');

        $numOrNull = static fn ($v): ?float => ($v !== '' && $v !== null) ? (float) $v : null;

        $data = [
            'company_id'         => $ctx->companyId,
            'warehouse_id'       => $warehouseId,
            'floor_limit_kg_sqm' => $numOrNull($input['floor_limit_kg_sqm'] ?? null),
            'rack_limit_kg'      => $numOrNull($input['rack_limit_kg'] ?? null),
            'bay_limit_kg'       => $numOrNull($input['bay_limit_kg'] ?? null),
            'level_limit_kg'     => $numOrNull($input['level_limit_kg'] ?? null),
            'position_limit_kg'  => $numOrNull($input['position_limit_kg'] ?? null),
            'pallet_limit_kg'    => $numOrNull($input['pallet_limit_kg'] ?? null),
            'approved_by_name'   => $approvedBy,
            'approval_reference' => $approvalRef,
            'approved_at'        => $now,
            'updated_by'         => $ctx->userId ?: null,
            'updated_at'         => $now,
        ];

        $this->db->transBegin();
        if ($before) {
            $this->db->table('wims_warehouse_load_limits')->where('id', (int) $before['id'])->update($data);
        } else {
            $this->db->table('wims_warehouse_load_limits')->insert($data);
        }
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'warehouse_load_limits', (string) $warehouseId, $before ?: null, $data, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }

    public function uploadDocument(int $warehouseId, UploadedFile $file, array $meta, TenantContext $ctx): int
    {
        if (!$this->findForCompany($ctx->companyId, $warehouseId)) {
            throw new DomainException('NOT_FOUND');
        }
        if (!$file->isValid() || $file->hasMoved()) {
            throw new DomainException('INVALID_FILE');
        }
        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            throw new DomainException('INVALID_FILE_TYPE');
        }
        if ($file->getSize() > self::MAX_FILE_BYTES) {
            throw new DomainException('FILE_TOO_LARGE');
        }

        $targetDir = WRITEPATH . 'uploads/wims/' . $ctx->companyId;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        $this->db->table('wims_files')->insert([
            'company_id'    => $ctx->companyId,
            'disk_path'     => 'uploads/wims/' . $ctx->companyId . '/' . $newName,
            'original_name' => $file->getClientName(),
            'mime_type'     => $file->getClientMimeType(),
            'size_bytes'    => $file->getSize(),
            'uploaded_by'   => $ctx->userId ?: null,
            'created_at'    => $now,
        ]);
        $fileId = (int) $this->db->insertID();

        $docRow = [
            'company_id'   => $ctx->companyId,
            'warehouse_id' => $warehouseId,
            'file_id'      => $fileId,
            'doc_type'     => trim((string) ($meta['doc_type'] ?? 'engineering')),
            'title'        => trim((string) ($meta['title'] ?? $file->getClientName())),
            'notes'        => trim((string) ($meta['notes'] ?? '')),
            'uploaded_by'  => $ctx->userId ?: null,
            'created_at'   => $now,
        ];
        $this->db->table('wims_warehouse_documents')->insert($docRow);
        $docId = (int) $this->db->insertID();

        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'warehouse_document', (string) $docId, null, $docRow, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();

        return $docId;
    }

    public function getMeasurements(int $companyId, int $warehouseId): ?array
    {
        $row = $this->db->table('wims_warehouse_measurements')->where('company_id', $companyId)->where('warehouse_id', $warehouseId)->get()->getRowArray();
        return $row ?: null;
    }

    public function getLoadLimits(int $companyId, int $warehouseId): ?array
    {
        $row = $this->db->table('wims_warehouse_load_limits')->where('company_id', $companyId)->where('warehouse_id', $warehouseId)->get()->getRowArray();
        return $row ?: null;
    }

    public function getDocuments(int $companyId, int $warehouseId): array
    {
        return $this->db->table('wims_warehouse_documents d')
            ->select('d.*, f.original_name, f.mime_type, f.size_bytes, f.disk_path')
            ->join('wims_files f', 'f.id = d.file_id', 'inner')
            ->where('d.company_id', $companyId)
            ->where('d.warehouse_id', $warehouseId)
            ->orderBy('d.id', 'DESC')
            ->get()
            ->getResultArray();
    }
}

