<?php

declare(strict_types=1);

namespace App\Commands;

use App\Services\Wims\AuditService;
use App\Services\Wims\ExpiryColourService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class WimsExpiryScan extends BaseCommand
{
    protected $group       = 'WIMS';
    protected $name        = 'wims:expiry-scan';
    protected $description = 'Scans batches for expiry colour changes, quarantines expired batches, and creates quarantine move tasks.';

    public function run(array $params): void
    {
        $db        = Database::connect();
        $colourSvc = new ExpiryColourService($db);
        $audit     = new AuditService($db);
        $now       = gmdate('Y-m-d H:i:s');

        $batches = $db->table('wims_product_batches b')
            ->select('b.*, p.category_id, p.client_id')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->where('b.status', 'active')
            ->where('b.expiry_date IS NOT NULL', null, false)
            ->get()->getResultArray();

        $quarantinedCount = 0;
        $notifiedCount    = 0;

        foreach ($batches as $b) {
            $companyId  = (int) $b['company_id'];
            $batchId    = (int) $b['id'];
            $thresholds = $colourSvc->resolveThresholds($companyId, (int) $b['product_id'], $b['category_id'] ? (int) $b['category_id'] : null, $b['client_id'] ? (int) $b['client_id'] : null);
            $eval       = $colourSvc->evaluate($b['expiry_date'], $thresholds);

            if ($eval['colour'] !== $b['last_notified_colour']) {
                $db->table('wims_product_batches')->where('id', $batchId)->update([
                    'last_notified_colour' => $eval['colour'],
                    'updated_at'           => $now,
                ]);
                $audit->record($companyId, null, 'expiry_colour_change', 'product_batch', (string) $batchId, ['colour' => $b['last_notified_colour']], $eval, '127.0.0.1', 'cron-expiry');
                $notifiedCount++;
            }

            if ($eval['is_expired']) {
                $db->table('wims_product_batches')->where('id', $batchId)->update([
                    'status'         => 'quarantined',
                    'quarantined_at' => $now,
                    'updated_at'     => $now,
                ]);

                if ($db->tableExists('wims_relocation_requests')) {
                    $db->table('wims_relocation_requests')->insert([
                        'company_id'        => $companyId,
                        'warehouse_id'      => 0,
                        'layout_version_id' => 0,
                        'status'            => 'pending',
                        'reason'            => 'Expired batch quarantine move: ' . $b['batch_no'],
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                }
                $quarantinedCount++;
            }
        }

        CLI::write("Expiry scan complete: {$notifiedCount} colour changes, {$quarantinedCount} quarantined.", 'green');
    }
}

