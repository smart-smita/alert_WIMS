<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Rack Safety</li>
<li class="breadcrumb-item text-dark">Execute Inspection (Offline-Ready)</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <strong>Offline Sync Status:</strong>
            <span id="syncStatusBadge" class="badge bg-success">Online</span>
            <span id="queuedCountText" class="ms-2 text-muted">0 queued</span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="saveDraftBtn" class="btn btn-outline-secondary btn-sm">Save Draft (IndexedDB)</button>
            <button type="button" id="syncQueueBtn" class="btn btn-primary btn-sm">Sync Queued Now</button>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><h5 class="card-title mb-0">Mobile-First Rack Inspection Form</h5></div>
    <div class="card-body">
        <form id="offlineInspectionForm">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Warehouse</label>
                    <select id="whId" class="form-select form-select-lg" required>
                        <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Rack</label>
                    <select id="rackId" class="form-select form-select-lg" required>
                        <?php foreach ($racks as $r): ?><option value="<?= (int) $r['id'] ?>"><?= esc($r['rack_code']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Position (optional)</label>
                    <select id="posId" class="form-select form-select-lg">
                        <option value="">-- Whole Rack --</option>
                        <?php foreach ($positions as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['location_code']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Severity</label>
                    <select id="severity" class="form-select form-select-lg">
                        <?php foreach ($severities as $s): ?><option value="<?= esc($s) ?>"><?= esc($s) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Finding Title</label>
                    <input type="text" id="findingTitle" class="form-control form-control-lg" required placeholder="e.g. Upright beam dent" />
                </div>
                <div class="col-12">
                    <label class="form-label">Details</label>
                    <textarea id="findingDetails" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="mt-4 d-grid">
                <button type="submit" class="btn btn-success btn-lg">Submit Inspection (Auto-Queues Offline)</button>
            </div>
        </form>
        <div id="syncLog" class="mt-3 small text-muted"></div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript_section') ?>
<script>
(function() {
    const DB_NAME = 'wims_safety_offline';
    const STORE_DRAFTS = 'drafts';
    const STORE_QUEUE = 'queue';

    function openDb() {
        return new Promise((resolve, reject) => {
            const req = indexedDB.open(DB_NAME, 1);
            req.onupgradeneeded = (e) => {
                const db = e.target.result;
                if (!db.objectStoreNames.contains(STORE_DRAFTS)) db.createObjectStore(STORE_DRAFTS, { keyPath: 'id' });
                if (!db.objectStoreNames.contains(STORE_QUEUE)) db.createObjectStore(STORE_QUEUE, { keyPath: 'client_submission_id' });
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function refreshStatus() {
        const badge = document.getElementById('syncStatusBadge');
        badge.textContent = navigator.onLine ? 'Online' : 'Offline';
        badge.className = 'badge ' + (navigator.onLine ? 'bg-success' : 'bg-warning text-dark');
        const db = await openDb();
        const tx = db.transaction(STORE_QUEUE, 'readonly');
        const req = tx.objectStore(STORE_QUEUE).count();
        req.onsuccess = () => {
            document.getElementById('queuedCountText').textContent = req.result + ' queued';
        };
    }

    function readPayload() {
        return {
            client_submission_id: 'sub-' + Date.now() + '-' + Math.random().toString(16).slice(2, 8),
            warehouse_id: parseInt(document.getElementById('whId').value || '0', 10),
            rack_id: parseInt(document.getElementById('rackId').value || '0', 10),
            position_id: document.getElementById('posId').value ? parseInt(document.getElementById('posId').value, 10) : null,
            severity: document.getElementById('severity').value,
            finding_title: document.getElementById('findingTitle').value,
            finding_details: document.getElementById('findingDetails').value,
        };
    }

    document.getElementById('saveDraftBtn').addEventListener('click', async () => {
        const db = await openDb();
        const payload = readPayload();
        payload.id = 'current_draft';
        const tx = db.transaction(STORE_DRAFTS, 'readwrite');
        tx.objectStore(STORE_DRAFTS).put(payload);
        document.getElementById('syncLog').textContent = 'Draft saved locally in IndexedDB.';
    });

    async function syncQueue() {
        if (!navigator.onLine) return;
        const db = await openDb();
        const tx = db.transaction(STORE_QUEUE, 'readonly');
        const itemsReq = tx.objectStore(STORE_QUEUE).getAll();
        itemsReq.onsuccess = async () => {
            for (const item of itemsReq.result) {
                try {
                    const res = await fetch('<?= base_url('api/v1/safety/inspections/submit') ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(item),
                    });
                    if (res.ok) {
                        const delTx = db.transaction(STORE_QUEUE, 'readwrite');
                        delTx.objectStore(STORE_QUEUE).delete(item.client_submission_id);
                        document.getElementById('syncLog').textContent = 'Synced submission ' + item.client_submission_id;
                    }
                } catch (err) {
                    document.getElementById('syncLog').textContent = 'Sync deferred (offline/conflict): ' + err.message;
                }
            }
            refreshStatus();
        };
    }

    document.getElementById('offlineInspectionForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = readPayload();
        const db = await openDb();
        const tx = db.transaction(STORE_QUEUE, 'readwrite');
        tx.objectStore(STORE_QUEUE).put(payload);
        await refreshStatus();
        if (navigator.onLine) {
            await syncQueue();
        } else {
            document.getElementById('syncLog').textContent = 'Offline: queued ' + payload.client_submission_id + ' in IndexedDB.';
        }
    });

    document.getElementById('syncQueueBtn').addEventListener('click', syncQueue);
    window.addEventListener('online', () => { refreshStatus(); syncQueue(); });
    window.addEventListener('offline', refreshStatus);
    refreshStatus();
})();
</script>
<?= $this->endSection() ?>
