<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\AllocationService;
use App\Services\Wims\ClientService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class Clients extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsClients';
        return view('Wims/clients/index', [
            'title'   => 'Clients',
            'clients' => (new ClientService(Database::connect()))->listForUser(TenantContext::current()),
        ]);
    }

    public function store()
    {
        try {
            (new ClientService(Database::connect()))->create($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/clients'))->with('success', 'Client created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function contracts()
    {
        $_SESSION['active_tag'] = 'WimsContracts';
        $ctx = TenantContext::current();
        $db  = Database::connect();
        $svc = new ClientService($db);

        return view('Wims/clients/contracts', [
            'title'      => 'Client Contracts',
            'contracts'  => $svc->listContracts($ctx),
            'clients'    => $svc->listForUser($ctx),
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
        ]);
    }

    public function storeContract()
    {
        try {
            (new ClientService(Database::connect()))->createContract($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/client-contracts'))->with('success', 'Contract created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function allocations()
    {
        $_SESSION['active_tag'] = 'WimsAllocations';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/clients/allocations', [
            'title'       => 'Space Allocations',
            'allocations' => (new AllocationService($db))->listAllocations($ctx),
            'clients'     => (new ClientService($db))->listForUser($ctx),
            'warehouses'  => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
        ]);
    }

    public function storeAllocation()
    {
        try {
            (new AllocationService(Database::connect()))->createAllocation($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/space-allocations'))->with('success', 'Space allocation saved.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function utilisation()
    {
        $_SESSION['active_tag'] = 'WimsUtilisation';
        $ctx        = TenantContext::current();
        $db         = Database::connect();
        $clients    = (new ClientService($db))->listForUser($ctx);
        $warehouses = (new WarehouseMasterService($db))->listForCompany($ctx->companyId);

        $clientId = (int) ($this->request->getGet('client_id') ?? ($clients[0]['id'] ?? 0));
        $whId     = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        $measures = null;
        if ($clientId > 0 && $whId > 0) {
            try {
                $measures = (new AllocationService($db))->calculateSevenMeasures($ctx, $clientId, $whId);
            } catch (DomainException $e) {
                session()->setFlashdata('error', $e->getMessage());
            }
        }

        return view('Wims/clients/utilisation', [
            'title'      => 'Client Space Utilisation',
            'clients'    => $clients,
            'warehouses' => $warehouses,
            'clientId'   => $clientId,
            'whId'       => $whId,
            'measures'   => $measures,
        ]);
    }
}

