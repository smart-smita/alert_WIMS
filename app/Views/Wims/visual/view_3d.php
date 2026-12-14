<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Visual Warehouse</li>
<li class="breadcrumb-item text-dark">3D Scene</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-0">3D Warehouse View (Three.js)</h2>
        <div class="text-muted fs-8">X=Length, Y=Up, Z=Width &middot; 360° orbit, zoom, presets, live racks &amp; inventory pallets</div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <button type="button" class="btn btn-xs btn-light" onclick="setCameraPreset('iso')">Isometric</button>
        <button type="button" class="btn btn-xs btn-light" onclick="setCameraPreset('top')">Top</button>
        <button type="button" class="btn btn-xs btn-light" onclick="setCameraPreset('front')">Front</button>
        <button type="button" class="btn btn-xs btn-light" onclick="setCameraPreset('side')">Side</button>
        <select id="layer3dSelect" class="form-select form-select-sm w-150px">
            <option value="occupancy">Layer: Occupancy</option>
            <option value="rack_safety">Layer: Rack Safety</option>
            <option value="expiry">Layer: Expiry</option>
            <option value="damage">Layer: Damage</option>
            <option value="maintenance">Layer: Maintenance</option>
        </select>
        <form method="get" action="<?= base_url('wims/visual/3d') ?>">
            <select name="warehouse_id" class="form-select form-select-sm w-175px" onchange="this.form.submit()">
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= (int) $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>><?= esc($w['warehouse_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <input type="text" id="search3dInput" class="form-control form-control-sm w-150px" placeholder="Fly-to rack/code">
        <button type="button" id="search3dBtn" class="btn btn-sm btn-primary">Fly To</button>
        <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="btn btn-sm btn-light-dark">2D Map</a>
    </div>
</div>

<div id="webglFallbackAlert" class="alert alert-warning d-none">
    WebGL is unavailable on this device. <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="fw-bold">Open 2D SVG Map</a>.
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card"><div class="card-body p-2"><div id="wims3dContainer" style="width:100%;height:540px;background:#0f172a;border-radius:6px;"></div></div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold" id="elev3dTitle">Rack / Position Detail</h3></div>
            <div class="card-body overflow-auto" style="max-height:520px;" id="elev3dBody">
                <div class="text-muted text-center py-10">Click any 3D rack or product pallet box to inspect live database details.</div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript_section') ?>
<script src="https://cdn.jsdelivr.net/npm/three@0.149.0/build/three.min.js"></script>
<script>
(function() {
    const whId = <?= (int) $selectedWhId ?>;
    const container = document.getElementById('wims3dContainer');
    function hasWebGL() {
        try {
            const c = document.createElement('canvas');
            return !!(window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl')));
        } catch (e) { return false; }
    }
    if (!hasWebGL() || typeof THREE === 'undefined' || !whId) {
        document.getElementById('webglFallbackAlert').classList.remove('d-none');
        window.setCameraPreset = function() {};
        return;
    }

    const COLOR_MAP = {
        green: 0x22c55e,
        yellow: 0xeab308,
        orange: 0xf97316,
        red: 0xef4444,
        blue: 0x3b82f6,
        grey: 0x94a3b8
    };

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0xe2e8f0);
    const camera = new THREE.PerspectiveCamera(50, container.clientWidth / container.clientHeight, 0.1, 1000);
    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(container.clientWidth, container.clientHeight);
    renderer.shadowMap.enabled = true;
    container.appendChild(renderer.domElement);

    scene.add(new THREE.AmbientLight(0xffffff, 0.72));
    const dir = new THREE.DirectionalLight(0xffffff, 0.85);
    dir.position.set(45, 70, 45);
    dir.castShadow = true;
    scene.add(dir);

    let target = new THREE.Vector3(30, 0, 20);
    let sceneGroup = new THREE.Group();
    scene.add(sceneGroup);
    let clickableMeshes = [];
    let rackObjects = [];
    let selectedRackId = null;

    window.setCameraPreset = function(mode) {
        if (mode === 'top') camera.position.set(target.x, 75, target.z + 0.01);
        else if (mode === 'front') camera.position.set(target.x, 14, target.z + 55);
        else if (mode === 'side') camera.position.set(target.x + 55, 14, target.z);
        else camera.position.set(target.x + 38, 32, target.z + 38);
        camera.lookAt(target);
    };

    let dragging = false, prevX = 0, prevY = 0;
    container.addEventListener('mousedown', e => { dragging = true; prevX = e.clientX; prevY = e.clientY; });
    window.addEventListener('mouseup', () => { dragging = false; });
    window.addEventListener('mousemove', e => {
        if (!dragging) return;
        const dx = (e.clientX - prevX) * 0.01;
        const offset = camera.position.clone().sub(target);
        offset.applyAxisAngle(new THREE.Vector3(0, 1, 0), -dx);
        camera.position.copy(target).add(offset);
        camera.lookAt(target);
        prevX = e.clientX; prevY = e.clientY;
    });
    container.addEventListener('wheel', e => {
        e.preventDefault();
        const dirVec = camera.position.clone().sub(target).multiplyScalar(e.deltaY > 0 ? 1.1 : 0.9);
        camera.position.copy(target).add(dirVec);
    });

    function buildWarehouseScene(d, overlayItems) {
        scene.remove(sceneGroup);
        sceneGroup = new THREE.Group();
        clickableMeshes = [];

        const len = d.dimensions.length_m || 60;
        const wid = d.dimensions.width_m || 40;
        const hgt = d.dimensions.height_m || 12;
        target.set(len / 2, 1, wid / 2);

        // Floor + 5m Grid
        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(len, wid),
            new THREE.MeshStandardMaterial({ color: 0xf8fafc, side: THREE.DoubleSide })
        );
        floor.rotation.x = -Math.PI / 2;
        floor.position.set(len / 2, 0, wid / 2);
        floor.receiveShadow = true;
        sceneGroup.add(floor);
        const grid = new THREE.GridHelper(Math.max(len, wid), Math.round(Math.max(len, wid) / 5), 0xcbd5e1, 0xe2e8f0);
        grid.position.set(len / 2, 0.01, wid / 2);
        sceneGroup.add(grid);

        // Perimeter Walls (translucent architectural shell) + Columns + Roof Trusses
        const wallMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, transparent: true, opacity: 0.22, side: THREE.DoubleSide });
        const backWall = new THREE.Mesh(new THREE.PlaneGeometry(len, hgt), wallMat);
        backWall.position.set(len / 2, hgt / 2, 0);
        sceneGroup.add(backWall);

        const leftWall = new THREE.Mesh(new THREE.PlaneGeometry(wid, hgt), wallMat);
        leftWall.rotation.y = Math.PI / 2;
        leftWall.position.set(0, hgt / 2, wid / 2);
        sceneGroup.add(leftWall);

        const colMat = new THREE.MeshStandardMaterial({ color: 0x475569 });
        for (let cx = 0; cx <= len; cx += 15) {
            [0.2, wid - 0.2].forEach(cz => {
                const col = new THREE.Mesh(new THREE.BoxGeometry(0.4, hgt, 0.4), colMat);
                col.position.set(cx, hgt / 2, cz);
                sceneGroup.add(col);
            });
            const truss = new THREE.Mesh(new THREE.BoxGeometry(0.25, 0.25, wid), colMat);
            truss.position.set(cx, hgt - 0.2, wid / 2);
            sceneGroup.add(truss);
        }

        const objs = d.objects || [];
        rackObjects = objs.filter(o => o.object_type === 'rack');

        // Zones, Docks & Staging Pads
        objs.filter(o => o.object_type !== 'rack').forEach(o => {
            const w = parseFloat(o.width), h = parseFloat(o.height), dep = parseFloat(o.depth);
            const colHex = o.object_type === 'dock' ? 0x0d9488 : (o.object_type === 'staging' ? 0xd97706 : 0xbfdbfe);
            const pad = new THREE.Mesh(
                new THREE.BoxGeometry(w, Math.max(0.08, h), dep),
                new THREE.MeshStandardMaterial({ color: colHex, transparent: true, opacity: o.object_type === 'zone' ? 0.35 : 0.75 })
            );
            pad.position.set(parseFloat(o.x) + w / 2, Math.max(0.04, h / 2), parseFloat(o.z) + dep / 2);
            sceneGroup.add(pad);
        });

        // Multi-level 3D Racks + Pallets/Boxes on Occupied Positions
        const postMat = new THREE.MeshStandardMaterial({ color: 0x1e293b });
        const boxMat  = new THREE.MeshStandardMaterial({ color: 0xd97706 });

        rackObjects.forEach(o => {
            const refId = parseInt(o.ref_id || 0, 10);
            const w = parseFloat(o.width), h = parseFloat(o.height), dep = parseFloat(o.depth);
            const ox = parseFloat(o.x), oy = parseFloat(o.y), oz = parseFloat(o.z);
            const rackMeta = (d.racks && d.racks[refId]) ? d.racks[refId] : null;
            const bays = rackMeta ? Math.max(1, parseInt(rackMeta.bays_count || 4, 10)) : 4;
            const levels = rackMeta ? Math.max(1, parseInt(rackMeta.levels_count || 3, 10)) : 3;

            const state = overlayItems[refId] || { color: 'green', status_text: 'Normal' };
            const beamHex = (selectedRackId === refId) ? COLOR_MAP.blue : (COLOR_MAP[state.color] || COLOR_MAP.green);
            const beamMat = new THREE.MeshStandardMaterial({ color: beamHex });

            const rackGrp = new THREE.Group();
            rackGrp.position.set(ox + w / 2, oy, oz + dep / 2);
            rackGrp.rotation.y = (parseFloat(o.rotation || 0) * Math.PI) / 180;

            // Corner & bay uprights
            for (let b = 0; b <= bays; b++) {
                const px = -w / 2 + (w / bays) * b;
                [-dep / 2 + 0.1, dep / 2 - 0.1].forEach(pz => {
                    const post = new THREE.Mesh(new THREE.BoxGeometry(0.12, h, 0.12), postMat);
                    post.position.set(px, h / 2, pz);
                    rackGrp.add(post);
                });
            }

            // Shelf beams per level (clickable)
            for (let l = 1; l <= levels; l++) {
                const ly = (h / levels) * (l - 0.85);
                const shelf = new THREE.Mesh(new THREE.BoxGeometry(w, 0.14, dep), beamMat);
                shelf.position.set(0, ly, 0);
                shelf.userData = { type: 'rack', rackId: refId, label: o.label || 'Rack' };
                rackGrp.add(shelf);
                clickableMeshes.push(shelf);
            }

            // Place product boxes/pallets for every occupied position
            const positions = rackMeta ? (rackMeta.positions || []) : [];
            const bayW = w / bays;
            const lvlH = h / levels;
            positions.forEach(p => {
                const qty = parseFloat(p.qty_sum || 0);
                if (qty <= 0) return;
                const bIdx = Math.max(1, parseInt(p.bay_no || 1, 10)) - 1;
                const lIdx = Math.max(1, parseInt(p.level_no || 1, 10)) - 1;
                const pIdx = Math.max(1, parseInt(p.position_no || 1, 10)) - 1;
                const px = -w / 2 + bayW * (bIdx + 0.3 + (pIdx % 2) * 0.4);
                const py = lvlH * lIdx + 0.55;
                const box = new THREE.Mesh(new THREE.BoxGeometry(Math.min(1.0, bayW * 0.36), 0.85, dep * 0.65), boxMat);
                box.position.set(px, py, 0);
                box.userData = { type: 'position', rackId: refId, pos: p };
                rackGrp.add(box);
                clickableMeshes.push(box);
            });

            sceneGroup.add(rackGrp);
        });

        scene.add(sceneGroup);
    }

    function load3dScene() {
        const layer = document.getElementById('layer3dSelect').value;
        Promise.all([
            fetch('<?= base_url('api/v1/warehouses') ?>/' + whId + '/scene').then(r => r.json()),
            fetch('<?= base_url('api/v1/warehouses') ?>/' + whId + '/scene/overlay?layer=' + encodeURIComponent(layer)).then(r => r.json())
        ]).then(([sRes, oRes]) => {
            if (!sRes || !sRes.success || !sRes.data) {
                document.getElementById('elev3dBody').innerHTML = '<div class="alert alert-danger">Failed to load 3D scene for warehouse #' + whId + '.</div>';
                return;
            }
            buildWarehouseScene(sRes.data, (oRes.data && oRes.data.items) ? oRes.data.items : {});
            window.setCameraPreset('iso');
        });
    }

    function showRackDetails(rackId, highlightPosCode) {
        selectedRackId = rackId;
        fetch('<?= base_url('api/v1/racks') ?>/' + rackId + '/elevation')
            .then(r => r.json())
            .then(res => {
                const rk = res.data.rack;
                document.getElementById('elev3dTitle').textContent = 'Rack ' + rk.rack_code + (highlightPosCode ? ' (' + highlightPosCode + ')' : '');
                let html = `<div class="p-2 mb-2 rounded bg-light border fs-8">
                    <div><strong>Type:</strong> ${rk.rack_type_name || rk.rack_type || 'Selective'} &middot; <strong>Safety:</strong> <span class="badge ${rk.inspection_status === 'blocked' ? 'bg-danger' : 'bg-success'}">${rk.inspection_status || 'valid'}</span></div>
                    <div><strong>Bays×Levels:</strong> ${rk.bays_count}×${rk.levels_count} &middot; <strong>Max Load:</strong> ${rk.max_load_kg || 0} kg</div>
                </div>`;
                html += (res.data.positions || []).map(p => {
                    const isMatch = highlightPosCode && p.location_code === highlightPosCode;
                    const sku = (p.items && p.items[0]) ? p.items[0].sku : 'Empty';
                    return `<a href="<?= base_url('wims/locations/position/') ?>${encodeURIComponent(p.location_code)}" class="d-block text-decoration-none border-bottom py-1 px-1 fs-8 ${isMatch ? 'bg-warning bg-opacity-25 rounded' : 'text-dark'}">
                        <code>${p.location_code}</code> &mdash; <strong>${sku}</strong> (Qty: ${p.qty_sum}, ${p.occupancy_pct || 0}%)
                    </a>`;
                }).join('');
                document.getElementById('elev3dBody').innerHTML = html;
            });
    }

    const raycaster = new THREE.Raycaster();
    const mouse = new THREE.Vector2();
    container.addEventListener('click', e => {
        if (clickableMeshes.length === 0) return;
        const rect = renderer.domElement.getBoundingClientRect();
        mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
        raycaster.setFromCamera(mouse, camera);
        const hits = raycaster.intersectObjects(clickableMeshes, false);
        if (hits.length > 0) {
            const ud = hits[0].object.userData;
            if (ud && ud.rackId) {
                showRackDetails(ud.rackId, ud.pos ? ud.pos.location_code : null);
            }
        }
    });

    document.getElementById('layer3dSelect').addEventListener('change', load3dScene);
    document.getElementById('search3dBtn').addEventListener('click', () => {
        const q = document.getElementById('search3dInput').value.trim();
        if (!q) return;
        fetch('<?= base_url('api/v1/search/locate?q=') ?>' + encodeURIComponent(q))
            .then(r => r.json())
            .then(res => {
                if (res.data && res.data.length > 0) {
                    const rid = parseInt(res.data[0].rack_id, 10);
                    const obj = rackObjects.find(o => parseInt(o.ref_id, 10) === rid);
                    if (obj) {
                        target.set(parseFloat(obj.x) + parseFloat(obj.width) / 2, 2, parseFloat(obj.z) + parseFloat(obj.depth) / 2);
                        camera.position.set(target.x + 14, 11, target.z + 14);
                        camera.lookAt(target);
                        showRackDetails(rid, res.data[0].location_code);
                    }
                }
            });
    });

    load3dScene();
    function animate() {
        requestAnimationFrame(animate);
        renderer.render(scene, camera);
    }
    animate();
})();
</script>
<?= $this->endSection() ?>
