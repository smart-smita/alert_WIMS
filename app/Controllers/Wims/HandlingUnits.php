<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\HandlingUnitService;
use App\Services\Wims\HuLabelService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class HandlingUnits extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsHuList';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        $units = $db->table('wims_handling_units hu')
            ->select('hu.*, ht.name AS hu_type_name, pos.location_code, p.hu_no AS parent_hu_no')
            ->join('wims_hu_types ht', 'ht.id = hu.hu_type_id', 'left')
            ->join('wims_positions pos', 'pos.id = hu.current_position_id', 'left')
            ->join('wims_handling_units p', 'p.id = hu.parent_hu_id', 'left')
            ->where('hu.company_id', $ctx->companyId)
            ->orderBy('hu.id', 'DESC')
            ->get()
            ->getResultArray();

        $huTypes = $db->table('wims_hu_types')
            ->groupStart()->where('company_id', $ctx->companyId)->orWhere('company_id', 0)->groupEnd()
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $positions = $db->table('wims_positions')
            ->where('company_id', $ctx->companyId)
            ->orderBy('location_code', 'ASC')
            ->get()
            ->getResultArray();

        $products = $db->table('wims_products')
            ->where('company_id', $ctx->companyId)
            ->orderBy('sku', 'ASC')
            ->get()
            ->getResultArray();

        return view('Wims/hu/index', [
            'title'      => 'Handling Units',
            'units'      => $units,
            'huTypes'    => $huTypes,
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'positions'  => $positions,
            'products'   => $products,
            'statuses'   => HandlingUnitService::allStatuses(),
        ]);
    }

    public function store()
    {
        $post = $this->request->getPost();
        try {
            (new HandlingUnitService(Database::connect()))->createHandlingUnit([
                'warehouse_id'        => $post['warehouse_id'] ?? 0,
                'hu_type_id'          => $post['hu_type_id'] ?? 0,
                'hu_no'               => $post['hu_no'] ?? '',
                'current_position_id' => $post['current_position_id'] ?? null,
                'generate_sscc'       => !empty($post['generate_sscc']),
                'notes'               => $post['notes'] ?? null,
            ], TenantContext::current());
            return redirect()->to(base_url('wims/handling-units'))->with('success', 'Handling unit created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function addContent(int $huId)
    {
        $post = $this->request->getPost();
        try {
            (new HandlingUnitService(Database::connect()))->addContentItem($huId, $post, TenantContext::current());
            return redirect()->to(base_url('wims/handling-units/' . $huId . '/timeline'))->with('success', 'Item added to handling unit.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function scan()
    {
        $_SESSION['active_tag'] = 'WimsHuScan';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/hu/scan', [
            'title'     => 'HU Scan & Status',
            'positions' => $db->table('wims_positions')->where('company_id', $ctx->companyId)->orderBy('location_code', 'ASC')->get()->getResultArray(),
            'statuses'  => HandlingUnitService::allStatuses(),
            'recent'    => $db->table('wims_hu_movements m')
                ->select('m.*, hu.hu_no, tp.location_code AS to_location')
                ->join('wims_handling_units hu', 'hu.id = m.handling_unit_id', 'left')
                ->join('wims_positions tp', 'tp.id = m.to_position_id', 'left')
                ->where('m.company_id', $ctx->companyId)
                ->orderBy('m.id', 'DESC')
                ->limit(25)
                ->get()
                ->getResultArray(),
        ]);
    }

    public function processScan()
    {
        $post = $this->request->getPost();
        try {
            $res = (new HandlingUnitService(Database::connect()))->scanByCode(
                (string) ($post['scan_code'] ?? ''),
                !empty($post['to_position_id']) ? (int) $post['to_position_id'] : null,
                !empty($post['status']) ? (string) $post['status'] : null,
                !empty($post['notes']) ? (string) $post['notes'] : null,
                TenantContext::current()
            );
            $hu = $res['handling_unit'];
            return redirect()->to(base_url('wims/handling-units/scan'))
                ->with('success', "Scanned {$hu['hu_no']} ({$hu['status']}); moved children: {$res['moved_children']}.");
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function timeline(int $huId)
    {
        $_SESSION['active_tag'] = 'WimsHuList';
        $ctx = TenantContext::current();
        try {
            $data = (new HandlingUnitService(Database::connect()))->getHistoryTimeline($huId, $ctx->companyId);
            return view('Wims/hu/timeline', array_merge(['title' => 'HU History Timeline'], $data));
        } catch (DomainException $e) {
            return redirect()->to(base_url('wims/handling-units'))->with('error', $e->getMessage());
        }
    }

    public function nesting()
    {
        $_SESSION['active_tag'] = 'WimsHuNesting';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/hu/nesting', [
            'title'     => 'HU Nesting (Pack & Unpack)',
            'units'     => $db->table('wims_handling_units hu')
                ->select('hu.*, ht.name AS hu_type_name, p.hu_no AS parent_hu_no, pos.location_code')
                ->join('wims_hu_types ht', 'ht.id = hu.hu_type_id', 'left')
                ->join('wims_handling_units p', 'p.id = hu.parent_hu_id', 'left')
                ->join('wims_positions pos', 'pos.id = hu.current_position_id', 'left')
                ->where('hu.company_id', $ctx->companyId)
                ->orderBy('hu.id', 'DESC')
                ->get()
                ->getResultArray(),
            'positions' => $db->table('wims_positions')->where('company_id', $ctx->companyId)->orderBy('location_code', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function pack()
    {
        $post = $this->request->getPost();
        try {
            (new HandlingUnitService(Database::connect()))->packChildIntoParent(
                (int) ($post['child_hu_id'] ?? 0),
                (int) ($post['parent_hu_id'] ?? 0),
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/handling-units/nesting'))->with('success', 'Child HU packed into parent.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function unpack()
    {
        $post = $this->request->getPost();
        try {
            (new HandlingUnitService(Database::connect()))->unpackChild(
                (int) ($post['child_hu_id'] ?? 0),
                !empty($post['to_position_id']) ? (int) $post['to_position_id'] : null,
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/handling-units/nesting'))->with('success', 'Child HU unpacked.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function labels()
    {
        $_SESSION['active_tag'] = 'WimsHuLabels';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/hu/labels', [
            'title'     => 'HU Label Print',
            'units'     => $db->table('wims_handling_units')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'templates' => (new HuLabelService($db))->listTemplates($ctx->companyId),
            'jobs'      => $db->table('wims_label_print_jobs j')
                ->select('j.*, hu.hu_no, t.name AS template_name')
                ->join('wims_handling_units hu', 'hu.id = j.handling_unit_id', 'left')
                ->join('wims_label_templates t', 't.id = j.template_id', 'left')
                ->where('j.company_id', $ctx->companyId)
                ->orderBy('j.id', 'DESC')
                ->limit(20)
                ->get()
                ->getResultArray(),
            'preview'   => session()->getFlashdata('label_preview'),
        ]);
    }

    public function printLabel()
    {
        $post = $this->request->getPost();
        try {
            $job = (new HuLabelService(Database::connect()))->generateLabelJob(
                (int) ($post['handling_unit_id'] ?? 0),
                !empty($post['template_id']) ? (int) $post['template_id'] : null,
                (string) ($post['barcode_format'] ?? ''),
                (int) ($post['copies'] ?? 1),
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/handling-units/labels'))
                ->with('success', 'Label job #' . $job['job_id'] . ' generated.')
                ->with('label_preview', $job);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
