<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\Seeder;

class WimsSecuritySeeder extends Seeder
{
    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $permissions = [
            ['companies.company.view', 'companies', 'company', 'view', 'View companies'],
            ['companies.company.create', 'companies', 'company', 'create', 'Create companies'],
            ['companies.company.update', 'companies', 'company', 'update', 'Update companies'],
            ['companies.company.deactivate', 'companies', 'company', 'deactivate', 'Deactivate companies'],

            ['users.user.view', 'users', 'user', 'view', 'View users'],
            ['users.user.create', 'users', 'user', 'create', 'Create users'],
            ['users.user.update', 'users', 'user', 'update', 'Update users'],
            ['users.user.deactivate', 'users', 'user', 'deactivate', 'Deactivate users'],

            ['roles.role.view', 'roles', 'role', 'view', 'View roles and permissions'],
            ['roles.role.update', 'roles', 'role', 'update', 'Edit role permissions'],
            ['permissions.permission.view', 'permissions', 'permission', 'view', 'View permission catalog'],

            ['audit.log.view', 'audit', 'log', 'view', 'View audit logs'],

            ['warehouses.warehouse.view', 'warehouses', 'warehouse', 'view', 'View warehouses'],
            ['warehouses.warehouse.create', 'warehouses', 'warehouse', 'create', 'Create warehouses'],
            ['warehouses.warehouse.update', 'warehouses', 'warehouse', 'update', 'Update warehouses'],
            ['racks.rack.view', 'racks', 'rack', 'view', 'View racks and map'],
            ['racks.rack.create', 'racks', 'rack', 'create', 'Create racks'],
            ['racks.safety.clear', 'racks', 'safety', 'clear', 'Clear rack safety block'],
            ['racks.safety.view', 'racks', 'safety', 'view', 'View rack safety inspections, damage and maintenance'],
            ['racks.safety.inspect', 'racks', 'safety', 'inspect', 'Create templates, schedule and execute rack inspections'],
            ['racks.safety.report_damage', 'racks', 'safety', 'report_damage', 'Report rack or position damage'],
            ['racks.safety.maintenance', 'racks', 'safety', 'maintenance', 'Assign and complete rack maintenance repairs'],

            ['products.product.view', 'products', 'product', 'view', 'View products'],
            ['products.product.create', 'products', 'product', 'create', 'Create products'],
            ['products.product.update', 'products', 'product', 'update', 'Update products'],

            ['inventory.stock.view', 'inventory', 'stock', 'view', 'View stock balances and ledger'],
            ['inventory.receipt.create', 'inventory', 'receipt', 'create', 'Receive stock'],
            ['inventory.transfer.create', 'inventory', 'transfer', 'create', 'Transfer stock'],
            ['inventory.dispatch.create', 'inventory', 'dispatch', 'create', 'Dispatch stock'],
            ['inventory.adjustment.create', 'inventory', 'adjustment', 'create', 'Request stock adjustment'],
            ['inventory.adjustment.approve', 'inventory', 'adjustment', 'approve', 'Approve stock adjustment'],
            ['inventory.expired.override', 'inventory', 'expired', 'override', 'Approve expired stock exception'],

            ['clients.client.view', 'clients', 'client', 'view', 'View clients and contracts'],
            ['clients.client.create', 'clients', 'client', 'create', 'Create clients and contracts'],
            ['allocations.space.view', 'allocations', 'space', 'view', 'View space allocations and utilisation'],
            ['allocations.space.create', 'allocations', 'space', 'create', 'Create space allocations and reservations'],
            ['allocations.space.approve', 'allocations', 'space', 'approve', 'Approve space override requests'],

            ['hu.unit.view', 'hu', 'unit', 'view', 'View handling units and movements'],
            ['hu.unit.create', 'hu', 'unit', 'create', 'Create handling units and contents'],
            ['hu.unit.update', 'hu', 'unit', 'update', 'Update handling unit status or move'],
            ['hu.unit.scan', 'hu', 'unit', 'scan', 'Scan handling units'],
            ['hu.unit.pack', 'hu', 'unit', 'pack', 'Pack and unpack nested handling units'],
            ['hu.label.print', 'hu', 'label', 'print', 'Print handling unit barcode and QR labels'],

            ['ops.equipment.view', 'ops', 'equipment', 'view', 'View equipment and maintenance calendar'],
            ['ops.equipment.manage', 'ops', 'equipment', 'manage', 'Register, assign and maintain equipment'],
            ['ops.people.view', 'ops', 'people', 'view', 'View employees, shifts and attendance'],
            ['ops.people.manage', 'ops', 'people', 'manage', 'Manage employees and shifts'],
            ['ops.attendance.checkin', 'ops', 'attendance', 'checkin', 'Check in/out and request attendance corrections'],
            ['ops.attendance.approve', 'ops', 'attendance', 'approve', 'Approve attendance corrections and leave'],
            ['ops.task.view', 'ops', 'task', 'view', 'View operations task board and productivity'],
            ['ops.task.manage', 'ops', 'task', 'manage', 'Create, assign and cancel operations tasks'],
            ['ops.task.execute', 'ops', 'task', 'execute', 'Start and complete assigned operations tasks'],
            ['ops.task.verify', 'ops', 'task', 'verify', 'Verify or reject completed operations tasks'],

            ['billing.rate.view', 'billing', 'rate', 'view', 'View rate cards and taxes'],
            ['billing.rate.manage', 'billing', 'rate', 'manage', 'Manage rate cards and tax rules'],
            ['billing.invoice.view', 'billing', 'invoice', 'view', 'View invoices and payments'],
            ['billing.invoice.create', 'billing', 'invoice', 'create', 'Generate and review draft invoices'],
            ['billing.invoice.approve', 'billing', 'invoice', 'approve', 'Approve and issue invoices'],
            ['billing.payment.create', 'billing', 'payment', 'create', 'Record and allocate client payments'],
            ['reports.report.view', 'reports', 'report', 'view', 'View dashboard KPIs and operational reports'],
            ['reports.report.export', 'reports', 'report', 'export', 'Export reports to Excel and PDF'],
        ];

        $permIds = [];
        foreach ($permissions as [$code, $mod, $res, $act, $desc]) {
            $existing = $this->db->table('wims_permissions')->where('code', $code)->get()->getRowArray();
            if ($existing) {
                $permIds[$code] = (int) $existing['id'];
            } else {
                $this->db->table('wims_permissions')->insert([
                    'code'        => $code,
                    'module'      => $mod,
                    'resource'    => $res,
                    'action'      => $act,
                    'description' => $desc,
                    'created_at'  => $now,
                ]);
                $permIds[$code] = (int) $this->db->insertID();
            }
        }

        $roles = [
            ['super_admin', 'Super Admin', 1, 0, array_keys($permIds)],
            ['company_admin', 'Company Admin', 1, 0, array_values(array_filter(array_keys($permIds), static fn (string $c): bool => !str_starts_with($c, 'companies.company.create') && !str_starts_with($c, 'companies.company.deactivate')))],
            ['warehouse_manager', 'Warehouse Manager', 1, 0, [
                'users.user.view', 'roles.role.view', 'audit.log.view',
                'warehouses.warehouse.view', 'warehouses.warehouse.create', 'warehouses.warehouse.update',
                'racks.rack.view', 'racks.rack.create', 'racks.safety.clear',
                'racks.safety.view', 'racks.safety.inspect', 'racks.safety.report_damage', 'racks.safety.maintenance',
                'products.product.view', 'products.product.create', 'products.product.update',
                'inventory.stock.view', 'inventory.receipt.create', 'inventory.transfer.create',
                'inventory.dispatch.create', 'inventory.adjustment.approve',
                'hu.unit.view', 'hu.unit.create', 'hu.unit.update', 'hu.unit.scan', 'hu.unit.pack', 'hu.label.print',
                'ops.equipment.view', 'ops.equipment.manage', 'ops.people.view', 'ops.people.manage',
                'ops.attendance.checkin', 'ops.attendance.approve', 'ops.task.view', 'ops.task.manage', 'ops.task.verify',
                'billing.rate.view', 'billing.rate.manage', 'billing.invoice.view', 'billing.invoice.create',
                'billing.invoice.approve', 'billing.payment.create', 'reports.report.view', 'reports.report.export',
            ]],
            ['supervisor', 'Supervisor', 1, 0, [
                'warehouses.warehouse.view', 'racks.rack.view',
                'racks.safety.view', 'racks.safety.inspect', 'racks.safety.report_damage', 'racks.safety.maintenance',
                'products.product.view', 'products.product.create',
                'inventory.stock.view', 'inventory.receipt.create', 'inventory.transfer.create', 'inventory.dispatch.create',
                'hu.unit.view', 'hu.unit.create', 'hu.unit.update', 'hu.unit.scan', 'hu.unit.pack', 'hu.label.print',
                'ops.equipment.view', 'ops.equipment.manage', 'ops.people.view', 'ops.attendance.approve',
                'ops.task.view', 'ops.task.manage', 'ops.task.verify',
            ]],
            ['inventory_executive', 'Inventory Executive', 1, 0, [
                'warehouses.warehouse.view', 'racks.rack.view',
                'racks.safety.view', 'racks.safety.report_damage',
                'products.product.view', 'products.product.create', 'products.product.update',
                'inventory.stock.view', 'inventory.receipt.create', 'inventory.transfer.create', 'inventory.adjustment.create',
                'hu.unit.view', 'hu.unit.create', 'hu.unit.update', 'hu.unit.scan', 'hu.unit.pack', 'hu.label.print',
            ]],
            ['hr_manager', 'HR Manager', 1, 0, [
                'users.user.view', 'users.user.create', 'users.user.update',
                'ops.people.view', 'ops.people.manage', 'ops.attendance.approve',
            ]],
            ['operator', 'Operator', 1, 0, [
                'warehouses.warehouse.view', 'racks.rack.view', 'products.product.view',
                'racks.safety.view', 'racks.safety.inspect', 'racks.safety.report_damage',
                'inventory.stock.view', 'inventory.receipt.create', 'inventory.transfer.create', 'inventory.dispatch.create',
                'hu.unit.view', 'hu.unit.scan', 'hu.unit.pack', 'hu.label.print',
                'ops.equipment.view', 'ops.attendance.checkin', 'ops.task.view', 'ops.task.execute',
            ]],
            ['auditor', 'Auditor', 1, 1, [
                'companies.company.view', 'users.user.view', 'roles.role.view', 'permissions.permission.view',
                'audit.log.view', 'warehouses.warehouse.view', 'racks.rack.view', 'racks.safety.view', 'products.product.view', 'inventory.stock.view',
                'hu.unit.view', 'ops.equipment.view', 'ops.people.view', 'ops.task.view',
                'billing.rate.view', 'billing.invoice.view', 'reports.report.view',
            ]],
        ];

        foreach ($roles as [$code, $name, $isSystem, $isReadOnly, $rolePerms]) {
            $existing = $this->db->table('wims_roles')->where('company_id', 0)->where('code', $code)->get()->getRowArray();
            if ($existing) {
                $roleId = (int) $existing['id'];
            } else {
                $this->db->table('wims_roles')->insert([
                    'company_id'   => 0,
                    'code'         => $code,
                    'name'         => $name,
                    'is_system'    => $isSystem,
                    'is_read_only' => $isReadOnly,
                    'status'       => WimsStatus::ACTIVE,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
                $roleId = (int) $this->db->insertID();
            }

            foreach ($rolePerms as $permCode) {
                if (!isset($permIds[$permCode])) {
                    continue;
                }
                $exists = $this->db->table('wims_role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permIds[$permCode])
                    ->countAllResults();
                if ($exists === 0) {
                    $this->db->table('wims_role_permissions')->insert([
                        'role_id'       => $roleId,
                        'permission_id' => $permIds[$permCode],
                        'created_at'    => $now,
                    ]);
                }
            }
        }
    }
}

