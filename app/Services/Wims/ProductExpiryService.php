<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

final class ProductExpiryService
{
    private BaseConnection $db;
    private AuditService $audit;
    private ExpiryColourService $colour;

    public function __construct(BaseConnection $db)
    {
        $this->db     = $db;
        $this->audit  = new AuditService($db);
        $this->colour = new ExpiryColourService($db);
    }

    public function listProducts(int $companyId): array
    {
        return $this->db->table('wims_products p')
            ->select('p.*, c.name AS category_name, r.is_fragile, r.is_hazardous, r.is_perishable, r.pick_rule')
            ->join('wims_product_categories c', 'c.id = p.category_id', 'left')
            ->join('wims_product_handling_rules r', 'r.product_id = p.id AND r.company_id = p.company_id', 'left')
            ->where('p.company_id', $companyId)
            ->orderBy('p.id', 'DESC')
            ->get()->getResultArray();
    }

    public function createProduct(array $input, TenantContext $ctx, ?UploadedFile $image = null): int
    {
        $clientId = (int) ($input['client_id'] ?? 0);
        $sku      = strtoupper(trim((string) ($input['sku'] ?? '')));
        $name     = trim((string) ($input['product_name'] ?? ''));

        if ($sku === '' || $name === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $dup = $this->db->table('wims_products')
            ->where('company_id', $ctx->companyId)
            ->where('client_id', $clientId)
            ->where('sku', $sku)
            ->countAllResults();
        if ($dup > 0) {
            throw new DomainException('DUPLICATE_SKU');
        }

        $imageFileId = null;
        if ($image !== null && $image->isValid() && !$image->hasMoved()) {
            $ext = strtolower($image->getClientExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || $image->getSize() > 5242880) {
                throw new DomainException('INVALID_IMAGE');
            }
            $dir = WRITEPATH . 'uploads/wims/' . $ctx->companyId . '/products';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $newName = $image->getRandomName();
            $image->move($dir, $newName);

            $this->db->table('wims_files')->insert([
                'company_id'    => $ctx->companyId,
                'disk_path'     => 'uploads/wims/' . $ctx->companyId . '/products/' . $newName,
                'original_name' => $image->getClientName(),
                'mime_type'     => $image->getClientMimeType(),
                'size_bytes'    => $image->getSize(),
                'uploaded_by'   => $ctx->userId ?: null,
                'created_at'    => gmdate('Y-m-d H:i:s'),
            ]);
            $imageFileId = (int) $this->db->insertID();
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'    => $ctx->companyId,
            'client_id'     => $clientId,
            'category_id'   => !empty($input['category_id']) ? (int) $input['category_id'] : null,
            'sku'           => $sku,
            'barcode'       => trim((string) ($input['barcode'] ?? $sku)),
            'gtin'          => trim((string) ($input['gtin'] ?? '')),
            'product_name'  => $name,
            'uom'           => trim((string) ($input['uom'] ?? 'PCS')),
            'length_cm'     => (float) ($input['length_cm'] ?? 0),
            'width_cm'      => (float) ($input['width_cm'] ?? 0),
            'height_cm'     => (float) ($input['height_cm'] ?? 0),
            'weight_kg'     => (float) ($input['weight_kg'] ?? 1),
            'image_file_id' => $imageFileId,
            'status'        => WimsStatus::ACTIVE,
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_products')->insert($row);
        $productId = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'product', (string) $productId, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $productId;
    }

    public function saveHandlingRules(int $productId, array $input, TenantContext $ctx): void
    {
        $prod = $this->db->table('wims_products')->where('company_id', $ctx->companyId)->where('id', $productId)->get()->getRowArray();
        if (!$prod) {
            throw new DomainException('NOT_FOUND');
        }

        $bool = static fn (string $k): int => !empty($input[$k]) ? 1 : 0;
        $data = [
            'company_id'          => $ctx->companyId,
            'product_id'          => $productId,
            'is_perishable'       => $bool('is_perishable'),
            'is_fragile'          => $bool('is_fragile'),
            'is_glass'            => $bool('is_glass'),
            'shock_sensitive'     => $bool('shock_sensitive'),
            'moisture_sensitive'  => $bool('moisture_sensitive'),
            'temp_sensitive'      => $bool('temp_sensitive'),
            'temp_min_c'          => ($input['temp_min_c'] ?? '') !== '' ? (float) $input['temp_min_c'] : null,
            'temp_max_c'          => ($input['temp_max_c'] ?? '') !== '' ? (float) $input['temp_max_c'] : null,
            'keep_upright'        => $bool('keep_upright'),
            'do_not_stack'        => $bool('do_not_stack'),
            'max_stack_qty'       => !empty($input['max_stack_qty']) ? (int) $input['max_stack_qty'] : null,
            'is_hazardous'        => $bool('is_hazardous'),
            'is_high_value'       => $bool('is_high_value'),
            'is_serialised'       => $bool('is_serialised'),
            'is_batch_controlled' => isset($input['is_batch_controlled']) ? $bool('is_batch_controlled') : 1,
            'pick_rule'           => strtoupper((string) ($input['pick_rule'] ?? 'FEFO')) === 'FIFO' ? 'FIFO' : 'FEFO',
            'min_shelf_life_days' => (int) ($input['min_shelf_life_days'] ?? 0),
            'updated_at'          => gmdate('Y-m-d H:i:s'),
        ];

        $before = $this->db->table('wims_product_handling_rules')->where('company_id', $ctx->companyId)->where('product_id', $productId)->get()->getRowArray();
        $this->db->transBegin();
        if ($before) {
            $this->db->table('wims_product_handling_rules')->where('id', (int) $before['id'])->update($data);
        } else {
            $this->db->table('wims_product_handling_rules')->insert($data);
        }
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'handling_rules', (string) $productId, $before ?: null, $data, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }

    public function createBatch(array $input, TenantContext $ctx): int
    {
        $productId = (int) ($input['product_id'] ?? 0);
        $batchNo   = strtoupper(trim((string) ($input['batch_no'] ?? '')));
        if ($productId <= 0 || $batchNo === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'  => $ctx->companyId,
            'product_id'  => $productId,
            'batch_no'    => $batchNo,
            'mfg_date'    => !empty($input['mfg_date']) ? $input['mfg_date'] : null,
            'expiry_date' => !empty($input['expiry_date']) ? $input['expiry_date'] : null,
            'status'      => WimsStatus::ACTIVE,
            'created_at'  => $now,
            'updated_at'  => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_product_batches')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'product_batch', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function saveThreshold(array $input, TenantContext $ctx): void
    {
        $scopeType = (string) ($input['scope_type'] ?? 'company');
        $scopeId   = (int) ($input['scope_id'] ?? 0);
        $allowed   = ['product', 'category', 'client', 'warehouse', 'company'];
        if (!in_array($scopeType, $allowed, true)) {
            throw new DomainException('INVALID_SCOPE_TYPE');
        }

        $data = [
            'company_id'  => $ctx->companyId,
            'scope_type'  => $scopeType,
            'scope_id'    => $scopeId,
            'yellow_days' => max(1, (int) ($input['yellow_days'] ?? 30)),
            'orange_days' => max(1, (int) ($input['orange_days'] ?? 15)),
            'red_days'    => max(0, (int) ($input['red_days'] ?? 7)),
            'updated_by'  => $ctx->userId ?: null,
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ];

        $before = $this->db->table('wims_expiry_thresholds')
            ->where('company_id', $ctx->companyId)
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId)
            ->get()->getRowArray();

        $this->db->transBegin();
        if ($before) {
            $this->db->table('wims_expiry_thresholds')->where('id', (int) $before['id'])->update($data);
        } else {
            $this->db->table('wims_expiry_thresholds')->insert($data);
        }
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'expiry_threshold', "{$scopeType}:{$scopeId}", $before ?: null, $data, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }

    public function assertBatchReservable(int $companyId, int $batchId): void
    {
        $batch = $this->db->table('wims_product_batches b')
            ->select('b.*, p.category_id, p.client_id')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->where('b.company_id', $companyId)
            ->where('b.id', $batchId)
            ->get()->getRowArray();

        if (!$batch) {
            throw new DomainException('NOT_FOUND');
        }

        $thresholds = $this->colour->resolveThresholds($companyId, (int) $batch['product_id'], $batch['category_id'] ? (int) $batch['category_id'] : null, $batch['client_id'] ? (int) $batch['client_id'] : null);
        $eval       = $this->colour->evaluate($batch['expiry_date'], $thresholds);

        if ($batch['status'] === 'quarantined' || $eval['is_expired']) {
            $exc = $this->db->table('wims_expired_stock_exceptions')
                ->where('company_id', $companyId)
                ->where('batch_id', $batchId)
                ->where('status', 'approved')
                ->where('expires_at >=', gmdate('Y-m-d H:i:s'))
                ->countAllResults();

            if ($exc === 0) {
                throw new DomainException('EXPIRED_OR_QUARANTINED_STOCK');
            }
        }
    }

    public function grantExpiredException(int $batchId, string $reason, TenantContext $ctx, ?int $approverId = null): int
    {
        if (trim($reason) === '') {
            throw new DomainException('REASON_REQUIRED');
        }
        if ($approverId !== null) {
            (new PermissionService($this->db))->assertNotSelfApproval($ctx->userId, $approverId);
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'   => $ctx->companyId,
            'batch_id'     => $batchId,
            'requested_by' => $ctx->userId,
            'approved_by'  => $approverId ?? $ctx->userId,
            'reason'       => trim($reason),
            'status'       => 'approved',
            'expires_at'   => gmdate('Y-m-d H:i:s', strtotime('+24 hours')),
            'created_at'   => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_expired_stock_exceptions')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_APPROVE, 'expired_stock_exception', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function getExpiryDashboard(int $companyId): array
    {
        $batches = $this->db->table('wims_product_batches b')
            ->select('b.*, p.sku, p.product_name, p.category_id, p.client_id')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->where('b.company_id', $companyId)
            ->orderBy('b.expiry_date', 'ASC')
            ->get()->getResultArray();

        foreach ($batches as &$b) {
            $thresholds   = $this->colour->resolveThresholds($companyId, (int) $b['product_id'], $b['category_id'] ? (int) $b['category_id'] : null, $b['client_id'] ? (int) $b['client_id'] : null);
            $b['expiry']  = $this->colour->evaluate($b['expiry_date'], $thresholds);
        }
        unset($b);
        return $batches;
    }

    public function recallTrace(int $companyId, int $batchId): array
    {
        $batch = $this->db->table('wims_product_batches b')
            ->select('b.*, p.sku, p.product_name')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->where('b.company_id', $companyId)
            ->where('b.id', $batchId)
            ->get()->getRowArray();

        if (!$batch) {
            throw new DomainException('NOT_FOUND');
        }

        $positions  = [];
        $dispatches = [];
        if ($this->db->tableExists('wims_inventory_balances') && $this->db->tableExists('wims_positions')) {
            $positions = $this->db->table('wims_inventory_balances b')
                ->select('b.*, pos.location_code')
                ->join('wims_positions pos', 'pos.id = b.position_id', 'left')
                ->where('b.product_id', (int) $batch['product_id'])
                ->where('b.batch_no', $batch['batch_no'])
                ->where('b.qty_on_hand >', 0)
                ->get()->getResultArray();
        }
        if ($this->db->tableExists('wims_stock_transactions')) {
            $dispatches = $this->db->table('wims_stock_transactions')
                ->where('product_id', (int) $batch['product_id'])
                ->where('batch_no', $batch['batch_no'])
                ->where('txn_type', 'DISPATCH')
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();
        }

        return [
            'batch'      => $batch,
            'positions'  => $positions,
            'dispatches' => $dispatches,
        ];
    }
}

