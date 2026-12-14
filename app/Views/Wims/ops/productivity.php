<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Operations</li><li class="breadcrumb-item text-dark">Productivity &amp; Monthly Report</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<div class="row g-4">
    <div class="col-lg-6"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Task Productivity vs Target</h5></div><div class="card-body table-responsive">
        <table class="table table-sm"><thead><tr><th>Employee</th><th>Type</th><th>Done</th><th>Total Qty</th><th>Avg Rate/hr</th><th>Target/hr</th></tr></thead><tbody>
        <?php foreach ($summary as $s): ?><tr><td><?= esc($s['full_name']) ?></td><td><?= esc($s['task_type']) ?></td><td><?= (int) $s['tasks_done'] ?></td><td><?= esc($s['total_qty']) ?></td><td><?= number_format((float) $s['avg_rate_per_hr'], 2) ?></td><td><?= number_format((float) $s['target_rate_per_hr'], 2) ?></td></tr><?php endforeach; ?>
        <?php if ($summary === []): ?><tr><td colspan="6" class="text-center text-muted">No completed tasks yet.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
    <div class="col-lg-6"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Monthly Attendance Report (<?= gmdate('Y-m') ?>)</h5></div><div class="card-body table-responsive">
        <table class="table table-sm"><thead><tr><th>Employee</th><th>Collar</th><th>Days</th><th>Late Days</th><th>Active Mins</th><th>OT Mins</th></tr></thead><tbody>
        <?php foreach ($monthly as $m): ?><tr><td><?= esc($m['full_name']) ?></td><td><?= esc($m['collar_type']) ?></td><td><?= (int) $m['days_logged'] ?></td><td><?= (int) $m['late_days'] ?></td><td><?= (int) $m['total_active_minutes'] ?></td><td><?= (int) $m['total_overtime_minutes'] ?></td></tr><?php endforeach; ?>
        <?php if ($monthly === []): ?><tr><td colspan="6" class="text-center text-muted">No attendance records this month.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
