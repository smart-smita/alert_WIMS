<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class ClientService
{
    private BaseConnection $db;
    private AuditService $audit;
    private ClientScopeResolver $scope;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
        $this->scope = new ClientScopeResolver($db);
    }

    public function listForUser(TenantContext $ctx): array
    {
        $builder = $this->db->table('wims_clients')->where('company_id', $ctx->companyId);
        $allowed = $this->scope->allowedClientIds($ctx);
        if ($allowed !== null) {
            $builder->whereIn('id', $allowed ?: [0]);
        }
        return $builder->orderBy('id', 'DESC')->get()->getResultArray();
    }

    public function findForUser(TenantContext $ctx, int $clientId): ?array
    {
        $this->scope->assertClientAllowed($ctx, $clientId);
        $row = $this->db->table('wims_clients')
            ->where('company_id', $ctx->companyId)
            ->where('id', $clientId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function create(array $input, TenantContext $ctx): int
    {
        $code = strtoupper(trim((string) ($input['code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'      => $ctx->companyId,
            'code'            => $code,
            'name'            => $name,
            'contact_name'    => trim((string) ($input['contact_name'] ?? '')),
            'contact_email'   => trim((string) ($input['contact_email'] ?? '')),
            'contact_phone'   => trim((string) ($input['contact_phone'] ?? '')),
            'billing_address' => trim((string) ($input['billing_address'] ?? '')),
            'status'          => WimsStatus::ACTIVE,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_clients')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'client', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function createContract(array $input, TenantContext $ctx): int
    {
        $clientId    = (int) ($input['client_id'] ?? 0);
        $warehouseId = (int) ($input['warehouse_id'] ?? 0);
        $contractNo  = strtoupper(trim((string) ($input['contract_no'] ?? '')));
        $startDate   = (string) ($input['start_date'] ?? '');

        if ($clientId <= 0 || $warehouseId <= 0 || $contractNo === '' || $startDate === '') {
            throw new DomainException('VALIDATION_FAILED');
        }
        $this->scope->assertClientAllowed($ctx, $clientId);

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'       => $ctx->companyId,
            'client_id'        => $clientId,
            'warehouse_id'     => $warehouseId,
            'contract_no'      => $contractNo,
            'start_date'       => $startDate,
            'end_date'         => !empty($input['end_date']) ? $input['end_date'] : null,
            'billing_currency' => trim((string) ($input['billing_currency'] ?? 'INR')),
            'notes'            => trim((string) ($input['notes'] ?? '')),
            'status'           => WimsStatus::ACTIVE,
            'created_at'       => $now,
            'updated_at'       => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_client_contracts')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'client_contract', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function listContracts(TenantContext $ctx): array
    {
        $builder = $this->db->table('wims_client_contracts c')
            ->select('c.*, cl.name AS client_name, w.warehouse_name')
            ->join('wims_clients cl', 'cl.id = c.client_id', 'left')
            ->join('wims_warehouses w', 'w.id = c.warehouse_id', 'left')
            ->where('c.company_id', $ctx->companyId);

        $allowed = $this->scope->allowedClientIds($ctx);
        if ($allowed !== null) {
            $builder->whereIn('c.client_id', $allowed ?: [0]);
        }
        return $builder->orderBy('c.id', 'DESC')->get()->getResultArray();
    }
}

