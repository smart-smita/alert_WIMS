<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Clients &amp; Space</li>
<li class="breadcrumb-item text-dark">Clients</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Add Client</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/clients/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2"><label class="fs-8 required">Code</label><input type="text" name="code" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="fs-8 required">Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="fs-8">Contact Name</label><input type="text" name="contact_name" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="fs-8">Contact Email</label><input type="email" name="contact_email" class="form-control form-control-sm"></div>
                    <div class="mb-3"><label class="fs-8">Contact Phone</label><input type="text" name="contact_phone" class="form-control form-control-sm"></div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Create Client</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Clients</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-7">
                    <thead><tr class="text-muted fw-bold"><th>Code</th><th>Name</th><th>Contact</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($clients as $c): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($c['code']) ?></td>
                                <td><?= esc($c['name']) ?></td>
                                <td><?= esc(($c['contact_name'] ?? '') . ' ' . ($c['contact_email'] ?? '')) ?></td>
                                <td><span class="badge badge-light-success"><?= esc($c['status']) ?></span></td>
                                <td><a href="<?= base_url('wims/client-utilisation?client_id=' . (int) $c['id']) ?>" class="btn btn-xs btn-light-primary">Utilisation</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

