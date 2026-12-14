<?php

declare(strict_types=1);

namespace App\Commands;

use App\Services\Wims\BillingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class WimsUtilizationSnapshot extends BaseCommand
{
    protected $group       = 'wims';
    protected $name        = 'wims:utilization-snapshot';
    protected $description = 'Records daily client occupancy snapshots into wims_utilization_snapshots.';

    public function run(array $params)
    {
        $date  = $params[0] ?? gmdate('Y-m-d');
        $db    = Database::connect();
        $count = (new BillingService($db))->recordDailyUtilizationSnapshots($date);

        CLI::write("Recorded {$count} utilization snapshot(s) for {$date}.", 'green');
    }
}
