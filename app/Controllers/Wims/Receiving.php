<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\ReceivingService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class Receiving extends BaseController
{
    public function expected()
    {
        $_SESSION['active_tag'] = 'WimsReceivingExpected';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/receiving/expected', [
            'title'      => 'Expected Receipts & ASNs',
            'receipts'   => $db->table('wims_expected_receipts')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
        ]);
    }

    public function storeExpected()
    {
        try {
            (new ReceivingService(Database::connect()))->createExpectedReceipt($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/receiving/expected'))->with('success', 'Expected receipt created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function gate()
    {
        $_SESSION['active_tag'] = 'WimsReceivingGate';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/receiving/gate', [
            'title'      => 'Vehicle Gate Entry',
            'logs'       => $db->table('wims_gate_logs')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'expected'   => $db->table('wims_expected_receipts')->where('company_id', $ctx->companyId)->where('status', 'pending')->get()->getResultArray(),
        ]);
    }

    public function storeGate()
    {
        try {
            (new ReceivingService(Database::connect()))->logGateEntry($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/receiving/gate'))->with('success', 'Gate entry logged.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function receive()
    {
        $_SESSION['active_tag'] = 'WimsReceivingGrn';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/receiving/receive', [
            'title'      => 'Receiving & Quality Inspection',
            'grns'       => $db->table('wims_goods_receipts')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'products'   => $db->table('wims_products')->where('company_id', $ctx->companyId)->orderBy('sku', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function startGrn()
    {
        try {
            (new ReceivingService(Database::connect()))->startGoodsReceipt($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/receiving/receive'))->with('success', 'GRN started.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function inspectItem()
    {
        $grnId = (int) $this->request->getPost('goods_receipt_id');
        try {
            (new ReceivingService(Database::connect()))->inspectAndCreatePutaway($grnId, $this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/receiving/putaway'))->with('success', 'Inspection recorded & putaway task created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function putaway()
    {
        $_SESSION['active_tag'] = 'WimsPutaway';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        $tasks = $db->table('wims_putaway_tasks t')
            ->select('t.*, p.sku, p.product_name, pos.location_code AS recommended_code')
            ->join('wims_products p', 'p.id = t.product_id', 'left')
            ->join('wims_positions pos', 'pos.id = t.recommended_position_id', 'left')
            ->where('t.company_id', $ctx->companyId)
            ->orderBy('t.id', 'DESC')
            ->get()->getResultArray();

        return view('Wims/receiving/putaway', [
            'title' => 'Putaway Scan & Confirm',
            'tasks' => $tasks,
        ]);
    }

    public function confirmPutaway(int $taskId)
    {
        $ctx = TenantContext::current();
        $key = (string) ($this->request->getPost('idempotency_key') ?: bin2hex(random_bytes(8)));
        try {
            (new ReceivingService(Database::connect()))->confirmPutaway(
                $taskId,
                (string) $this->request->getPost('location_code'),
                $key,
                $ctx,
                $this->request->getPost('override_reason') ?: null
            );
            return redirect()->to(base_url('wims/receiving/putaway'))->with('success', 'Putaway confirmed and stock received.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

