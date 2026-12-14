<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Visual Warehouse</li>
<li class="breadcrumb-item text-dark">3D Scene</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-0">3D Warehouse View (Three.js)</h2>
        <div class="text-muted fs-8">X=Length, Y=Up, Z=Width &middot; Orbit, zoom, pan, presets, and click racks</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-xs btn-light" onclick="setCameraPreset('iso')">Isometric</button>
        <button type="button" class="btn btn-xs btn-light" onclick="setCameraPreset('top')">Top</button>
        <button type="button" class="btn btn-xs btn-light" onclick="setCameraPreset('front')">Front</button>
        <button type="button" class="btn btn-xs btn-light" onclick="setCameraPreset('side')">Side</button>
        <input type="text" id="search3dInput" class="form-control form-control-sm w-150px" placeholder="Fly-to rack/code">
        <button type="button" id="search3dBtn" class="btn btn-sm btn-primary">Fly To</button>
        <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="btn btn-sm btn-light-dark">2D Fallback</a>
    </div>
</div>

<div id="webglFallbackAlert" class="alert alert-warning d-none">
    WebGL is unavailable on this device. <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="fw-bold">Open 2D SVG Map</a>.
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card"><div class="card-body p-2"><div id="wims3dContainer" style="width:100%;height:520px;background:#0f172a;border-radius:6px;"></div></div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold" id="elev3dTitle">Rack Detail</h3></div>
            <div class="card-body" id="elev3dBody"><div class="text-muted text-center py-10">Click a 3D rack to inspect its positions.</div></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript_section') ?>
<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js"></script>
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
    if (!hasWebGL() || typeof THREE === 'undefined') {
        document.getElementById('webglFallbackAlert').classList.remove('d-none');
        window.setCameraPreset = function() {};
        return;
    }

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0xf1f5f9);
    const camera = new THREE.PerspectiveCamera(50, container.clientWidth / container.clientHeight, 0.1, 1000);
    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(container.clientWidth, container.clientHeight);
    container.appendChild(renderer.domElement);

    scene.add(new THREE.AmbientLight(0xffffff, 0.7));
    const dir = new THREE.DirectionalLight(0xffffff, 0.8);
    dir.position.set(40, 60, 40);
    scene.add(dir);

    let target = new THREE.Vector3(30, 0, 20);
    let instancedMesh = null;
    let rackObjects = [];

    window.setCameraPreset = function(mode) {
        if (mode === 'top') camera.position.set(target.x, 70, target.z + 0.01);
        else if (mode === 'front') camera.position.set(target.x, 12, target.z + 55);
        else if (mode === 'side') camera.position.set(target.x + 55, 12, target.z);
        else camera.position.set(target.x + 40, 35, target.z + 40);
        camera.lookAt(target);
    };

    // Simple mouse orbit + wheel zoom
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

    fetch('<?= base_url('api/v1/warehouses/') ?>' + whId + '/scene')
        .then(r => r.json())
        .then(res => {
            const d = res.data;
            const len = d.dimensions.length_m || 60;
            const wid = d.dimensions.width_m || 40;
            target.set(len / 2, 0, wid / 2);

            const floor = new THREE.Mesh(
                new THREE.PlaneGeometry(len, wid),
                new THREE.MeshStandardMaterial({ color: 0xe2e8f0, side: THREE.DoubleSide })
            );
            floor.rotation.x = -Math.PI / 2;
            floor.position.set(len / 2, 0, wid / 2);
            scene.add(floor);

            rackObjects = (d.objects || []).filter(o => o.object_type === 'rack');
            if (rackObjects.length > 0) {
                const geo = new THREE.BoxGeometry(1, 1, 1);
                const mat = new THREE.MeshStandardMaterial({ color: 0x3b82f6 });
                instancedMesh = new THREE.InstancedMesh(geo, mat, rackObjects.length);
                const dummy = new THREE.Object3D();
                rackObjects.forEach((o, idx) => {
                    const w = parseFloat(o.width), h = parseFloat(o.height), dep = parseFloat(o.depth);
                    dummy.position.set(parseFloat(o.x) + w / 2, parseFloat(o.y) + h / 2, parseFloat(o.z) + dep / 2);
                    dummy.scale.set(w, h, dep);
                    dummy.rotation.y = (parseFloat(o.rotation || 0) * Math.PI) / 180;
                    dummy.updateMatrix();
                    instancedMesh.setMatrixAt(idx, dummy.matrix);
                });
                scene.add(instancedMesh);
            }
            window.setCameraPreset('iso');
        });

    const raycaster = new THREE.Raycaster();
    const mouse = new THREE.Vector2();
    container.addEventListener('click', e => {
        if (!instancedMesh) return;
        const rect = renderer.domElement.getBoundingClientRect();
        mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
        raycaster.setFromCamera(mouse, camera);
        const hits = raycaster.intersectObject(instancedMesh);
        if (hits.length > 0) {
            const obj = rackObjects[hits[0].instanceId];
            if (obj && obj.ref_id) {
                fetch('<?= base_url('api/v1/racks/') ?>' + obj.ref_id + '/elevation')
                    .then(r => r.json())
                    .then(res => {
                        document.getElementById('elev3dTitle').textContent = 'Rack ' + res.data.rack.rack_code;
                        document.getElementById('elev3dBody').innerHTML = (res.data.positions || [])
                            .map(p => `<div class="border-bottom py-1 fs-8"><code>${p.location_code}</code> — Qty: <strong>${p.qty_sum}</strong></div>`)
                            .join('');
                    });
            }
        }
    });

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
                        target.set(parseFloat(obj.x), 2, parseFloat(obj.z));
                        camera.position.set(target.x + 12, 10, target.z + 12);
                        camera.lookAt(target);
                    }
                }
            });
    });

    function animate() {
        requestAnimationFrame(animate);
        renderer.render(scene, camera);
    }
    animate();
})();
</script>
<?= $this->endSection() ?>

