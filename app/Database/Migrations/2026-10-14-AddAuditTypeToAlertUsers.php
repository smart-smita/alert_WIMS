<?php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAuditTypeToAlertUsers extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('alert_users') || $this->db->fieldExists('audit_type', 'alert_users')) {
            return;
        }
        $fields = [
            'audit_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
                'default'    => 'Both',
                'comment'    => 'OE, HSE, or Both'
            ],
        ];
        $this->forge->addColumn('alert_users', $fields);
    }

    public function down()
    {
        if ($this->db->tableExists('alert_users') && $this->db->fieldExists('audit_type', 'alert_users')) {
            $this->forge->dropColumn('alert_users', 'audit_type');
        }
    }
}
?>
