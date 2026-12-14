<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\OutboundAllocationService;
use App\Services\Wims\OutboundService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class Outbound extends BaseController
{
    public function orders()
    {
        $_SESSION['active_tag'] = 'WimsOutboundOrders';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/outbound/orders', [
            'title'      => 'Dispatch Orders',
            'orders'     => $db->table('wims_dispatch_orders')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'products'   => $db->table('wims_products')->where('company_id', $ctx->companyId)->orderBy('sku', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function storeOrder()
    {
        $post = $this->request->getPost();
        try {
            (new OutboundService(Database::connect()))->createOrder([
                'warehouse_id'        => $post['warehouse_id'] ?? 0,
                'customer_name'       => $post['customer_name'] ?? '',
                'destination_address' => $post['destination_address'] ?? '',
                'items'               => [['product_id' => $post['product_id'] ?? 0, 'qty' => $post['qty'] ?? 0]],
            ], TenantContext::current());
            return redirect()->to(base_url('wims/outbound/orders'))->with('success', 'Dispatch order created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function allocate(int $orderId)
    {
        $ctx = TenantContext::current();
        try {
            (new OutboundAllocationService(Database::connect()))->allocateOrder($orderId, 'web-alloc-' . $orderId . '-' . bin2hex(random_bytes(3)), $ctx);
            return redirect()->to(base_url('wims/outbound/picking'))->with('success', 'Stock allocated (FEFO/FIFO) and pick list generated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function picking()
    {
        $_SESSION['active_tag'] = 'WimsOutboundPicking';
        $ctx   = TenantContext::current();
        $db    = Database::connect();
        $lines = $db->table('wims_pick_lines l')
            ->select('l.*, pl.pick_list_no, p.sku, p.product_name, pos.location_code')
            ->join('wims_pick_lists pl', 'pl.id = l.pick_list_id', 'left')
            ->join('wims_products p', 'p.id = l.product_id', 'left')
            ->join('wims_positions pos', 'pos.id = l.from_position_id', 'left')
            ->where('l.company_id', $ctx->companyId)
            ->orderBy('l.id', 'DESC')
            ->get()->getResultArray();

        return view('Wims/outbound/picking', [
            'title' => 'Pick Lists & Scan Confirm',
            'lines' => $lines,
        ]);
    }

    public function confirmPick(int $pickLineId)
    {
        $ctx = TenantContext::current();
        try {
            (new OutboundService(Database::connect()))->confirmPickLine(
                $pickLineId,
                (string) $this->request->getPost('location_code'),
                (int) $this->request->getPost('product_id'),
                (float) $this->request->getPost('picked_qty'),
                'web-pick-' . $pickLineId . '-' . bin2hex(random_bytes(3)),
                $ctx
            );
            return redirect()->to(base_url('wims/outbound/picking'))->with('success', 'Pick confirmed.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function packing()
    {
        $_SESSION['active_tag'] = 'WimsOutboundPacking';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/outbound/packing', [
            'title'    => 'Packing & Labels',
            'orders'   => $db->table('wims_dispatch_orders')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'packages' => $db->table('wims_packages')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function packOrder(int $orderId)
    {
        $ctx = TenantContext::current();
        try {
            (new OutboundService(Database::connect()))->packOrder($orderId, $this->request->getPost(), 'web-pack-' . $orderId . '-' . bin2hex(random_bytes(3)), $ctx);
            return redirect()->to(base_url('wims/outbound/packing'))->with('success', 'Order packed.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function loading()
    {
        $_SESSION['active_tag'] = 'WimsOutboundLoading';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/outbound/loading', [
            'title'  => 'Vehicle Loading & Gate-Out',
            'orders' => $db->table('wims_dispatch_orders')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'logs'   => $db->table('wims_gate_out_logs')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function loadVehicle(int $orderId)
    {
        try {
            (new OutboundService(Database::connect()))->loadVehicle($orderId, $this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/outbound/loading'))->with('success', 'Vehicle loaded.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function gateOut(int $orderId)
    {
        $ctx = TenantContext::current();
        try {
            (new OutboundService(Database::connect()))->gateOut($orderId, 'web-gout-' . $orderId . '-' . bin2hex(random_bytes(3)), $ctx);
            return redirect()->to(base_url('wims/outbound/loading'))->with('success', 'Gate-out complete and stock dispatched.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function document(int $orderId)
    {
        $ctx   = TenantContext::current();
        $db    = Database::connect();
        $order = $db->table('wims_dispatch_orders')->where('company_id', $ctx->companyId)->where('id', $orderId)->get()->getRowArray();
        if (!$order) {
            return redirect()->to(base_url('wims/outbound/orders'))->with('error', 'Order not found.');
        }
        $items = $db->table('wims_dispatch_items i')
            ->select('i.*, p.sku, p.product_name')
            ->join('wims_products p', 'p.id = i.product_id', 'left')
            ->where('i.dispatch_order_id', $orderId)
            ->get()->getResultArray();

        return view('Wims/outbound/document', [
            'title' => 'Dispatch Document - ' . $order['order_no'],
            'order' => $order,
            'items' => $items,
        ]);
    }
}
