<?php

namespace App\Controllers\Wims;

class Products extends WimsBaseController
{
    public function index()
    {
        $_SESSION['active_btn'] = 'WIMS';
        $_SESSION['active_tag'] = 'WimsProducts';

        $products = $this->db->table('wims_products')->orderBy('id', 'DESC')->get()->getResultArray();
        $clients = $this->db->tableExists('alert_client')
            ? $this->db->table('alert_client')->select('client_name')->where('status', 1)->orderBy('client_name', 'ASC')->get()->getResultArray()
            : [];

        return view('Wims/products', [
            'title'    => 'Products & SKU Master',
            'products' => $products,
            'clients'  => $clients,
        ]);
    }

    public function store()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canManageProducts())) {
            return $resp;
        }
        $sku  = strtoupper(trim((string) $this->request->getPost('sku')));
        $name = trim((string) $this->request->getPost('product_name'));
        if ($sku === '' || $name === '') {
            return redirect()->back()->with('error', 'SKU and Product Name are required.');
        }

        $exists = $this->db->table('wims_products')->where('sku', $sku)->countAllResults();
        if ($exists > 0) {
            return redirect()->back()->with('error', "SKU {$sku} already exists.");
        }

        $this->db->table('wims_products')->insert([
            'sku'             => $sku,
            'gtin'            => trim((string) $this->request->getPost('gtin')) ?: null,
            'product_name'    => $name,
            'category'        => trim((string) $this->request->getPost('category')) ?: null,
            'uom'             => trim((string) $this->request->getPost('uom')) ?: 'PCS',
            'weight_kg'       => (float) ($this->request->getPost('weight_kg') ?: 1),
            'is_fragile'      => $this->request->getPost('is_fragile') ? 1 : 0,
            'is_hazardous'    => $this->request->getPost('is_hazardous') ? 1 : 0,
            'requires_expiry' => $this->request->getPost('requires_expiry') ? 1 : 0,
            'min_stock_alert' => (float) ($this->request->getPost('min_stock_alert') ?: 10),
            'client_name'     => trim((string) $this->request->getPost('client_name')) ?: null,
            'handling_notes'  => trim((string) $this->request->getPost('handling_notes')) ?: null,
            'status'          => 1,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('wims/products'))->with('success', "Product {$sku} created.");
    }
}

