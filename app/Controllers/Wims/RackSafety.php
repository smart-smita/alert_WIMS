<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\RackSafetyService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class RackSafety extends BaseController
{
    public function templates()
    {
        $_SESSION['active_tag'] = 'WimsSafetyTemplates';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/safety/templates', [
            'title'     => 'Inspection Templates',
            'templates' => $db->table('wims_inspection_templates')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function storeTemplate()
    {
        $post = $this->request->getPost();
        try {
            $questions = [];
            if (!empty($post['question_text'])) {
                $questions[] = [
                    'question_text'          => $post['question_text'],
                    'default_severity'       => $post['default_severity'] ?? 'Medium',
                    'requires_photo_on_fail' => 1,
                    'is_required'            => 1,
                ];
            }
            (new RackSafetyService(Database::connect()))->createTemplate([
                'code'           => $post['code'] ?? '',
                'name'           => $post['name'] ?? '',
                'frequency_days' => $post['frequency_days'] ?? 30,
                'description'    => $post['description'] ?? null,
                'questions'      => $questions,
            ], TenantContext::current());
            return redirect()->to(base_url('wims/safety/templates'))->with('success', 'Inspection template created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function schedule()
    {
        $_SESSION['active_tag'] = 'WimsSafetySchedule';
        $ctx     = TenantContext::current();
        $db      = Database::connect();
        $service = new RackSafetyService($db);
        $service->markOverdueInspections($ctx->companyId);

        return view('Wims/safety/schedule', [
            'title'       => 'Inspection Schedule',
            'warehouses'  => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'racks'       => $db->table('wims_racks')->where('company_id', $ctx->companyId)->orderBy('rack_code', 'ASC')->get()->getResultArray(),
            'templates'   => $db->table('wims_inspection_templates')->where('company_id', $ctx->companyId)->get()->getResultArray(),
            'inspections' => $db->table('wims_rack_inspections i')
                ->select('i.*, r.rack_code, t.name AS template_name')
                ->join('wims_racks r', 'r.id = i.rack_id', 'left')
                ->join('wims_inspection_templates t', 't.id = i.template_id', 'left')
                ->where('i.company_id', $ctx->companyId)
                ->orderBy('i.id', 'DESC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function storeSchedule()
    {
        $post = $this->request->getPost();
        try {
            (new RackSafetyService(Database::connect()))->scheduleInspection($post, TenantContext::current());
            return redirect()->to(base_url('wims/safety/schedule'))->with('success', 'Inspection scheduled.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function execute()
    {
        $_SESSION['active_tag'] = 'WimsSafetyExecute';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/safety/execute', [
            'title'      => 'Execute Rack Inspection (Offline-Ready)',
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'racks'      => $db->table('wims_racks')->where('company_id', $ctx->companyId)->orderBy('rack_code', 'ASC')->get()->getResultArray(),
            'positions'  => $db->table('wims_positions')->where('company_id', $ctx->companyId)->orderBy('location_code', 'ASC')->get()->getResultArray(),
            'templates'  => $db->table('wims_inspection_templates')->where('company_id', $ctx->companyId)->get()->getResultArray(),
            'severities' => RackSafetyService::severities(),
        ]);
    }

    public function damage()
    {
        $_SESSION['active_tag'] = 'WimsSafetyDamage';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/safety/damage', [
            'title'      => 'Rack Damage Reports',
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'racks'      => $db->table('wims_racks')->where('company_id', $ctx->companyId)->orderBy('rack_code', 'ASC')->get()->getResultArray(),
            'positions'  => $db->table('wims_positions')->where('company_id', $ctx->companyId)->orderBy('location_code', 'ASC')->get()->getResultArray(),
            'severities' => RackSafetyService::severities(),
            'reports'    => $db->table('wims_damage_reports d')
                ->select('d.*, r.rack_code, p.location_code')
                ->join('wims_racks r', 'r.id = d.rack_id', 'left')
                ->join('wims_positions p', 'p.id = d.position_id', 'left')
                ->where('d.company_id', $ctx->companyId)
                ->orderBy('d.id', 'DESC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function storeDamage()
    {
        $post = $this->request->getPost();
        try {
            (new RackSafetyService(Database::connect()))->reportDamage($post, TenantContext::current());
            return redirect()->to(base_url('wims/safety/damage'))->with('success', 'Damage report submitted.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function actions()
    {
        $_SESSION['active_tag'] = 'WimsSafetyActions';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/safety/actions', [
            'title'   => 'Corrective Actions',
            'actions' => $db->table('wims_corrective_actions a')
                ->select('a.*, r.rack_code, p.location_code')
                ->join('wims_racks r', 'r.id = a.rack_id', 'left')
                ->join('wims_positions p', 'p.id = a.position_id', 'left')
                ->where('a.company_id', $ctx->companyId)
                ->orderBy('a.id', 'DESC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function maintenance()
    {
        $_SESSION['active_tag'] = 'WimsSafetyMaintenance';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/safety/maintenance', [
            'title'      => 'Rack Maintenance & Safety Clearance',
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'racks'      => $db->table('wims_racks')->where('company_id', $ctx->companyId)->orderBy('rack_code', 'ASC')->get()->getResultArray(),
            'orders'     => $db->table('wims_rack_maintenance m')
                ->select('m.*, r.rack_code, r.inspection_status AS rack_status')
                ->join('wims_racks r', 'r.id = m.rack_id', 'left')
                ->where('m.company_id', $ctx->companyId)
                ->orderBy('m.id', 'DESC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function storeMaintenance()
    {
        $post = $this->request->getPost();
        try {
            (new RackSafetyService(Database::connect()))->assignMaintenance($post, TenantContext::current());
            return redirect()->to(base_url('wims/safety/maintenance'))->with('success', 'Maintenance work order created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function completeMaintenance(int $id)
    {
        $post = $this->request->getPost();
        try {
            (new RackSafetyService(Database::connect()))->completeMaintenance($id, $post, TenantContext::current());
            return redirect()->to(base_url('wims/safety/maintenance'))->with('success', 'Repair completed. Safety block remains until cleared by an authorised user.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function clearBlock(int $rackId)
    {
        $post = $this->request->getPost();
        try {
            (new RackSafetyService(Database::connect()))->clearSafetyBlock(
                $rackId,
                !empty($post['position_id']) ? (int) $post['position_id'] : null,
                (string) ($post['reason'] ?? ''),
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/safety/history'))->with('success', 'Safety block cleared and recorded in rack status history.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function history()
    {
        $_SESSION['active_tag'] = 'WimsSafetyHistory';
        $ctx   = TenantContext::current();
        $db    = Database::connect();
        $token = trim((string) ($this->request->getGet('qr') ?? ''));
        $qrRes = null;
        if ($token !== '') {
            try {
                $qrRes = (new RackSafetyService($db))->resolveQrToken($token, $ctx->companyId);
            } catch (DomainException $e) {
                session()->setFlashdata('error', $e->getMessage());
            }
        }

        return view('Wims/safety/history', [
            'title'   => 'Rack Status History & QR Lookup',
            'qrRes'   => $qrRes,
            'history' => $db->table('wims_rack_status_history h')
                ->select('h.*, r.rack_code, p.location_code')
                ->join('wims_racks r', 'r.id = h.rack_id', 'left')
                ->join('wims_positions p', 'p.id = h.position_id', 'left')
                ->where('h.company_id', $ctx->companyId)
                ->orderBy('h.id', 'DESC')
                ->limit(50)
                ->get()
                ->getResultArray(),
        ]);
    }
}
