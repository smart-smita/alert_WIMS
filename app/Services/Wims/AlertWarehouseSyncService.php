<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class AlertWarehouseSyncService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function getClientSiteOverview(int $companyId, array $filters = []): array
    {
        $builder = $this->db->table('wims_warehouses w')
            ->select('w.*, c.name AS category_name')
            ->join('wims_warehouse_categories c', 'c.id = w.category_id', 'left')
            ->where('w.company_id', $companyId);

        if (!empty($filters['account_manager'])) {
            $builder->where('w.account_manager', trim((string) $filters['account_manager']));
        }
        if (!empty($filters['region'])) {
            $builder->where('w.region', trim((string) $filters['region']));
        }
        if (!empty($filters['search'])) {
            $q = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('w.warehouse_code', $q)
                ->orLike('w.warehouse_name', $q)
                ->orLike('w.site_name', $q)
                ->orLike('w.account_name', $q)
                ->orLike('w.account_manager', $q)
                ->groupEnd();
        }

        $warehouses   = $builder->orderBy('w.account_manager', 'ASC')->orderBy('w.warehouse_name', 'ASC')->get()->getResultArray();
        $alertClients = $this->db->tableExists('alert_hse_client_master')
            ? $this->db->table('alert_hse_client_master')->whereIn('status', [1, 2])->orderBy('client_name', 'ASC')->get()->getResultArray()
            : [];
        $alertLocs    = $this->db->tableExists('alert_location_master')
            ? $this->db->table('alert_location_master')->where('status', 1)->orderBy('location_name', 'ASC')->get()->getResultArray()
            : [];
        $managers     = $this->db->tableExists('alert_users')
            ? $this->db->table('alert_users')->select('user_id, user_name, user_designation')
                ->whereIn('status', [1, '1'])
                ->like('LOWER(user_designation)', 'account')
                ->orderBy('user_name', 'ASC')
                ->get()->getResultArray()
            : [];

        return [
            'warehouses'    => $warehouses,
            'alertClients'  => $alertClients,
            'alertLocs'     => $alertLocs,
            'managers'      => $managers,
        ];
    }

    public function assignClientSite(int $warehouseId, array $input, TenantContext $ctx): void
    {
        $wh = $this->db->table('wims_warehouses')->where('company_id', $ctx->companyId)->where('id', $warehouseId)->get()->getRowArray();
        if (!$wh) {
            throw new DomainException('Warehouse not found.');
        }

        $alertClientId = !empty($input['alert_client_id']) ? (int) $input['alert_client_id'] : null;
        $alertLocId    = !empty($input['alert_location_id']) ? (int) $input['alert_location_id'] : null;
        $manager       = trim((string) ($input['account_manager'] ?? ''));
        $siteName      = trim((string) ($input['site_name'] ?? ''));
        $region        = trim((string) ($input['region'] ?? ($wh['region'] ?? '')));
        $cluster       = trim((string) ($input['cluster'] ?? ($wh['cluster'] ?? '')));
        $accountName   = trim((string) ($input['account_name'] ?? ($wh['account_name'] ?? '')));

        if ($alertClientId && $this->db->tableExists('alert_hse_client_master')) {
            $ac = $this->db->table('alert_hse_client_master')->where('client_id', $alertClientId)->get()->getRowArray();
            if ($ac) {
                $siteName    = $siteName !== '' ? $siteName : (string) $ac['client_name'];
                $accountName = (string) $ac['client_name'];
                $region      = $region !== '' ? $region : (string) $ac['region'];
                $cluster     = $cluster !== '' ? $cluster : (string) $ac['cluster'];
                if ($manager === '' && !empty($ac['account_manager'])) {
                    $manager = (string) $ac['account_manager'];
                }
            }
        }

        $after = [
            'alert_client_id'   => $alertClientId,
            'alert_location_id' => $alertLocId,
            'account_manager'   => $manager !== '' ? $manager : null,
            'site_name'         => $siteName !== '' ? $siteName : null,
            'account_name'      => $accountName !== '' ? $accountName : null,
            'region'            => $region !== '' ? $region : null,
            'cluster'           => $cluster !== '' ? $cluster : null,
            'updated_at'        => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->table('wims_warehouses')->where('id', $warehouseId)->update($after);
        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_UPDATE, 'warehouse_client_site', (string) $warehouseId, $wh, $after, $ctx->ipAddress, $ctx->requestId);
    }

    public function syncFromAlertHseClients(TenantContext $ctx, int $limit = 15): int
    {
        if (!$this->db->tableExists('alert_hse_client_master')) {
            return 0;
        }

        $clients = $this->db->table('alert_hse_client_master')
            ->whereIn('status', [1, 2])
            ->where('TRIM(account_manager) !=', '')
            ->orderBy('client_id', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $cat     = $this->db->table('wims_warehouse_categories')->where('code', 'general')->get()->getRowArray();
        $catId   = $cat ? (int) $cat['id'] : 1;
        $now     = gmdate('Y-m-d H:i:s');
        $created = 0;

        foreach ($clients as $ac) {
            $cid    = (int) $ac['client_id'];
            $exists = $this->db->table('wims_warehouses')
                ->where('company_id', $ctx->companyId)
                ->where('alert_client_id', $cid)
                ->countAllResults();
            if ($exists > 0) {
                continue;
            }

            $code = 'WH-AC-' . str_pad((string) $cid, 4, '0', STR_PAD_LEFT);
            $dupCode = $this->db->table('wims_warehouses')->where('company_id', $ctx->companyId)->where('warehouse_code', $code)->countAllResults();
            if ($dupCode > 0) {
                continue;
            }

            $this->db->table('wims_warehouses')->insert([
                'company_id'      => $ctx->companyId,
                'category_id'     => $catId,
                'alert_client_id' => $cid,
                'warehouse_code'  => $code,
                'warehouse_name'  => mb_substr((string) $ac['client_name'], 0, 150),
                'site_name'       => mb_substr((string) $ac['client_name'], 0, 200),
                'account_name'    => mb_substr((string) $ac['client_name'], 0, 150),
                'account_manager' => trim((string) $ac['account_manager']),
                'region'          => trim((string) ($ac['region'] ?? '')),
                'cluster'         => trim((string) ($ac['cluster'] ?? '')),
                'address'         => trim((string) ($ac['location'] ?? '')),
                'ownership_type'  => 'third_party',
                'status'          => WimsStatus::ACTIVE,
                'created_by'      => $ctx->userId ?: null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $created++;
        }

        return $created;
    }
}
