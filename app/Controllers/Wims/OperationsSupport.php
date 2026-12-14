<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\EquipmentService;
use App\Services\Wims\PeopleService;
use App\Services\Wims\TaskProductivityService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class OperationsSupport extends BaseController
{
    public function equipment()
    {
        $_SESSION['active_tag'] = 'WimsOpsEquipment';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/ops/equipment', [
            'title'      => 'Equipment Register',
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'types'      => $db->table('wims_equipment_types')->where('status', 'active')->orderBy('name', 'ASC')->get()->getResultArray(),
            'equipment'  => $db->table('wims_equipment e')
                ->select('e.*, et.name AS type_name')
                ->join('wims_equipment_types et', 'et.id = e.equipment_type_id', 'left')
                ->where('e.company_id', $ctx->companyId)
                ->orderBy('e.id', 'DESC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function storeEquipment()
    {
        $post = $this->request->getPost();
        try {
            (new EquipmentService(Database::connect()))->registerEquipment($post, TenantContext::current());
            return redirect()->to(base_url('wims/ops/equipment'))->with('success', 'Equipment registered.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function maintenanceCalendar()
    {
        $_SESSION['active_tag'] = 'WimsOpsMaintCal';
        $ctx = TenantContext::current();
        $db  = Database::connect();
        $svc = new EquipmentService($db);

        return view('Wims/ops/maintenance_calendar', [
            'title'     => 'Equipment Maintenance Calendar',
            'equipment' => $db->table('wims_equipment')->where('company_id', $ctx->companyId)->get()->getResultArray(),
            'alerts'    => $svc->getDueMaintenanceAlerts($ctx->companyId),
            'plans'     => $db->table('wims_equipment_maintenance_plans p')
                ->select('p.*, e.asset_code, e.name AS equipment_name')
                ->join('wims_equipment e', 'e.id = p.equipment_id', 'left')
                ->where('p.company_id', $ctx->companyId)
                ->orderBy('p.next_due_date', 'ASC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function storeMaintenancePlan()
    {
        $post = $this->request->getPost();
        try {
            (new EquipmentService(Database::connect()))->createMaintenancePlan($post, TenantContext::current());
            return redirect()->to(base_url('wims/ops/maintenance-calendar'))->with('success', 'Maintenance plan scheduled.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function employees()
    {
        $_SESSION['active_tag'] = 'WimsOpsEmployees';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/ops/employees', [
            'title'       => 'Employees & Departments',
            'warehouses'  => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'departments' => $db->table('wims_departments')->where('company_id', $ctx->companyId)->get()->getResultArray(),
            'shifts'      => $db->table('wims_shifts')->where('company_id', $ctx->companyId)->get()->getResultArray(),
            'employees'   => (new PeopleService($db))->listEmployees($ctx),
        ]);
    }

    public function storeEmployee()
    {
        $post = $this->request->getPost();
        try {
            (new PeopleService(Database::connect()))->createEmployee($post, TenantContext::current());
            return redirect()->to(base_url('wims/ops/employees'))->with('success', 'Employee saved.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function shifts()
    {
        $_SESSION['active_tag'] = 'WimsOpsShifts';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/ops/shifts', [
            'title'      => 'Shifts & Weekly Off',
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'shifts'     => $db->table('wims_shifts')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function storeShift()
    {
        $post = $this->request->getPost();
        try {
            (new PeopleService(Database::connect()))->createShift($post, TenantContext::current());
            return redirect()->to(base_url('wims/ops/shifts'))->with('success', 'Shift created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function attendance()
    {
        $_SESSION['active_tag'] = 'WimsOpsAttendance';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/ops/attendance', [
            'title'     => 'Attendance & Breaks',
            'employees' => (new PeopleService($db))->listEmployees($ctx),
            'logs'      => $db->table('wims_attendance_logs a')
                ->select('a.*, e.employee_code, e.full_name')
                ->join('wims_employees e', 'e.id = a.employee_id', 'left')
                ->where('a.company_id', $ctx->companyId)
                ->orderBy('a.id', 'DESC')
                ->limit(50)
                ->get()
                ->getResultArray(),
        ]);
    }

    public function checkIn()
    {
        $post = $this->request->getPost();
        try {
            (new PeopleService(Database::connect()))->checkIn(
                (int) ($post['employee_id'] ?? 0),
                (string) ($post['check_in_at'] ?: gmdate('Y-m-d H:i:s')),
                !empty($post['lat']) ? (float) $post['lat'] : null,
                !empty($post['lng']) ? (float) $post['lng'] : null,
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/ops/attendance'))->with('success', 'Checked in.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function checkOut()
    {
        $post = $this->request->getPost();
        try {
            (new PeopleService(Database::connect()))->checkOut(
                (int) ($post['employee_id'] ?? 0),
                (string) ($post['check_out_at'] ?: gmdate('Y-m-d H:i:s')),
                (int) ($post['break_minutes'] ?? 0),
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/ops/attendance'))->with('success', 'Checked out.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function corrections()
    {
        $_SESSION['active_tag'] = 'WimsOpsCorrections';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/ops/corrections', [
            'title'       => 'Attendance Corrections',
            'logs'        => $db->table('wims_attendance_logs a')
                ->select('a.*, e.full_name')
                ->join('wims_employees e', 'e.id = a.employee_id', 'left')
                ->where('a.company_id', $ctx->companyId)
                ->orderBy('a.id', 'DESC')
                ->limit(30)
                ->get()
                ->getResultArray(),
            'corrections' => $db->table('wims_attendance_corrections c')
                ->select('c.*, e.full_name')
                ->join('wims_employees e', 'e.id = c.employee_id', 'left')
                ->where('c.company_id', $ctx->companyId)
                ->orderBy('c.id', 'DESC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function storeCorrection()
    {
        $post = $this->request->getPost();
        try {
            (new PeopleService(Database::connect()))->requestCorrection(
                (int) ($post['attendance_log_id'] ?? 0),
                $post['requested_check_in_at'] ?: null,
                $post['requested_check_out_at'] ?: null,
                (string) ($post['reason'] ?? ''),
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/ops/corrections'))->with('success', 'Correction requested.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function approveCorrection(int $id)
    {
        try {
            (new PeopleService(Database::connect()))->approveCorrection($id, true, TenantContext::current());
            return redirect()->to(base_url('wims/ops/corrections'))->with('success', 'Correction approved.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function tasks()
    {
        $_SESSION['active_tag'] = 'WimsOpsTasks';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/ops/tasks', [
            'title'      => 'Operations Task Board',
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'employees'  => (new PeopleService($db))->listEmployees($ctx),
            'taskTypes'  => TaskProductivityService::TASK_TYPES,
            'tasks'      => $db->table('wims_operations_tasks t')
                ->select('t.*, e.full_name AS employee_name')
                ->join('wims_employees e', 'e.id = t.assigned_employee_id', 'left')
                ->where('t.company_id', $ctx->companyId)
                ->orderBy('t.id', 'DESC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function storeTask()
    {
        $post = $this->request->getPost();
        try {
            (new TaskProductivityService(Database::connect()))->createTask($post, TenantContext::current());
            return redirect()->to(base_url('wims/ops/tasks'))->with('success', 'Task assigned.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function productivity()
    {
        $_SESSION['active_tag'] = 'WimsOpsProductivity';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/ops/productivity', [
            'title'   => 'Productivity & Monthly Attendance',
            'summary' => (new TaskProductivityService($db))->getProductivitySummary($ctx->companyId),
            'monthly' => (new PeopleService($db))->getMonthlyReport($ctx->companyId, gmdate('Y-m')),
        ]);
    }
}
