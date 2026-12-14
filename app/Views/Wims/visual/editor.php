<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Visual Warehouse</li>
<li class="breadcrumb-item text-dark">Layout Editor</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="d-flex justify-content-between align-items-center mb-5">
    <h2 class="fw-bolder mb-0">Versioned Layout Editor (Draft &rarr; Validate &rarr; Publish)</h2>
    <button type="button" id="newDraftBtn" class="btn btn-sm btn-primary">Create New Draft</button>
</div>

<div id="editorMsg"></div>

<div class="row g-5">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Add / Edit Map Object (Metres)</h3></div>
            <div class="card-body">
                <div class="mb-2">
                    <label class="fs-8">Draft Version</label>
                    <select id="draftSelect" class="form-select form-select-sm">
                        <?php foreach ($versions as $v): if ($v['status'] === 'draft'): ?>
                            <option value="<?= (int) $v['id'] ?>">Draft v<?= (int) $v['version_number'] ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="fs-9">Rack</label>
                        <select id="objRefId" class="form-select form-select-sm">
                            <?php foreach ($racks as $r): ?>
                                <option value="<?= (int) $r['id'] ?>" data-label="<?= esc($r['rack_code']) ?>"><?= esc($r['rack_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6"><label class="fs-9">Label</label><input type="text" id="objLabel" class="form-control form-control-sm" value="RK001"></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4"><label class="fs-9">X (m)</label><input type="number" step="0.1" id="objX" class="form-control form-control-sm" value="2"></div>
                    <div class="col-4"><label class="fs-9">Y Up (m)</label><input type="number" step="0.1" id="objY" class="form-control form-control-sm" value="0"></div>
                    <div class="col-4"><label class="fs-9">Z (m)</label><input type="number" step="0.1" id="objZ" class="form-control form-control-sm" value="2"></div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-3"><label class="fs-9">Width</label><input type="number" step="0.1" id="objW" class="form-control form-control-sm" value="6"></div>
                    <div class="col-3"><label class="fs-9">Height</label><input type="number" step="0.1" id="objH" class="form-control form-control-sm" value="4"></div>
                    <div class="col-3"><label class="fs-9">Depth</label><input type="number" step="0.1" id="objD" class="form-control form-control-sm" value="1.5"></div>
                    <div class="col-3"><label class="fs-9">Rot</label><input type="number" step="1" id="objRot" class="form-control form-control-sm" value="0"></div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" id="saveObjBtn" class="btn btn-sm btn-primary">Save Object</button>
                    <button type="button" id="validateDraftBtn" class="btn btn-sm btn-warning">Validate</button>
                    <button type="button" id="publishDraftBtn" class="btn btn-sm btn-success">Publish</button>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Layout Versions</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>Version</th><th>Status</th><th>Reason</th><th>Published At</th></tr></thead>
                    <tbody>
                        <?php foreach ($versions as $v): ?>
                            <tr>
                                <td class="fw-bold">v<?= (int) $v['version_number'] ?></td>
                                <td><span class="badge badge-light-<?= $v['status'] === 'published' ? 'success' : 'secondary' ?>"><?= esc($v['status']) ?></span></td>
                                <td><?= esc($v['reason'] ?? '-') ?></td>
                                <td><?= esc($v['published_at'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript_section') ?>
<script>
(function() {
    const whId = <?= (int) $selectedWhId ?>;
    const msg = document.getElementById('editorMsg');
    const draftSel = document.getElementById('draftSelect');

    function showAlert(type, text) {
        msg.innerHTML = `<div class="alert alert-${type}">${text}</div>`;
    }

    document.getElementById('newDraftBtn').addEventListener('click', () => {
        fetch('<?= base_url('api/v1/warehouses/') ?>' + whId + '/layout-drafts', { method: 'POST' })
            .then(r => r.json())
            .then(() => location.reload());
    });

    document.getElementById('saveObjBtn').addEventListener('click', () => {
        const did = draftSel.value;
        if (!did) return showAlert('warning', 'Create a draft first.');
        fetch('<?= base_url('api/v1/layout-drafts/') ?>' + did + '/objects/0', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                object_type: 'rack',
                ref_table: 'wims_racks',
                ref_id: document.getElementById('objRefId').value,
                label: document.getElementById('objLabel').value,
                x: document.getElementById('objX').value,
                y: document.getElementById('objY').value,
                z: document.getElementById('objZ').value,
                width: document.getElementById('objW').value,
                height: document.getElementById('objH').value,
                depth: document.getElementById('objD').value,
                rotation: document.getElementById('objRot').value
            })
        }).then(r => r.json()).then(res => showAlert(res.success ? 'success' : 'danger', JSON.stringify(res)));
    });

    document.getElementById('validateDraftBtn').addEventListener('click', () => {
        const did = draftSel.value;
        if (!did) return;
        fetch('<?= base_url('api/v1/layout-drafts/') ?>' + did + '/validate', { method: 'POST' })
            .then(r => r.json())
            .then(res => showAlert(res.data.valid ? 'success' : 'danger', res.data.valid ? 'Layout valid!' : JSON.stringify(res.data.errors)));
    });

    document.getElementById('publishDraftBtn').addEventListener('click', () => {
        const did = draftSel.value;
        if (!did) return;
        const reason = prompt('Enter publish reason:', 'Updated warehouse layout') || 'Updated layout';
        fetch('<?= base_url('api/v1/layout-drafts/') ?>' + did + '/publish', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ reason })
        }).then(r => r.json()).then(res => showAlert(res.success ? 'success' : 'danger', JSON.stringify(res)));
    });
})();
</script>
<?= $this->endSection() ?>

