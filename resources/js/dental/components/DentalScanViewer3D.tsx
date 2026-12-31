import React, { useEffect, useRef, useState } from 'react';
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { OBJLoader } from 'three/examples/jsm/loaders/OBJLoader.js';
import { PLYLoader } from 'three/examples/jsm/loaders/PLYLoader.js';
import { STLLoader } from 'three/examples/jsm/loaders/STLLoader.js';
import { Box, RotateCcw, Upload, ZoomIn, ZoomOut } from 'lucide-react';
import type { DentalScan3D } from '../types';

export interface DentalScanViewer3DProps {
    scans: DentalScan3D[];
    isAr?: boolean;
    uploadUrl?: string;
    compact?: boolean;
}

type MaterialPreset = 'stone' | 'ivory' | 'wireframe';

function detectFormat(nameOrUrl: string): 'stl' | 'ply' | 'obj' | null {
    const clean = nameOrUrl.split('?')[0].toLowerCase();
    if (clean.endsWith('.stl')) return 'stl';
    if (clean.endsWith('.ply')) return 'ply';
    if (clean.endsWith('.obj')) return 'obj';
    return null;
}

function disposeObjectTree(obj: THREE.Object3D): void {
    obj.traverse((child) => {
        if ((child as THREE.Mesh).isMesh) {
            const mesh = child as THREE.Mesh;
            if (mesh.geometry) mesh.geometry.dispose();
            const mats = Array.isArray(mesh.material) ? mesh.material : [mesh.material];
            for (const m of mats) {
                if (m) m.dispose();
            }
        }
    });
}

function createMaterialForPreset(preset: MaterialPreset): THREE.Material {
    if (preset === 'wireframe') {
        return new THREE.MeshStandardMaterial({
            color: '#38bdf8',
            wireframe: true,
            roughness: 0.4,
            metalness: 0.2,
        });
    }
    if (preset === 'ivory') {
        return new THREE.MeshPhysicalMaterial({
            color: '#f5f0e6',
            roughness: 0.24,
            metalness: 0.02,
            clearcoat: 0.65,
            clearcoatRoughness: 0.18,
            side: THREE.DoubleSide,
        });
    }
    return new THREE.MeshStandardMaterial({
        color: '#e6dcc6',
        roughness: 0.68,
        metalness: 0.04,
        side: THREE.DoubleSide,
    });
}

function normalizeAndCenter(obj: THREE.Object3D): THREE.Group {
    const wrapper = new THREE.Group();
    wrapper.add(obj);
    obj.updateMatrixWorld(true);
    const box = new THREE.Box3().setFromObject(obj);
    const size = new THREE.Vector3();
    const center = new THREE.Vector3();
    box.getSize(size);
    box.getCenter(center);

    const maxDim = Math.max(size.x, size.y, size.z, 0.001);
    const scale = 3.8 / maxDim;
    obj.scale.setScalar(scale);
    obj.position.set(-center.x * scale, -center.y * scale, -center.z * scale);
    return wrapper;
}

const DentalScanViewer3D: React.FC<DentalScanViewer3DProps> = ({
    scans,
    isAr = false,
    uploadUrl,
    compact = false,
}) => {
    const mountRef = useRef<HTMLDivElement | null>(null);
    const modelGroupRef = useRef<THREE.Group | null>(null);
    const controlsRef = useRef<OrbitControls | null>(null);
    const cameraRef = useRef<THREE.PerspectiveCamera | null>(null);
    const presetRef = useRef<MaterialPreset>('stone');

    const [activeScanId, setActiveScanId] = useState<number | 'local' | null>(scans[0]?.id ?? null);
    const [localFile, setLocalFile] = useState<{ name: string; buffer: ArrayBuffer; format: 'stl' | 'ply' | 'obj' } | null>(null);
    const [preset, setPreset] = useState<MaterialPreset>('stone');
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [hasModel, setHasModel] = useState(false);

    presetRef.current = preset;

    useEffect(() => {
        if (activeScanId === null && scans.length > 0 && !localFile) {
            setActiveScanId(scans[0].id);
        }
    }, [scans, activeScanId, localFile]);

    useEffect(() => {
        const container = mountRef.current;
        if (!container) return;

        const width = Math.max(container.clientWidth, 280);
        const height = Math.max(container.clientHeight, 260);

        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        renderer.setSize(width, height, false);
        renderer.domElement.style.width = '100%';
        renderer.domElement.style.height = '100%';
        renderer.domElement.style.display = 'block';
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.06;
        container.appendChild(renderer.domElement);

        const scene = new THREE.Scene();
        const pmrem = new THREE.PMREMGenerator(renderer);
        const roomEnv = new RoomEnvironment();
        const pmremTarget = pmrem.fromScene(roomEnv, 0.04);
        scene.environment = pmremTarget.texture;
        roomEnv.dispose();
        pmrem.dispose();

        const camera = new THREE.PerspectiveCamera(36, width / height, 0.1, 200);
        camera.position.set(4.2, 3.4, 8.8);
        cameraRef.current = camera;

        scene.add(new THREE.HemisphereLight('#ffffff', '#334155', 0.95));
        const key = new THREE.DirectionalLight('#fffaf0', 1.3);
        key.position.set(5, 8, 8);
        scene.add(key);
        const rim = new THREE.DirectionalLight('#bae6fd', 0.65);
        rim.position.set(-6, 4, -6);
        scene.add(rim);

        const grid = new THREE.GridHelper(10, 10, '#334155', '#1e293b');
        grid.position.y = -2.2;
        scene.add(grid);

        const modelRoot = new THREE.Group();
        scene.add(modelRoot);
        modelGroupRef.current = modelRoot;

        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.dampingFactor = 0.08;
        controls.enableZoom = false;
        controls.minDistance = 2.5;
        controls.maxDistance = 20;
        controlsRef.current = controls;

        const handleWheel = (e: WheelEvent) => {
            if (!e.ctrlKey && !e.metaKey) return;
            e.preventDefault();
            const factor = e.deltaY > 0 ? 1.12 : 0.89;
            const offset = camera.position.clone().sub(controls.target);
            const len = Math.max(2.5, Math.min(20, offset.length() * factor));
            offset.setLength(len);
            camera.position.copy(controls.target).add(offset);
            controls.update();
        };
        renderer.domElement.addEventListener('wheel', handleWheel, { passive: false });

        const ro = new ResizeObserver(() => {
            const w = Math.max(container.clientWidth, 1);
            const h = Math.max(container.clientHeight, 1);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h, false);
        });
        ro.observe(container);

        let raf = 0;
        const animate = () => {
            raf = window.requestAnimationFrame(animate);
            controls.update();
            renderer.render(scene, camera);
        };
        animate();

        return () => {
            window.cancelAnimationFrame(raf);
            ro.disconnect();
            renderer.domElement.removeEventListener('wheel', handleWheel);
            while (modelRoot.children.length > 0) {
                const c = modelRoot.children[0];
                disposeObjectTree(c);
                modelRoot.remove(c);
            }
            pmremTarget.dispose();
            controls.dispose();
            renderer.dispose();
            if (renderer.domElement.parentNode === container) {
                container.removeChild(renderer.domElement);
            }
            modelGroupRef.current = null;
            controlsRef.current = null;
            cameraRef.current = null;
        };
    }, []);

    // Update material when preset changes
    useEffect(() => {
        const root = modelGroupRef.current;
        if (!root) return;
        root.traverse((child) => {
            if ((child as THREE.Mesh).isMesh) {
                const mesh = child as THREE.Mesh;
                const oldMats = Array.isArray(mesh.material) ? mesh.material : [mesh.material];
                for (const om of oldMats) {
                    if (om) om.dispose();
                }
                mesh.material = createMaterialForPreset(preset);
            }
        });
    }, [preset]);

    // Load active scan or local buffer
    useEffect(() => {
        const root = modelGroupRef.current;
        if (!root) return;

        const clearModel = () => {
            while (root.children.length > 0) {
                const c = root.children[0];
                disposeObjectTree(c);
                root.remove(c);
            }
            setHasModel(false);
        };

        const parseAndMount = (buffer: ArrayBuffer, format: 'stl' | 'ply' | 'obj') => {
            clearModel();
            const mat = createMaterialForPreset(presetRef.current);
            let built: THREE.Object3D;

            if (format === 'stl') {
                const geom = new STLLoader().parse(buffer);
                geom.computeVertexNormals();
                built = new THREE.Mesh(geom, mat);
            } else if (format === 'ply') {
                const geom = new PLYLoader().parse(buffer);
                if (!geom.attributes.normal) geom.computeVertexNormals();
                built = new THREE.Mesh(geom, mat);
            } else {
                const text = new TextDecoder().decode(buffer);
                const obj = new OBJLoader().parse(text);
                let firstUsed = false;
                obj.traverse((child) => {
                    if ((child as THREE.Mesh).isMesh) {
                        const m = child as THREE.Mesh;
                        if (m.geometry && !m.geometry.attributes.normal) {
                            m.geometry.computeVertexNormals();
                        }
                        m.material = firstUsed ? createMaterialForPreset(presetRef.current) : mat;
                        firstUsed = true;
                    }
                });
                if (!firstUsed) mat.dispose();
                built = obj;
            }

            const wrapped = normalizeAndCenter(built);
            root.add(wrapped);
            setHasModel(true);
            cameraRef.current?.position.set(4.2, 3.4, 8.8);
            controlsRef.current?.target.set(0, 0, 0);
            controlsRef.current?.update();
        };

        if (activeScanId === 'local' && localFile) {
            setError(null);
            setLoading(false);
            try {
                parseAndMount(localFile.buffer, localFile.format);
            } catch {
                setError(isAr ? 'تعذر قراءة ملف المسح ثلاثي الأبعاد.' : 'Could not parse the selected 3D scan file.');
            }
            return;
        }

        const activeScan = scans.find((s) => s.id === activeScanId);
        if (!activeScan) {
            clearModel();
            return;
        }

        let cancelled = false;
        setLoading(true);
        setError(null);

        fetch(activeScan.url, { credentials: 'same-origin' })
            .then((res) => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.arrayBuffer();
            })
            .then((buf) => {
                if (cancelled) return;
                parseAndMount(buf, activeScan.format);
            })
            .catch(() => {
                if (!cancelled) {
                    setError(isAr ? 'تعذر تحميل ملف المسح ثلاثي الأبعاد.' : 'Failed to load 3D scan file.');
                }
            })
            .finally(() => {
                if (!cancelled) setLoading(false);
            });

        return () => {
            cancelled = true;
        };
    }, [activeScanId, scans, localFile, isAr]);

    const handleLocalPreview = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const fmt = detectFormat(file.name);
        if (!fmt) {
            setError(isAr ? 'الصيغ المدعومة: STL, PLY, OBJ فقط.' : 'Supported formats: STL, PLY, OBJ only.');
            return;
        }
        const buffer = await file.arrayBuffer();
        setLocalFile({ name: file.name, buffer, format: fmt });
        setActiveScanId('local');
    };

    const handleZoom = (factor: number) => {
        const cam = cameraRef.current;
        const ctrl = controlsRef.current;
        if (!cam || !ctrl) return;
        const offset = cam.position.clone().sub(ctrl.target);
        offset.setLength(Math.max(2.5, Math.min(20, offset.length() * factor)));
        cam.position.copy(ctrl.target).add(offset);
        ctrl.update();
    };

    const handleReset = () => {
        cameraRef.current?.position.set(4.2, 3.4, 8.8);
        controlsRef.current?.target.set(0, 0, 0);
        controlsRef.current?.update();
    };

    return (
        <div className="rounded-2xl border border-slate-800 bg-slate-950 overflow-hidden shadow-lg">
            {/* Toolbar */}
            <div className="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-900/90 border-b border-slate-800">
                <div className="flex flex-wrap items-center gap-2 min-w-0">
                    <span className="inline-flex items-center gap-1.5 text-xs font-bold text-primary-300">
                        <Box className="w-4 h-4" />
                        {isAr ? 'عارض المسح ثلاثي الأبعاد' : '3D Scan Viewer'}
                    </span>

                    {scans.length > 0 && (
                        <select
                            value={activeScanId === 'local' ? 'local' : (activeScanId ?? '')}
                            onChange={(e) => {
                                const val = e.target.value;
                                setActiveScanId(val === 'local' ? 'local' : Number(val));
                            }}
                            className="rounded-lg bg-slate-800 border-slate-700 text-xs text-slate-100 py-1 px-2"
                        >
                            {scans.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {s.title} ({s.format.toUpperCase()})
                                </option>
                            ))}
                            {localFile && (
                                <option value="local">{localFile.name}</option>
                            )}
                        </select>
                    )}

                    <label className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[11px] font-semibold text-slate-200 cursor-pointer transition">
                        <Upload className="w-3.5 h-3.5" />
                        <span>{isAr ? 'معاينة ملف محلي' : 'Preview STL/OBJ'}</span>
                        <input
                            type="file"
                            accept=".stl,.ply,.obj"
                            className="hidden"
                            onChange={(e) => { void handleLocalPreview(e); }}
                        />
                    </label>
                </div>

                <div className="flex items-center gap-1">
                    {(['stone', 'ivory', 'wireframe'] as MaterialPreset[]).map((p) => (
                        <button
                            key={p}
                            type="button"
                            onClick={() => setPreset(p)}
                            className={`px-2 py-1 rounded-lg text-[10px] font-semibold border transition ${
                                preset === p
                                    ? 'bg-primary-500 text-white border-primary-400'
                                    : 'bg-slate-800 text-slate-300 border-slate-700 hover:text-white'
                            }`}
                        >
                            {p === 'stone'
                                ? (isAr ? 'جبس' : 'Stone')
                                : p === 'ivory'
                                    ? (isAr ? 'عاجي' : 'Ivory')
                                    : (isAr ? 'شبكة' : 'Wire')}
                        </button>
                    ))}
                    <button
                        type="button"
                        onClick={() => handleZoom(0.84)}
                        className="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200"
                        title={isAr ? 'تكبير' : 'Zoom In'}
                    >
                        <ZoomIn className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={() => handleZoom(1.18)}
                        className="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200"
                        title={isAr ? 'تصغير' : 'Zoom Out'}
                    >
                        <ZoomOut className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={handleReset}
                        className="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200"
                        title={isAr ? 'إعادة ضبط' : 'Reset'}
                    >
                        <RotateCcw className="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>

            {/* Viewport */}
            <div
                dir="ltr"
                className={`relative w-full ${compact ? 'h-[340px]' : 'h-[320px] sm:h-[380px]'}`}
                style={{
                    background:
                        'radial-gradient(circle at 50% 45%, rgba(56,189,248,0.14) 0%, rgba(15,23,42,0.95) 60%, rgba(2,6,23,1) 100%)',
                }}
            >
                <div ref={mountRef} className="w-full h-full cursor-grab active:cursor-grabbing" />

                {loading && (
                    <div className="absolute inset-0 flex items-center justify-center bg-slate-950/60 text-xs font-semibold text-primary-200 backdrop-blur-sm">
                        {isAr ? 'جاري تحميل المسح ثلاثي الأبعاد...' : 'Loading 3D scan...'}
                    </div>
                )}

                {error && (
                    <div className="absolute inset-x-4 top-4 rounded-xl bg-rose-950/90 border border-rose-700 px-3 py-2 text-xs text-rose-200 text-center">
                        {error}
                    </div>
                )}

                {!loading && !error && !hasModel && (
                    <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-2 text-center px-6">
                        <Box className="w-8 h-8 text-slate-600" />
                        <p className="text-xs font-medium text-slate-400">
                            {isAr
                                ? 'لا توجد طبعات ثلاثية الأبعاد بعد. ارفع ملف STL أو PLY أو OBJ أو اضغط "معاينة ملف محلي".'
                                : 'No 3D intraoral scans yet. Upload an STL, PLY, or OBJ file or click "Preview STL/OBJ".'}
                        </p>
                        {uploadUrl && (
                            <a
                                href={uploadUrl}
                                className="pointer-events-auto text-[11px] font-semibold text-primary-400 hover:underline"
                            >
                                {isAr ? 'الانتقال لملف المريض لرفع المسح ←' : 'Go to patient profile to upload →'}
                            </a>
                        )}
                    </div>
                )}
            </div>

            <div className="px-3.5 py-2 bg-slate-950 border-t border-slate-800/80 text-[10px] text-slate-400 flex flex-wrap items-center justify-between gap-2">
                <span>
                    {isAr ? 'يدعم iTero / 3Shape / Medit بصيغ STL, PLY, OBJ' : 'Supports iTero / 3Shape / Medit exports (STL, PLY, OBJ)'}
                </span>
                <span>
                    {isAr ? 'اسحب للتدوير • Ctrl + العجلة للتكبير' : 'Drag to rotate • Ctrl + wheel to zoom'}
                </span>
            </div>
        </div>
    );
};

export default DentalScanViewer3D;
