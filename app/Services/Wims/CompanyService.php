<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class CompanyService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function listAll(): array
    {
        return $this->db->table('wims_companies')->orderBy('id', 'DESC')->get()->getResultArray();
    }

    public function create(array $input, TenantContext $ctx): int
    {
        $code = strtoupper(trim((string) ($input['code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));

        if ($code === '' || $name === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $exists = $this->db->table('wims_companies')->where('code', $code)->countAllResults();
        if ($exists > 0) {
            throw new DomainException('COMPANY_CODE_EXISTS');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'code'       => $code,
            'name'       => $name,
            'status'     => WimsStatus::ACTIVE,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_companies')->insert($row);
        $companyId = (int) $this->db->insertID();

        $this->audit->record(
            $companyId,
            $ctx->userId ?: null,
            WimsStatus::AUDIT_CREATE,
            'company',
            (string) $companyId,
            null,
            $row,
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transCommit();

        return $companyId;
    }

    public function update(int $companyId, array $input, TenantContext $ctx): void
    {
        $before = $this->db->table('wims_companies')->where('id', $companyId)->get()->getRowArray();
        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        $after = [
            'name'       => trim((string) ($input['name'] ?? $before['name'])),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->transBegin();
        $this->db->table('wims_companies')->where('id', $companyId)->update($after);
        $this->audit->record(
            $companyId,
            $ctx->userId ?: null,
            WimsStatus::AUDIT_UPDATE,
            'company',
            (string) $companyId,
            $before,
            array_merge($before, $after),
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transCommit();
    }

    public function deactivate(int $companyId, TenantContext $ctx): void
    {
        $before = $this->db->table('wims_companies')->where('id', $companyId)->get()->getRowArray();
        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        $after = ['status' => WimsStatus::INACTIVE, 'updated_at' => gmdate('Y-m-d H:i:s')];

        $this->db->transBegin();
        $this->db->table('wims_companies')->where('id', $companyId)->update($after);
        $this->audit->record(
            $companyId,
            $ctx->userId ?: null,
            WimsStatus::AUDIT_DEACTIVATE,
            'company',
            (string) $companyId,
            $before,
            array_merge($before, $after),
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transCommit();
    }
}

