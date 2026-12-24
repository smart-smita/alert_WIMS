/**
 * WIMS Industrial-Grade 3D Rack Model Builder (Three.js r149+)
 * Reusable engineering components:
 *  - UprightFrame (perforated blue steel columns, diagonal/horizontal bracing, base plates, anchor bolts, column guards)
 *  - Beam (orange load-bearing box beams, end-connector plates, wire deck support bars)
 *  - PalletModel (multi-board wooden pallet with stringers/blocks)
 *  - InventoryModel (arranged corrugated cartons with tape seam & label decals)
 *  - SafetyGuard (end-of-aisle tubular barriers, load capacity plaque, blocked warning sign)
 *  - 6 rack types: selective, double_deep, drive_in, cantilever, shelving, mezzanine
 */
(function (global) {
    'use strict';

    const geomCache = {};
    const matCache = {};
    const texCache = {};

    function getGeom(key, factory) {
        if (!geomCache[key]) {
            const g = factory();
            g.userData = g.userData || {};
            g.userData.sharedGeom = true;
            geomCache[key] = g;
        }
        return geomCache[key];
    }

    function getMat(key, factory) {
        if (!matCache[key]) matCache[key] = factory();
        return matCache[key];
    }

    function makePerforatedUprightTexture() {
        if (texCache.upright) return texCache.upright;
        const c = document.createElement('canvas');
        c.width = 64;
        c.height = 256;
        const ctx = c.getContext('2d');
        ctx.fillStyle = '#1d4ed8';
        ctx.fillRect(0, 0, 64, 256);
        // Subtle steel sheen gradient
        const g = ctx.createLinearGradient(0, 0, 64, 0);
        g.addColorStop(0, 'rgba(255,255,255,0.16)');
        g.addColorStop(0.5, 'rgba(0,0,0,0)');
        g.addColorStop(1, 'rgba(0,0,0,0.22)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, 64, 256);
        // Teardrop perforations
        ctx.fillStyle = '#0f172a';
        for (let y = 10; y < 256; y += 16) {
            ctx.beginPath();
            ctx.roundRect(14, y, 7, 8, 2);
            ctx.roundRect(43, y, 7, 8, 2);
            ctx.fill();
        }
        const tex = new THREE.CanvasTexture(c);
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.RepeatWrapping;
        tex.repeat.set(1, 3);
        texCache.upright = tex;
        return tex;
    }

    function makeCardboardTexture(shade) {
        const key = 'cardboard_' + shade;
        if (texCache[key]) return texCache[key];
        const c = document.createElement('canvas');
        c.width = 128;
        c.height = 128;
        const ctx = c.getContext('2d');
        ctx.fillStyle = shade;
        ctx.fillRect(0, 0, 128, 128);
        // Subtle corrugated grain
        ctx.fillStyle = 'rgba(0,0,0,0.03)';
        for (let y = 0; y < 128; y += 4) ctx.fillRect(0, y, 128, 1);
        // Packing tape strip across top/center
        ctx.fillStyle = 'rgba(254, 243, 199, 0.45)';
        ctx.fillRect(0, 56, 128, 16);
        // Shipping label decal
        ctx.fillStyle = '#f8fafc';
        ctx.fillRect(14, 16, 38, 26);
        ctx.fillStyle = '#1e293b';
        for (let bx = 18; bx < 48; bx += 4) {
            ctx.fillRect(bx, 22, (bx % 8 === 0) ? 2 : 1, 14);
        }
        const tex = new THREE.CanvasTexture(c);
        texCache[key] = tex;
        return tex;
    }

    function makeLoadPlaqueSprite(text, isBlocked) {
        const c = document.createElement('canvas');
        c.width = 160;
        c.height = 80;
        const ctx = c.getContext('2d');
        ctx.fillStyle = isBlocked ? '#dc2626' : '#f8fafc';
        ctx.fillRect(0, 0, 160, 80);
        ctx.strokeStyle = isBlocked ? '#fef08a' : '#1d4ed8';
        ctx.lineWidth = 6;
        ctx.strokeRect(3, 3, 154, 74);
        ctx.fillStyle = isBlocked ? '#ffffff' : '#0f172a';
        ctx.font = 'bold 18px system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(isBlocked ? 'BLOCKED' : 'MAX LOAD', 80, 30);
        ctx.font = 'bold 20px system-ui, sans-serif';
        ctx.fillStyle = isBlocked ? '#fef08a' : '#ea580c';
        ctx.fillText(isBlocked ? 'NO PUTAWAY' : text, 80, 58);
        const tex = new THREE.CanvasTexture(c);
        return new THREE.Mesh(
            getGeom('plaque', () => new THREE.PlaneGeometry(0.46, 0.23)),
            new THREE.MeshBasicMaterial({ map: tex, side: THREE.DoubleSide })
        );
    }

    function materials() {
        return {
            upright: getMat('upright', () => new THREE.MeshStandardMaterial({
                map: makePerforatedUprightTexture(),
                color: 0xffffff,
                roughness: 0.42,
                metalness: 0.45
            })),
            brace: getMat('brace', () => new THREE.MeshStandardMaterial({
                color: 0x334155,
                roughness: 0.5,
                metalness: 0.55
            })),
            beam: getMat('beam', () => new THREE.MeshStandardMaterial({
                color: 0xf97316,
                roughness: 0.42,
                metalness: 0.28
            })),
            connector: getMat('connector', () => new THREE.MeshStandardMaterial({
                color: 0x1e293b,
                roughness: 0.55,
                metalness: 0.6
            })),
            deck: getMat('deck', () => new THREE.MeshStandardMaterial({
                color: 0x94a3b8,
                roughness: 0.65,
                metalness: 0.45
            })),
            basePlate: getMat('basePlate', () => new THREE.MeshStandardMaterial({
                color: 0x1e293b,
                roughness: 0.6,
                metalness: 0.65
            })),
            guard: getMat('guard', () => new THREE.MeshStandardMaterial({
                color: 0xfacc15,
                roughness: 0.4,
                metalness: 0.25
            })),
            wood: getMat('wood', () => new THREE.MeshStandardMaterial({
                color: 0xb07d4f,
                roughness: 0.88,
                metalness: 0.02
            })),
            woodDark: getMat('woodDark', () => new THREE.MeshStandardMaterial({
                color: 0x8b5e34,
                roughness: 0.9,
                metalness: 0.02
            })),
            boxA: getMat('boxA', () => new THREE.MeshStandardMaterial({
                map: makeCardboardTexture('#c99a6b'),
                roughness: 0.8
            })),
            boxB: getMat('boxB', () => new THREE.MeshStandardMaterial({
                map: makeCardboardTexture('#b8895a'),
                roughness: 0.82
            })),
            shelvingSteel: getMat('shelvingSteel', () => new THREE.MeshStandardMaterial({
                color: 0x64748b,
                roughness: 0.5,
                metalness: 0.45
            })),
            mezzFloor: getMat('mezzFloor', () => new THREE.MeshStandardMaterial({
                color: 0x475569,
                roughness: 0.72,
                metalness: 0.35
            }))
        };
    }

    function addBasePlateWithBolts(parent, x, z, mat) {
        const plate = new THREE.Mesh(
            getGeom('basePlate', () => new THREE.BoxGeometry(0.24, 0.03, 0.24)),
            mat.basePlate
        );
        plate.position.set(x, 0.015, z);
        parent.add(plate);

        const boltGeom = getGeom('anchorBolt', () => new THREE.CylinderGeometry(0.014, 0.014, 0.05, 6));
        [[-0.08, -0.08], [0.08, -0.08], [-0.08, 0.08], [0.08, 0.08]].forEach(([ox, oz]) => {
            const bolt = new THREE.Mesh(boltGeom, mat.deck);
            bolt.position.set(x + ox, 0.04, z + oz);
            parent.add(bolt);
        });
    }

    function addColumnGuard(parent, x, z, mat) {
        const g = new THREE.Group();
        g.userData.isSafetyGuard = true;
        const shield = new THREE.Mesh(
            getGeom('colGuard', () => new THREE.BoxGeometry(0.18, 0.45, 0.18)),
            mat.guard
        );
        shield.position.set(x, 0.24, z);
        g.add(shield);
        const cap = new THREE.Mesh(
            getGeom('colGuardCap', () => new THREE.BoxGeometry(0.2, 0.04, 0.2)),
            mat.connector
        );
        cap.position.set(x, 0.46, z);
        g.add(cap);
        parent.add(g);
    }

    function addEndAisleBarrier(parent, x, depth, mat) {
        const barrierGrp = new THREE.Group();
        barrierGrp.userData.isSafetyGuard = true;
        const zSpan = Math.max(0.6, depth - 0.1);
        const railGeom = getGeom('barrierRail_' + zSpan.toFixed(2), () => new THREE.CylinderGeometry(0.035, 0.035, zSpan, 8));
        const postGeom = getGeom('barrierPost', () => new THREE.CylinderGeometry(0.045, 0.045, 0.55, 8));
        [-depth / 2 + 0.08, depth / 2 - 0.08].forEach(pz => {
            const post = new THREE.Mesh(postGeom, mat.guard);
            post.position.set(x, 0.275, pz);
            barrierGrp.add(post);
        });
        [0.2, 0.46].forEach(ry => {
            const rail = new THREE.Mesh(railGeom, mat.guard);
            rail.rotation.x = Math.PI / 2;
            rail.position.set(x, ry, 0);
            barrierGrp.add(rail);
        });
        parent.add(barrierGrp);
    }

    function addStrut(parent, p1, p2, radius, mat) {
        const dir = new THREE.Vector3().subVectors(p2, p1);
        const len = dir.length();
        const geom = new THREE.CylinderGeometry(radius, radius, len, 6);
        const mesh = new THREE.Mesh(geom, mat);
        mesh.position.copy(p1).add(p2).multiplyScalar(0.5);
        mesh.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), dir.normalize());
        parent.add(mesh);
    }

    /**
     * Build one heavy-duty braced upright frame at local x coordinate
     */
    function buildUprightFrame(parent, x, height, depth, mat, withGuard, isOuter) {
        const colW = 0.095;
        const colD = 0.095;
        const zF = depth / 2 - 0.06;
        const zB = -depth / 2 + 0.06;
        const colGeom = new THREE.BoxGeometry(colW, height, colD);

        [zF, zB].forEach(z => {
            const col = new THREE.Mesh(colGeom, mat.upright);
            col.position.set(x, height / 2, z);
            col.castShadow = true;
            col.receiveShadow = true;
            parent.add(col);
            addBasePlateWithBolts(parent, x, z, mat);
        });

        // Diagonal zig-zag & horizontal bracing
        const segs = Math.max(3, Math.round(height / 0.85));
        const segH = (height - 0.25) / segs;
        for (let i = 0; i <= segs; i++) {
            const y = 0.2 + i * segH;
            addStrut(parent, new THREE.Vector3(x, y, zB), new THREE.Vector3(x, y, zF), 0.018, mat.brace);
            if (i < segs) {
                const yNext = 0.2 + (i + 1) * segH;
                if (i % 2 === 0) {
                    addStrut(parent, new THREE.Vector3(x, y, zB), new THREE.Vector3(x, yNext, zF), 0.017, mat.brace);
                } else {
                    addStrut(parent, new THREE.Vector3(x, y, zF), new THREE.Vector3(x, yNext, zB), 0.017, mat.brace);
                }
            }
        }

        if (withGuard) addColumnGuard(parent, x, zF, mat);
        if (isOuter) addEndAisleBarrier(parent, x + (x < 0 ? -0.22 : 0.22), depth, mat);
    }

    /**
     * Build one realistic orange load beam + end connectors
     */
    function buildBeam(parent, cx, y, z, length, mat, beamH, beamD) {
        const bh = beamH || 0.11;
        const bd = beamD || 0.065;
        const beam = new THREE.Mesh(new THREE.BoxGeometry(length, bh, bd), mat.beam);
        beam.position.set(cx, y, z);
        beam.castShadow = true;
        beam.receiveShadow = true;
        parent.add(beam);

        // End connector brackets
        const connGeom = getGeom('beamConn', () => new THREE.BoxGeometry(0.06, bh + 0.05, bd + 0.03));
        [-length / 2 + 0.03, length / 2 - 0.03].forEach(ox => {
            const c = new THREE.Mesh(connGeom, mat.connector);
            c.position.set(cx + ox, y, z);
            parent.add(c);
        });
    }

    /**
     * Build realistic wooden pallet with multi-carton cargo seated cleanly at y = supportY
     */
    function buildPalletWithCargo(parent, cx, supportY, cz, maxW, maxD, maxH, qty, mat) {
        const pW = Math.min(maxW * 0.86, 1.15);
        const pD = Math.min(maxD * 0.84, 1.05);
        const pH = 0.14;
        const grp = new THREE.Group();
        grp.position.set(cx, supportY, cz);

        // 3 wooden runner stringers
        const runnerGeom = new THREE.BoxGeometry(pW, 0.08, 0.09);
        [-pD / 2 + 0.06, 0, pD / 2 - 0.06].forEach(rz => {
            const r = new THREE.Mesh(runnerGeom, mat.woodDark);
            r.position.set(0, 0.04, rz);
            grp.add(r);
        });
        // 5 top slat deck boards
        const slatGeom = new THREE.BoxGeometry(pW, 0.025, pD / 6.2);
        for (let i = 0; i < 5; i++) {
            const s = new THREE.Mesh(slatGeom, mat.wood);
            s.position.set(0, 0.095, -pD / 2 + 0.08 + i * ((pD - 0.16) / 4));
            s.receiveShadow = true;
            grp.add(s);
        }

        // Arrange multiple corrugated cartons neatly on top of pallet (seated flush at y = 0.108)
        const cols = 2;
        const rows = 2;
        const stackLayers = qty >= 40 ? 2 : 1;
        const boxW = (pW - 0.08) / cols;
        const boxD = (pD - 0.08) / rows;
        const availH = Math.max(0.28, maxH - pH - 0.18);
        const boxH = Math.min(availH / stackLayers, 0.44);

        for (let ly = 0; ly < stackLayers; ly++) {
            for (let ix = 0; ix < cols; ix++) {
                for (let iz = 0; iz < rows; iz++) {
                    const boxMat = ((ix + iz + ly) % 2 === 0) ? mat.boxA : mat.boxB;
                    const box = new THREE.Mesh(new THREE.BoxGeometry(boxW * 0.94, boxH * 0.96, boxD * 0.94), boxMat);
                    box.position.set(
                        -pW / 2 + 0.04 + (ix + 0.5) * boxW,
                        0.108 + ly * boxH + boxH / 2,
                        -pD / 2 + 0.04 + (iz + 0.5) * boxD
                    );
                    box.castShadow = true;
                    box.receiveShadow = true;
                    grp.add(box);
                }
            }
        }
        parent.add(grp);
        return grp;
    }

    function normalizeType(rack) {
        const raw = String(rack.rack_type_name || rack.rack_type || 'selective').toLowerCase();
        if (raw.includes('double')) return 'double_deep';
        if (raw.includes('drive')) return 'drive_in';
        if (raw.includes('cantilever')) return 'cantilever';
        if (raw.includes('shelv')) return 'shelving';
        if (raw.includes('mezz')) return 'mezzanine';
        return 'selective';
    }

    function buildRackGroup(rack, dimsObj, statusMode, COLOR_HEX) {
        const w = dimsObj ? (parseFloat(dimsObj.width) || 3.4) : 3.4;
        const h = dimsObj ? (parseFloat(dimsObj.height) || 4.8) : 4.8;
        const d = dimsObj ? (parseFloat(dimsObj.depth) || 1.3) : 1.3;
        const px = dimsObj ? parseFloat(dimsObj.x) : 0;
        const pz = dimsObj ? parseFloat(dimsObj.z) : 0;
        const rotY = dimsObj ? (parseFloat(dimsObj.rotation) || 0) * Math.PI / 180 : 0;

        const grp = new THREE.Group();
        grp.position.set(px + w / 2, 0, pz + d / 2);
        grp.rotation.y = rotY;
        grp.userData.rackId = rack.id;

        const mat = materials();
        const type = normalizeType(rack);
        const levels = Math.max(2, parseInt(rack.levels_count || 3, 10));
        const bays = Math.max(1, parseInt(rack.bays_count || 2, 10));
        const bayW = w / bays;
        const levelH = (h - 0.28) / levels;
        const zF = d / 2 - 0.06;
        const zB = -d / 2 + 0.06;

        if (type === 'cantilever') {
            // Central heavy steel columns + rear X-brace + cantilevered load arms
            for (let b = 0; b <= bays; b++) {
                const ux = -w / 2 + b * bayW;
                const col = new THREE.Mesh(new THREE.BoxGeometry(0.16, h, 0.2), mat.upright);
                col.position.set(ux, h / 2, -d * 0.22);
                col.castShadow = true;
                grp.add(col);
                const foot = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.14, d * 0.85), mat.basePlate);
                foot.position.set(ux, 0.07, 0);
                grp.add(foot);
                for (let lv = 0; lv < levels; lv++) {
                    const armY = 0.28 + lv * levelH;
                    const arm = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.09, d * 0.72), mat.beam);
                    arm.position.set(ux, armY, d * 0.12);
                    grp.add(arm);
                }
            }
            addStrut(grp, new THREE.Vector3(-w / 2, 0.3, -d * 0.22), new THREE.Vector3(w / 2, h - 0.3, -d * 0.22), 0.02, mat.brace);
            addStrut(grp, new THREE.Vector3(w / 2, 0.3, -d * 0.22), new THREE.Vector3(-w / 2, h - 0.3, -d * 0.22), 0.02, mat.brace);
        } else if (type === 'shelving') {
            // Solid steel shelves + lighter closed uprights + rear sway brace
            for (let b = 0; b <= bays; b++) {
                const ux = -w / 2 + b * bayW;
                [zF, zB].forEach(uz => {
                    const post = new THREE.Mesh(new THREE.BoxGeometry(0.055, h, 0.055), mat.shelvingSteel);
                    post.position.set(ux, h / 2, uz);
                    grp.add(post);
                });
            }
            for (let lv = 0; lv < levels; lv++) {
                const ly = 0.22 + lv * levelH;
                const plate = new THREE.Mesh(new THREE.BoxGeometry(w - 0.04, 0.045, d - 0.06), mat.deck);
                plate.position.set(0, ly, 0);
                plate.receiveShadow = true;
                grp.add(plate);
            }
            addStrut(grp, new THREE.Vector3(-w / 2, 0.2, zB), new THREE.Vector3(w / 2, h - 0.2, zB), 0.014, mat.brace);
        } else {
            // Selective, Double-Deep, Drive-In, and Mezzanine base frames
            for (let b = 0; b <= bays; b++) {
                const ux = -w / 2 + b * bayW;
                const isOuter = (b === 0 || b === bays);
                buildUprightFrame(grp, ux, h, d, mat, true, isOuter);
            }
            if (type === 'drive_in') {
                // Overhead tie beams + front-to-back pallet support rails
                [zF, zB].forEach(z => buildBeam(grp, 0, h - 0.1, z, w, mat, 0.12, 0.08));
                for (let b = 0; b < bays; b++) {
                    const bx = -w / 2 + (b + 0.5) * bayW;
                    for (let lv = 1; lv < levels; lv++) {
                        const ly = 0.2 + lv * levelH;
                        [-bayW * 0.36, bayW * 0.36].forEach(ox => {
                            const rail = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.06, d - 0.1), mat.beam);
                            rail.position.set(bx + ox, ly, 0);
                            grp.add(rail);
                        });
                    }
                }
            } else {
                // Selective / Double-Deep / Mezzanine horizontal orange beams + wire decking
                for (let lv = 0; lv < levels; lv++) {
                    const ly = 0.2 + lv * levelH;
                    for (let b = 0; b < bays; b++) {
                        const cx = -w / 2 + (b + 0.5) * bayW;
                        buildBeam(grp, cx, ly, zF, bayW - 0.06, mat, 0.11, 0.065);
                        buildBeam(grp, cx, ly, zB, bayW - 0.06, mat, 0.11, 0.065);
                        // Wire-mesh deck panel between beams
                        const deck = new THREE.Mesh(new THREE.BoxGeometry(bayW - 0.12, 0.02, d - 0.18), mat.deck);
                        deck.position.set(cx, ly + 0.055, 0);
                        deck.receiveShadow = true;
                        grp.add(deck);
                    }
                }
                if (type === 'double_deep') {
                    // Row spacer tie bars behind rear uprights
                    for (let b = 0; b <= bays; b++) {
                        const ux = -w / 2 + b * bayW;
                        [h * 0.35, h * 0.78].forEach(ty => {
                            const tie = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.05, 0.28), mat.brace);
                            tie.position.set(ux, ty, zB - 0.14);
                            grp.add(tie);
                        });
                    }
                }
                if (type === 'mezzanine') {
                    const deckY = 0.2 + Math.floor(levels / 2) * levelH;
                    const plat = new THREE.Mesh(new THREE.BoxGeometry(w + 0.2, 0.14, d + 0.5), mat.mezzFloor);
                    plat.position.set(0, deckY, 0.2);
                    grp.add(plat);
                    // Yellow safety handrail
                    const rail = new THREE.Mesh(new THREE.BoxGeometry(w + 0.2, 0.05, 0.05), mat.guard);
                    rail.position.set(0, deckY + 1.0, d / 2 + 0.42);
                    grp.add(rail);
                }
            }
        }

        // Load capacity / blocked safety plaque on left front upright
        const isRackBlocked = String(rack.inspection_status || '').toLowerCase() === 'blocked';
        const plaque = makeLoadPlaqueSprite((parseFloat(rack.max_load_kg || 0).toFixed(0)) + ' KG', isRackBlocked);
        plaque.position.set(-w / 2 + 0.24, Math.min(2.1, h * 0.55), zF + 0.06);
        grp.add(plaque);

        // Positions: pallets + cartons (ONLY real occupied positions!) + position-level status strips
        const positions = rack.positions || [];
        let occupiedCount = 0;
        const markers = [];

        positions.forEach((pos, pIdx) => {
            const qty = parseFloat(pos.qty_sum || 0);
            const bayIdx = Math.min(bays - 1, Math.max(0, (pos.bay_no ? pos.bay_no - 1 : pIdx % bays)));
            const lvIdx = Math.min(levels - 1, Math.max(0, (pos.level_no ? pos.level_no - 1 : Math.floor(pIdx / bays) % levels)));
            const cx = -w / 2 + (bayIdx + 0.5) * bayW;
            const beamTopY = (type === 'shelving') ? (0.245 + lvIdx * levelH) : (0.265 + lvIdx * levelH);

            const isBlocked = String(pos.position_status || '').toLowerCase() === 'blocked';
            const isReserved = String(pos.occupancy_status || '').toLowerCase() === 'reserved';
            const posColor = isBlocked ? COLOR_HEX.red : (isReserved ? COLOR_HEX.yellow : (qty > 0 ? COLOR_HEX.blue : COLOR_HEX.green));

            // Small status indicator strip mounted along front beam face
            const strip = new THREE.Mesh(
                getGeom('posStrip', () => new THREE.BoxGeometry(Math.min(bayW * 0.72, 0.9), 0.06, 0.04)),
                new THREE.MeshBasicMaterial({ color: posColor })
            );
            strip.position.set(cx, beamTopY - 0.06, zF + 0.045);
            strip.visible = (statusMode === 'position');
            strip.userData = {
                isStatusStrip: true,
                rackId: rack.id,
                positionId: pos.id,
                locationCode: pos.location_code || '',
                bayNo: pos.bay_no,
                levelNo: pos.level_no
            };
            grp.add(strip);
            markers.push(strip);

            if (qty > 0) {
                occupiedCount++;
                const cargoGrp = buildPalletWithCargo(grp, cx, beamTopY, 0, bayW * 0.88, d * 0.88, levelH, qty, mat);
                cargoGrp.userData = {
                    isCargo: true,
                    rackId: rack.id,
                    positionId: pos.id,
                    locationCode: pos.location_code || '',
                    bayNo: pos.bay_no,
                    levelNo: pos.level_no
                };
            }
        });

        // Subtle rack-level status indicator bar at crown
        const statusBar = new THREE.Mesh(
            new THREE.BoxGeometry(w * 0.92, 0.09, 0.09),
            new THREE.MeshBasicMaterial({ color: COLOR_HEX.green })
        );
        statusBar.position.set(0, h + 0.07, zF);
        grp.add(statusBar);

        return { grp, statusBar, markers, width: w, height: h, depth: d, totalPos: positions.length, occupiedPos: occupiedCount };
    }

    global.WimsRackModel = {
        buildRackGroup
    };
})(window);
