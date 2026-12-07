<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class WarehouseCategoryService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function listForCompany(int $companyId): array
    {
        return $this->db->table('wims_warehouse_categories')
            ->groupStart()
            ->where('company_id', 0)
            ->orWhere('company_id', $companyId)
            ->groupEnd()
            ->where('status', WimsStatus::ACTIVE)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function create(array $input, TenantContext $ctx): int
    {
        $code = strtolower(trim((string) ($input['code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'  => $ctx->companyId,
            'code'        => $code,
            'name'        => $name,
            'description' => trim((string) ($input['description'] ?? '')),
            'is_default'  => 0,
            'status'      => WimsStatus::ACTIVE,
            'created_at'  => $now,
            'updated_at'  => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_warehouse_categories')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'warehouse_category', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();

        return $id;
    }

    public function update(int $id, array $input, TenantContext $ctx): void
    {
        $before = $this->db->table('wims_warehouse_categories')
            ->where('id', $id)
            ->groupStart()->where('company_id', $ctx->companyId)->orWhere('company_id', 0)->groupEnd()
            ->get()->getRowArray();

        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        $after = [
            'name'        => trim((string) ($input['name'] ?? $before['name'])),
            'description' => trim((string) ($input['description'] ?? ($before['description'] ?? ''))),
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->transBegin();
        $this->db->table('wims_warehouse_categories')->where('id', $id)->update($after);
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'warehouse_category', (string) $id, $before, array_merge($before, $after), $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }
}

