import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import {
    ADULT_LOWER,
    ADULT_UPPER,
    classifyToothVisualState,
    computeArchLayout,
    DECIDUOUS_LOWER,
    DECIDUOUS_UPPER,
    type ChartViewStage,
    type ToothKind,
    type ToothPlacement,
    type ToothSurface,
} from '../dentalAnatomy';
import type { ToothFinding, ToothRecord, ToothStatus } from '../types';
import {
    createGingivaArchGeometry,
    createImplantFixtureGeometry,
    createLesionPatchGeometry,
    createOrthoBracketGeometry,
    createRootCanalGeometry,
    createToothCrownGeometry,
    createToothRootGeometry,
} from './DentalGeometryBuilder';
import { createDentalTextureSet, type DentalTextureSet } from './DentalTextureFactory';

export type ArchFilter = 'both' | 'upper' | 'lower';
export type CameraPreset = 'front' | 'upper' | 'lower' | 'left' | 'right' | 'occlusal' | 'reset';

export interface ProjectedToothLabel {
    tooth: number;
    x: number;
    y: number;
    visible: boolean;
    dimmed: boolean;
    status: ToothStatus | null;
    isMissing: boolean;
    hasDecay: boolean;
    hasOldWork: boolean;
    isSelected: boolean;
    isHovered: boolean;
}

export interface DentalVisualUpdateParams {
    selectedTooth: number | null;
    hoveredTooth: number | null;
    recordsByTooth: Map<number, ToothRecord[]>;
    findingsByTooth: Map<number, ToothFinding[]>;
    previewShade?: string | null;
    viewStage: ChartViewStage;
}

export interface DentalSceneCallbacks {
    onSelectTooth: (tooth: number) => void;
    onHoverTooth: (tooth: number | null, clientX: number, clientY: number) => void;
    onLabelsUpdate?: (labels: ProjectedToothLabel[]) => void;
    onUnavailable?: () => void;
}

type SurfaceSlot = 'M' | 'O' | 'D' | 'B' | 'L';
const SURFACE_SLOTS: SurfaceSlot[] = ['M', 'O', 'D', 'B', 'L'];

interface ToothNode {
    placement: ToothPlacement;
    group: THREE.Group;
    crownMesh: THREE.Mesh<THREE.BufferGeometry, THREE.MeshPhysicalMaterial>;
    rootMesh: THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>;
    veneerShell: THREE.Mesh<THREE.BufferGeometry, THREE.MeshPhysicalMaterial>;
    implantMesh: THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>;
    decayPatches: Record<SurfaceSlot, THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>>;
    fillingPatches: Record<SurfaceSlot, THREE.Mesh<THREE.BufferGeometry, THREE.MeshPhysicalMaterial>>;
    rctCanalMesh: THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>;
    rctAccessDot: THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>;
    oldWorkBand: THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>;
    orthoBracket: THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>;
    statusDot: THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>;
}

const DEFAULT_ENAMEL = '#f7f3ea';
const MISSING_GHOST = '#94a3b8';
const DECAY_COLOR = '#4b2c1a';
const OLD_WORK_COLOR = '#8c96a4';
const FILLING_COLOR = '#38bdf8';
const CROWN_DEFAULT_TINT = '#a78bfa';
const RCT_COLOR = '#f43f5e';
const EXTRACT_COLOR = '#64748b';
const SELECTED_BLUE = '#5590ff';
const SELECTED_EMISSIVE = '#2563eb';
const HOVER_EMISSIVE = '#38bdf8';

const STATUS_DOT_HEX: Record<ToothStatus, string> = {
    planned: '#f59e0b',
    in_progress: '#f43f5e',
    completed: '#10b981',
};

function configureSurfacePatch(
    patch: THREE.Mesh,
    slot: SurfaceSlot,
    isUpper: boolean,
    isRightSide: boolean,
): void {
    const ySign = isUpper ? -1 : 1;
    const occlY = isUpper ? -0.44 : 0.44;
    const midY = isUpper ? -0.06 : 0.06;
    const mesialDir = isRightSide ? 1 : -1;

    switch (slot) {
        case 'O':
            patch.position.set(0, occlY, 0.02);
            patch.scale.set(1.22, 0.42, 1.12);
            break;
        case 'M':
            patch.position.set(mesialDir * 0.44, midY + ySign * 0.08, 0.06);
            patch.scale.set(0.42, 0.96, 0.80);
            break;
        case 'D':
            patch.position.set(-mesialDir * 0.44, midY + ySign * 0.08, 0.06);
            patch.scale.set(0.42, 0.96, 0.80);
            break;
        case 'L':
            patch.position.set(0, midY, -0.39);
            patch.scale.set(0.96, 0.82, 0.42);
            break;
        case 'B':
        default:
            patch.position.set(0, midY, 0.42);
            patch.scale.set(0.96, 0.82, 0.42);
            break;
    }
}

function toSurfaceSlot(s: ToothSurface): SurfaceSlot {
    return s === 'I' ? 'O' : s;
}

/**
 * Generates a lightweight custom clinical studio PMREM environment:
 * dark charcoal enclosure with crisp overhead/front softbox panels, cool rim strips,
 * and subtle warm lower oral bounce so wet enamel and mucosa show sharp reflections
 * without flat white wash-out. Disposes all temporary resources immediately.
 */
function createClinicalStudioEnv(renderer: THREE.WebGLRenderer): THREE.WebGLRenderTarget {
    const pmrem = new THREE.PMREMGenerator(renderer);
    pmrem.compileEquirectangularShader();

    const envScene = new THREE.Scene();
    const disposables: Array<{ dispose: () => void }> = [];

    const roomGeo = new THREE.BoxGeometry(24, 18, 24);
    const roomMat = new THREE.MeshBasicMaterial({ color: '#0b1220', side: THREE.BackSide });
    envScene.add(new THREE.Mesh(roomGeo, roomMat));
    disposables.push(roomGeo, roomMat);

    const addPanel = (
        w: number,
        h: number,
        color: THREE.Color,
        pos: [number, number, number],
        lookAt: [number, number, number] = [0, 0, 0],
    ) => {
        const geo = new THREE.PlaneGeometry(w, h);
        const mat = new THREE.MeshBasicMaterial({ color, side: THREE.DoubleSide });
        const mesh = new THREE.Mesh(geo, mat);
        mesh.position.set(pos[0], pos[1], pos[2]);
        mesh.lookAt(lookAt[0], lookAt[1], lookAt[2]);
        envScene.add(mesh);
        disposables.push(geo, mat);
    };

    // Main overhead dental operatory softbox
    addPanel(10, 4.5, new THREE.Color(2.4, 2.38, 2.32), [2.5, 7.2, 5.5]);
    // Crisp front-left fill softbox strip
    addPanel(5.5, 7.5, new THREE.Color(1.45, 1.52, 1.65), [-7.5, 2.8, 6.2]);
    // Cool rear rim strip for edge definition
    addPanel(12, 3.0, new THREE.Color(0.95, 1.35, 1.85), [-2.0, 4.0, -9.0]);
    // Subtle warm lower oral bounce
    addPanel(14, 10, new THREE.Color(0.55, 0.28, 0.34), [0, -7.2, 2.0]);

    const target = pmrem.fromScene(envScene, 0.03);
    for (const d of disposables) d.dispose();
    pmrem.dispose();
    return target;
}

export class DentalArchScene {
    private container: HTMLElement;
    private callbacks: DentalSceneCallbacks;
    private renderer: THREE.WebGLRenderer;
    private scene: THREE.Scene;
    private camera: THREE.PerspectiveCamera;
    private controls: OrbitControls;
    private pmremTarget: THREE.WebGLRenderTarget;
    private textures: DentalTextureSet;
    private archRoot: THREE.Group;
    private upperGroup: THREE.Group;
    private lowerGroup: THREE.Group;
    private upperOverlayGroup: THREE.Group;
    private lowerOverlayGroup: THREE.Group;
    private upperGumMesh: THREE.Mesh | null = null;
    private lowerGumMesh: THREE.Mesh | null = null;
    private hitMeshes: THREE.Mesh[] = [];
    private toothNodes = new Map<number, ToothNode>();

    // Shared geometries (owned and disposed on teardown)
    private crownGeoms = new Map<string, THREE.BufferGeometry>();
    private rootGeoms = new Map<string, THREE.BufferGeometry>();
    private rctUpperGeom: THREE.BufferGeometry;
    private rctLowerGeom: THREE.BufferGeometry;
    private implantGeom: THREE.BufferGeometry;
    private bracketGeom: THREE.BufferGeometry;
    private patchGeom: THREE.BufferGeometry;
    private dotGeom: THREE.BufferGeometry;
    private rctAccessGeom: THREE.BufferGeometry;
    private oldWorkGeom: THREE.BufferGeometry;
    private upperGingivaGeom: THREE.BufferGeometry | null = null;
    private lowerGingivaGeom: THREE.BufferGeometry | null = null;

    // Shared materials (owned and disposed on teardown)
    private gingivaMaterial: THREE.MeshPhysicalMaterial;
    private sharedRootMat: THREE.MeshStandardMaterial;
    private sharedImplantMat: THREE.MeshStandardMaterial;
    private sharedBracketMat: THREE.MeshStandardMaterial;
    private sharedWireMat: THREE.MeshStandardMaterial;
    private sharedBridgeMat: THREE.MeshPhysicalMaterial;
    private sharedDecayMat: THREE.MeshStandardMaterial;
    private sharedOldWorkMat: THREE.MeshStandardMaterial;
    private sharedRctMat: THREE.MeshStandardMaterial;

    private dentitionType: 'adult' | 'deciduous';
    private archFilter: ArchFilter = 'both';
    private jawOpenAmount = 0.32;
    private lastVisualParams: DentalVisualUpdateParams | null = null;
    private lastOverlaySignature = '';

    // Smooth camera transition state (no allocations in RAF loop)
    private camAnimActive = false;
    private camTargetPos = new THREE.Vector3(0, 0.55, 10.6);
    private camTargetLook = new THREE.Vector3(0, 0.0, 0.1);
    private minDistance = 4.2;
    private maxDistance = 17.5;

    // Pointer / raycast scratch objects
    private raycaster = new THREE.Raycaster();
    private pointerNDC = new THREE.Vector2();
    private scratchVec = new THREE.Vector3();
    private scratchNormal = new THREE.Vector3();
    private scratchToCam = new THREE.Vector3();
    private pointerDownX = 0;
    private pointerDownY = 0;
    private isDragging = false;
    private hoveredTooth: number | null = null;

    private rafId: number | null = null;
    private resizeObserver: ResizeObserver;
    private disposed = false;
    private lastLabelSignature = '';
    private unavailableNotified = false;

    constructor(
        container: HTMLElement,
        initialDentition: 'adult' | 'deciduous',
        callbacks: DentalSceneCallbacks,
    ) {
        this.container = container;
        this.dentitionType = initialDentition;
        this.callbacks = callbacks;

        const width = Math.max(container.clientWidth, 300);
        const height = Math.max(container.clientHeight, 300);

        this.renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            preserveDrawingBuffer: true,
        });
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        this.renderer.setSize(width, height, false);
        this.renderer.domElement.style.width = '100%';
        this.renderer.domElement.style.height = '100%';
        this.renderer.domElement.style.display = 'block';
        this.renderer.domElement.style.touchAction = 'pan-y';
        this.renderer.outputColorSpace = THREE.SRGBColorSpace;
        this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
        this.renderer.toneMappingExposure = 0.96;
        this.renderer.shadowMap.enabled = true;
        this.renderer.shadowMap.type = THREE.PCFShadowMap;
        this.renderer.debug.onShaderError = (gl, _program, glVertexShader, glFragmentShader) => {
            // eslint-disable-next-line no-console
            console.error('Dental 3D chart shader compile/link failed; switching to 2D fallback.', {
                vertex: gl.getShaderInfoLog(glVertexShader),
                fragment: gl.getShaderInfoLog(glFragmentShader),
            });
            this.notifyUnavailable();
        };
        container.appendChild(this.renderer.domElement);

        this.scene = new THREE.Scene();

        // Custom clinical studio softbox PMREM reflections
        this.pmremTarget = createClinicalStudioEnv(this.renderer);
        this.scene.environment = this.pmremTarget.texture;

        // Procedural stippled gingiva & micro-textured enamel PBR maps
        this.textures = createDentalTextureSet(this.renderer.capabilities.getMaxAnisotropy());

        const startDist = initialDentition === 'deciduous' ? 8.4 : 10.6;
        this.camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 100);
        this.camera.position.set(0, 0.55, startDist);
        this.camTargetPos.set(0, 0.55, startDist);

        // Balanced clinical studio lighting with tight soft key shadow
        const hemi = new THREE.HemisphereLight('#f8fafc', '#3d222b', 0.58);
        this.scene.add(hemi);

        const keyLight = new THREE.DirectionalLight('#fff9f2', 1.65);
        keyLight.position.set(4.5, 7.5, 8.5);
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.set(1024, 1024);
        keyLight.shadow.camera.left = -5.5;
        keyLight.shadow.camera.right = 5.5;
        keyLight.shadow.camera.top = 5.5;
        keyLight.shadow.camera.bottom = -5.5;
        keyLight.shadow.camera.near = 2;
        keyLight.shadow.camera.far = 22;
        keyLight.shadow.bias = -0.0004;
        keyLight.shadow.normalBias = 0.025;
        keyLight.shadow.radius = 3;
        this.scene.add(keyLight);

        const rimLight = new THREE.DirectionalLight('#93c5fd', 0.80);
        rimLight.position.set(-6.5, 3.5, -6.0);
        this.scene.add(rimLight);

        const fillLight = new THREE.PointLight('#fff1f2', 0.35, 22);
        fillLight.position.set(-3.5, -2.5, 7.5);
        this.scene.add(fillLight);

        this.controls = new OrbitControls(this.camera, this.renderer.domElement);
        this.controls.enableDamping = true;
        this.controls.dampingFactor = 0.08;
        this.controls.enablePan = false;
        // Keep normal wheel scrolling free for the page; Ctrl/Cmd+Wheel zooms manually
        this.controls.enableZoom = false;
        this.controls.minDistance = this.minDistance;
        this.controls.maxDistance = this.maxDistance;
        this.controls.minPolarAngle = 0.18;
        this.controls.maxPolarAngle = Math.PI - 0.18;
        this.controls.target.set(0, 0.0, 0.1);
        this.controls.update();

        // Shared reusable geometries
        this.rctUpperGeom = createRootCanalGeometry(true);
        this.rctLowerGeom = createRootCanalGeometry(false);
        this.implantGeom = createImplantFixtureGeometry();
        this.bracketGeom = createOrthoBracketGeometry();
        this.patchGeom = createLesionPatchGeometry();
        this.dotGeom = new THREE.SphereGeometry(0.068, 12, 10);
        this.rctAccessGeom = new THREE.SphereGeometry(0.11, 12, 10);
        this.oldWorkGeom = new THREE.CylinderGeometry(0.36, 0.34, 0.18, 20);

        // Shared materials
        this.gingivaMaterial = new THREE.MeshPhysicalMaterial({
            color: '#ffffff',
            vertexColors: true,
            map: this.textures.gingivaMap,
            bumpMap: this.textures.gingivaBumpMap,
            bumpScale: 0.024,
            roughnessMap: this.textures.gingivaRoughnessMap,
            roughness: 0.48,
            metalness: 0.0,
            clearcoat: 0.55,
            clearcoatRoughness: 0.22,
            sheen: 0.42,
            sheenRoughness: 0.60,
            sheenColor: new THREE.Color('#ffccd5'),
            envMapIntensity: 0.68,
            opacity: 1.0,
            transparent: false,
            depthWrite: true,
        });

        this.sharedRootMat = new THREE.MeshStandardMaterial({
            color: '#e6dbc0',
            roughness: 0.55,
            metalness: 0.04,
        });

        this.sharedImplantMat = new THREE.MeshStandardMaterial({
            color: '#cbd5e1',
            metalness: 0.92,
            roughness: 0.22,
        });

        this.sharedBracketMat = new THREE.MeshStandardMaterial({
            color: '#e2e8f0',
            metalness: 0.94,
            roughness: 0.16,
        });

        this.sharedWireMat = new THREE.MeshStandardMaterial({
            color: '#f1f5f9',
            metalness: 0.95,
            roughness: 0.14,
        });

        this.sharedBridgeMat = new THREE.MeshPhysicalMaterial({
            color: '#f2ead9',
            roughness: 0.16,
            clearcoat: 0.95,
            clearcoatRoughness: 0.10,
            envMapIntensity: 0.80,
        });

        this.sharedDecayMat = new THREE.MeshStandardMaterial({
            color: DECAY_COLOR,
            roughness: 0.9,
            metalness: 0.0,
        });

        this.sharedOldWorkMat = new THREE.MeshStandardMaterial({
            color: OLD_WORK_COLOR,
            metalness: 0.80,
            roughness: 0.32,
        });

        this.sharedRctMat = new THREE.MeshStandardMaterial({
            color: RCT_COLOR,
            emissive: new THREE.Color(RCT_COLOR),
            emissiveIntensity: 0.55,
            roughness: 0.25,
        });

        this.archRoot = new THREE.Group();
        this.upperGroup = new THREE.Group();
        this.lowerGroup = new THREE.Group();
        this.upperOverlayGroup = new THREE.Group();
        this.lowerOverlayGroup = new THREE.Group();
        this.upperGroup.add(this.upperOverlayGroup);
        this.lowerGroup.add(this.lowerOverlayGroup);
        this.archRoot.add(this.upperGroup);
        this.archRoot.add(this.lowerGroup);
        this.scene.add(this.archRoot);

        // Pre-build tooth crown & root geometries for all 5 classes (upper & lower)
        const kinds: ToothKind[] = ['central_incisor', 'lateral_incisor', 'canine', 'premolar', 'molar'];
        for (const k of kinds) {
            this.crownGeoms.set(`${k}_u`, createToothCrownGeometry(k, true));
            this.crownGeoms.set(`${k}_l`, createToothCrownGeometry(k, false));
            this.rootGeoms.set(`${k}_u`, createToothRootGeometry(k, true));
            this.rootGeoms.set(`${k}_l`, createToothRootGeometry(k, false));
        }

        this.buildArch(initialDentition);
        this.setJawOpen(this.jawOpenAmount);
        this.bindEvents();

        this.resizeObserver = new ResizeObserver(() => this.resize());
        this.resizeObserver.observe(this.container);

        this.animate();
    }

    private bindEvents(): void {
        const dom = this.renderer.domElement;
        dom.addEventListener('pointerdown', this.handlePointerDown);
        dom.addEventListener('pointermove', this.handlePointerMove);
        dom.addEventListener('pointerup', this.handlePointerUp);
        dom.addEventListener('pointerleave', this.handlePointerLeave);
        dom.addEventListener('wheel', this.handleWheel, { passive: false });
    }

    private notifyUnavailable(): void {
        if (this.unavailableNotified || this.disposed) return;
        this.unavailableNotified = true;
        this.callbacks.onUnavailable?.();
    }

    private handlePointerDown = (e: PointerEvent): void => {
        this.camAnimActive = false;
        this.pointerDownX = e.clientX;
        this.pointerDownY = e.clientY;
        this.isDragging = false;
    };

    private handlePointerMove = (e: PointerEvent): void => {
        if (Math.hypot(e.clientX - this.pointerDownX, e.clientY - this.pointerDownY) > 5) {
            this.isDragging = true;
        }
        const hitTooth = this.pickTooth(e.clientX, e.clientY);
        if (hitTooth !== this.hoveredTooth) {
            this.hoveredTooth = hitTooth;
            this.renderer.domElement.style.cursor = hitTooth !== null ? 'pointer' : 'grab';
            if (this.lastVisualParams) {
                this.applyVisualState({ ...this.lastVisualParams, hoveredTooth: hitTooth });
            }
            this.emitLabels(true);
        }
        this.callbacks.onHoverTooth(hitTooth, e.clientX, e.clientY);
    };

    private handlePointerUp = (e: PointerEvent): void => {
        if (this.isDragging) return;
        const dist = Math.hypot(e.clientX - this.pointerDownX, e.clientY - this.pointerDownY);
        if (dist <= 6) {
            const hitTooth = this.pickTooth(e.clientX, e.clientY);
            if (hitTooth !== null) {
                this.callbacks.onSelectTooth(hitTooth);
            }
        }
    };

    private handlePointerLeave = (): void => {
        if (this.hoveredTooth !== null) {
            this.hoveredTooth = null;
            this.renderer.domElement.style.cursor = 'grab';
            if (this.lastVisualParams) {
                this.applyVisualState({ ...this.lastVisualParams, hoveredTooth: null });
            }
            this.emitLabels(true);
            this.callbacks.onHoverTooth(null, 0, 0);
        }
    };

    private handleWheel = (e: WheelEvent): void => {
        if (!e.ctrlKey && !e.metaKey) return;
        e.preventDefault();
        this.camAnimActive = false;
        const factor = e.deltaY > 0 ? 1.12 : 0.89;
        this.zoomBy(factor);
    };

    private pickTooth(clientX: number, clientY: number): number | null {
        const rect = this.renderer.domElement.getBoundingClientRect();
        if (rect.width === 0 || rect.height === 0) return null;
        this.pointerNDC.x = ((clientX - rect.left) / rect.width) * 2 - 1;
        this.pointerNDC.y = -((clientY - rect.top) / rect.height) * 2 + 1;
        this.raycaster.setFromCamera(this.pointerNDC, this.camera);

        const activeHits = this.hitMeshes.filter((m) => {
            const p = m.parent?.parent;
            return p ? p.visible : true;
        });
        const hits = this.raycaster.intersectObjects(activeHits, false);
        if (hits.length === 0) return null;
        const tooth = hits[0].object.userData.toothNumber as number | undefined;
        return typeof tooth === 'number' ? tooth : null;
    }

    private clearOverlayGroup(group: THREE.Group): void {
        while (group.children.length > 0) {
            const child = group.children[0] as THREE.Mesh;
            if (child.geometry) child.geometry.dispose();
            group.remove(child);
        }
    }

    private clearArchMeshes(): void {
        this.clearOverlayGroup(this.upperOverlayGroup);
        this.clearOverlayGroup(this.lowerOverlayGroup);
        this.lastOverlaySignature = '';

        for (const node of this.toothNodes.values()) {
            node.crownMesh.material.dispose();
            node.veneerShell.material.dispose();
            for (const slot of SURFACE_SLOTS) {
                node.fillingPatches[slot].material.dispose();
            }
            node.statusDot.material.dispose();
        }
        this.toothNodes.clear();
        this.hitMeshes = [];
        this.upperGumMesh = null;
        this.lowerGumMesh = null;

        while (this.upperGroup.children.length > 0) {
            this.upperGroup.remove(this.upperGroup.children[0]);
        }
        while (this.lowerGroup.children.length > 0) {
            this.lowerGroup.remove(this.lowerGroup.children[0]);
        }
        this.upperGroup.add(this.upperOverlayGroup);
        this.lowerGroup.add(this.lowerOverlayGroup);

        if (this.upperGingivaGeom) {
            this.upperGingivaGeom.dispose();
            this.upperGingivaGeom = null;
        }
        if (this.lowerGingivaGeom) {
            this.lowerGingivaGeom.dispose();
            this.lowerGingivaGeom = null;
        }
    }

    private buildArch(type: 'adult' | 'deciduous'): void {
        this.clearArchMeshes();
        this.dentitionType = type;

        const layout = computeArchLayout(type);
        const upperPlacements = layout.filter((p) => p.jaw === 'upper');
        const lowerPlacements = layout.filter((p) => p.jaw === 'lower');

        this.upperGingivaGeom = createGingivaArchGeometry('upper', type, upperPlacements);
        this.lowerGingivaGeom = createGingivaArchGeometry('lower', type, lowerPlacements);

        const upperGum = new THREE.Mesh(this.upperGingivaGeom, this.gingivaMaterial);
        const lowerGum = new THREE.Mesh(this.lowerGingivaGeom, this.gingivaMaterial);
        upperGum.castShadow = true;
        upperGum.receiveShadow = true;
        lowerGum.castShadow = true;
        lowerGum.receiveShadow = true;
        upperGum.renderOrder = 2;
        lowerGum.renderOrder = 2;
        this.upperGumMesh = upperGum;
        this.lowerGumMesh = lowerGum;
        this.upperGroup.add(upperGum);
        this.lowerGroup.add(lowerGum);

        for (const p of layout) {
            const isUpper = p.jaw === 'upper';
            const geomKey = `${p.kind}_${isUpper ? 'u' : 'l'}`;
            const crownGeom = this.crownGeoms.get(geomKey);
            const rootGeom = this.rootGeoms.get(geomKey);
            if (!crownGeom || !rootGeom) continue;

            const group = new THREE.Group();
            group.position.set(p.x, p.y, p.z);
            group.rotation.order = 'YXZ';
            group.rotation.y = p.rotY;
            group.rotation.x = p.tiltX;
            group.scale.set(p.scaleX, p.scaleY, p.scaleZ);

            // Wet glossy enamel crown with vertex-color cervical/interproximal/fossa AO
            const crownMat = new THREE.MeshPhysicalMaterial({
                color: DEFAULT_ENAMEL,
                vertexColors: true,
                bumpMap: this.textures.enamelBumpMap,
                bumpScale: 0.0025,
                roughnessMap: this.textures.enamelRoughnessMap,
                roughness: 0.16,
                metalness: 0.0,
                ior: 1.62,
                clearcoat: 1.0,
                clearcoatRoughness: 0.08,
                envMapIntensity: 0.78,
                transparent: false,
                opacity: 1.0,
            });
            const crownMesh = new THREE.Mesh(crownGeom, crownMat);
            crownMesh.castShadow = true;
            crownMesh.receiveShadow = true;
            crownMesh.userData.toothNumber = p.tooth;
            group.add(crownMesh);
            this.hitMeshes.push(crownMesh);

            // Anatomical dentin root (visible when gums are translucent / X-Ray mode)
            const rootMesh = new THREE.Mesh(rootGeom, this.sharedRootMat);
            rootMesh.renderOrder = 0;
            group.add(rootMesh);

            // Subtle glossy labial veneer overlay
            const veneerMat = new THREE.MeshPhysicalMaterial({
                color: '#fafaf6',
                roughness: 0.12,
                clearcoat: 1.0,
                clearcoatRoughness: 0.06,
                transparent: true,
                opacity: 0.92,
                envMapIntensity: 0.80,
            });
            const veneerShell = new THREE.Mesh(crownGeom, veneerMat);
            veneerShell.scale.set(1.025, 1.0, 0.34);
            veneerShell.position.set(0, 0, 0.36);
            veneerShell.visible = false;
            group.add(veneerShell);

            // Titanium implant screw anchored inside jawbone + abutment inside crown
            const implantMesh = new THREE.Mesh(this.implantGeom, this.sharedImplantMat);
            implantMesh.rotation.x = isUpper ? 0 : Math.PI;
            implantMesh.position.set(0, isUpper ? 0.26 : -0.26, 0);
            implantMesh.renderOrder = 1;
            implantMesh.visible = false;
            group.add(implantMesh);

            // Multi-surface decay & filling patches (M, O, D, B, L)
            const decayPatches = {} as Record<SurfaceSlot, THREE.Mesh<THREE.BufferGeometry, THREE.MeshStandardMaterial>>;
            const fillingPatches = {} as Record<SurfaceSlot, THREE.Mesh<THREE.BufferGeometry, THREE.MeshPhysicalMaterial>>;
            for (const slot of SURFACE_SLOTS) {
                const dPatch = new THREE.Mesh(this.patchGeom, this.sharedDecayMat);
                configureSurfacePatch(dPatch, slot, isUpper, p.isRightSide);
                dPatch.visible = false;
                group.add(dPatch);
                decayPatches[slot] = dPatch;

                const fMat = new THREE.MeshPhysicalMaterial({
                    color: FILLING_COLOR,
                    roughness: 0.24,
                    clearcoat: 0.72,
                });
                const fPatch = new THREE.Mesh(this.patchGeom, fMat);
                configureSurfacePatch(fPatch, slot, isUpper, p.isRightSide);
                fPatch.visible = false;
                group.add(fPatch);
                fillingPatches[slot] = fPatch;
            }

            // Endodontic root canal inside root (X-Ray mode) + occlusal access indicator
            const rctCanalMesh = new THREE.Mesh(isUpper ? this.rctUpperGeom : this.rctLowerGeom, this.sharedRctMat);
            rctCanalMesh.scale.set(1.35, 1.0, 1.35);
            rctCanalMesh.renderOrder = 3;
            rctCanalMesh.visible = false;
            group.add(rctCanalMesh);

            const rctAccessDot = new THREE.Mesh(this.rctAccessGeom, this.sharedRctMat);
            rctAccessDot.position.set(0, isUpper ? -0.45 : 0.45, 0.0);
            rctAccessDot.visible = false;
            group.add(rctAccessDot);

            // Old restoration metallic band
            const oldWorkBand = new THREE.Mesh(this.oldWorkGeom, this.sharedOldWorkMat);
            oldWorkBand.position.set(0, isUpper ? -0.34 : 0.34, 0);
            oldWorkBand.visible = false;
            group.add(oldWorkBand);

            // Sculpted twin-wing metallic orthodontic bracket on labial face
            const orthoBracket = new THREE.Mesh(this.bracketGeom, this.sharedBracketMat);
            orthoBracket.position.set(0, isUpper ? -0.02 : 0.02, 0.50);
            orthoBracket.castShadow = true;
            orthoBracket.visible = false;
            group.add(orthoBracket);

            // Subtle status indicator dot on buccal surface (aspect-ratio compensated)
            const statusMat = new THREE.MeshStandardMaterial({
                color: '#f59e0b',
                emissive: new THREE.Color('#f59e0b'),
                emissiveIntensity: 0.55,
                roughness: 0.25,
            });
            const statusDot = new THREE.Mesh(this.dotGeom, statusMat);
            const avgS = (p.scaleX + p.scaleY + p.scaleZ) / 3;
            statusDot.scale.set(avgS / p.scaleX, avgS / p.scaleY, avgS / p.scaleZ);
            statusDot.position.set(0, isUpper ? -0.32 : 0.32, 0.44);
            statusDot.visible = false;
            group.add(statusDot);

            const targetParent = isUpper ? this.upperGroup : this.lowerGroup;
            targetParent.add(group);

            this.toothNodes.set(p.tooth, {
                placement: p,
                group,
                crownMesh,
                rootMesh,
                veneerShell,
                implantMesh,
                decayPatches,
                fillingPatches,
                rctCanalMesh,
                rctAccessDot,
                oldWorkBand,
                orthoBracket,
                statusDot,
            });
        }

        if (this.lastVisualParams) {
            this.applyVisualState(this.lastVisualParams);
        }
        this.emitLabels(true);
    }

    private rebuildArchOverlays(params: DentalVisualUpdateParams): void {
        const isDeciduous = this.dentitionType === 'deciduous';
        const upperOrder = isDeciduous ? DECIDUOUS_UPPER : ADULT_UPPER;
        const lowerOrder = isDeciduous ? DECIDUOUS_LOWER : ADULT_LOWER;

        const collectStates = (order: number[]) =>
            order.map((tooth) => {
                const vis = classifyToothVisualState(
                    params.recordsByTooth.get(tooth) ?? [],
                    params.findingsByTooth.get(tooth) ?? [],
                    null,
                    params.viewStage,
                );
                return { tooth, ortho: vis.hasOrthodontics, bridge: vis.hasBridge };
            });

        const upperStates = collectStates(upperOrder);
        const lowerStates = collectStates(lowerOrder);
        const sig = `${this.dentitionType}|${params.viewStage}|U:${upperStates.map((s) => `${s.ortho ? 'O' : ''}${s.bridge ? 'B' : ''}`).join(',')}|L:${lowerStates.map((s) => `${s.ortho ? 'O' : ''}${s.bridge ? 'B' : ''}`).join(',')}`;

        if (sig === this.lastOverlaySignature) return;
        this.lastOverlaySignature = sig;

        this.clearOverlayGroup(this.upperOverlayGroup);
        this.clearOverlayGroup(this.lowerOverlayGroup);

        const buildForJaw = (
            states: { tooth: number; ortho: boolean; bridge: boolean }[],
            targetGroup: THREE.Group,
            isUpper: boolean,
        ) => {
            // 1. Orthodontic archwire connecting all bracketed teeth in sequence
            const bracketPoints: THREE.Vector3[] = [];
            for (const s of states) {
                if (!s.ortho) continue;
                const node = this.toothNodes.get(s.tooth);
                if (!node) continue;
                const pt = new THREE.Vector3(0, isUpper ? -0.02 : 0.02, 0.56);
                node.group.localToWorld(pt);
                node.group.parent?.worldToLocal(pt);
                bracketPoints.push(pt);
            }
            if (bracketPoints.length >= 2) {
                const curve = new THREE.CatmullRomCurve3(bracketPoints, false, 'centripetal');
                const wireGeom = new THREE.TubeGeometry(curve, bracketPoints.length * 10, 0.026, 8, false);
                const wireMesh = new THREE.Mesh(wireGeom, this.sharedWireMat);
                targetGroup.add(wireMesh);
            }

            // 2. Porcelain bridge connectors linking adjacent bridge teeth
            for (let i = 0; i < states.length - 1; i++) {
                if (!states[i].bridge || !states[i + 1].bridge) continue;
                const nodeA = this.toothNodes.get(states[i].tooth);
                const nodeB = this.toothNodes.get(states[i + 1].tooth);
                if (!nodeA || !nodeB) continue;

                const ptA = new THREE.Vector3(0, isUpper ? -0.06 : 0.06, 0.05);
                const ptB = new THREE.Vector3(0, isUpper ? -0.06 : 0.06, 0.05);
                nodeA.group.localToWorld(ptA);
                nodeB.group.localToWorld(ptB);
                nodeA.group.parent?.worldToLocal(ptA);
                nodeB.group.parent?.worldToLocal(ptB);

                const connCurve = new THREE.LineCurve3(ptA, ptB);
                const connGeom = new THREE.TubeGeometry(connCurve, 4, 0.14, 12, false);
                const connMesh = new THREE.Mesh(connGeom, this.sharedBridgeMat);
                targetGroup.add(connMesh);
            }
        };

        buildForJaw(upperStates, this.upperOverlayGroup, true);
        buildForJaw(lowerStates, this.lowerOverlayGroup, false);
    }

    public setDentition(type: 'adult' | 'deciduous'): void {
        if (this.disposed || type === this.dentitionType) return;
        this.buildArch(type);
        this.setJawOpen(this.jawOpenAmount);
        this.setArchFilter(this.archFilter);
    }

    public setGumOpacity(opacity: number): void {
        if (this.disposed) return;
        const clamped = Math.max(0.15, Math.min(1.0, opacity));
        this.gingivaMaterial.opacity = clamped;
        const isTransparent = clamped < 0.99;
        this.gingivaMaterial.transparent = isTransparent;
        this.gingivaMaterial.depthWrite = !isTransparent;
        this.gingivaMaterial.needsUpdate = true;

        // In X-Ray mode (< 0.72), fade dentin roots and disable gum shadow casting so internal anatomy shines clearly
        const xrayMode = clamped < 0.72;
        if (this.upperGumMesh) this.upperGumMesh.castShadow = !xrayMode;
        if (this.lowerGumMesh) this.lowerGumMesh.castShadow = !xrayMode;

        this.sharedRootMat.transparent = xrayMode;
        this.sharedRootMat.opacity = xrayMode ? 0.36 : 1.0;
        this.sharedRootMat.depthWrite = !xrayMode;
        this.sharedRootMat.needsUpdate = true;
    }

    public setJawOpen(amount: number): void {
        if (this.disposed) return;
        const clamped = Math.max(0, Math.min(1, amount));
        this.jawOpenAmount = clamped;
        this.upperGroup.position.set(0, clamped * 0.42, 0);
        this.lowerGroup.position.set(0, -clamped * 0.42, -clamped * 0.18);
        this.lowerGroup.rotation.x = clamped * 0.20;
        this.emitLabels(true);
    }

    public captureSnapshot(): string {
        const previousBackground = this.scene.background;
        this.scene.background = new THREE.Color('#0b1220');
        this.renderer.render(this.scene, this.camera);
        const dataUrl = this.renderer.domElement.toDataURL('image/png');
        this.scene.background = previousBackground;
        this.renderer.render(this.scene, this.camera);
        return dataUrl;
    }

    public updateVisualState(params: DentalVisualUpdateParams): void {
        if (this.disposed) return;
        this.lastVisualParams = params;
        this.applyVisualState({
            ...params,
            hoveredTooth: this.hoveredTooth ?? params.hoveredTooth,
        });
        this.emitLabels(true);
    }

    private applyVisualState(params: DentalVisualUpdateParams): void {
        for (const [tooth, node] of this.toothNodes.entries()) {
            const recs = params.recordsByTooth.get(tooth) ?? [];
            const findings = params.findingsByTooth.get(tooth) ?? [];
            const isSelected = params.selectedTooth === tooth;
            const isHovered = params.hoveredTooth === tooth;
            const vis = classifyToothVisualState(
                recs,
                findings,
                isSelected ? params.previewShade : null,
                params.viewStage,
            );
            const crownMat = node.crownMesh.material;

            // Reset overlays
            node.veneerShell.visible = false;
            node.implantMesh.visible = false;
            node.rctCanalMesh.visible = false;
            node.rctAccessDot.visible = false;
            node.oldWorkBand.visible = false;
            node.orthoBracket.visible = vis.hasOrthodontics && !vis.isMissing;
            node.statusDot.visible = false;
            for (const slot of SURFACE_SLOTS) {
                node.decayPatches[slot].visible = false;
                node.fillingPatches[slot].visible = false;
            }

            // Missing tooth vs present tooth
            if (vis.isMissing && vis.treatmentStyle !== 'implant' && vis.treatmentStyle !== 'bridge') {
                node.rootMesh.visible = false;
                crownMat.color.set(MISSING_GHOST);
                crownMat.transparent = true;
                crownMat.opacity = isSelected ? 0.42 : isHovered ? 0.34 : 0.14;
                crownMat.depthWrite = false;
                crownMat.roughness = 0.7;
                crownMat.clearcoat = 0.0;
                crownMat.emissive.set(isSelected ? SELECTED_BLUE : '#000000');
                crownMat.emissiveIntensity = isSelected ? 0.25 : 0.0;
            } else {
                node.rootMesh.visible = vis.treatmentStyle !== 'implant' && !vis.isMissing;
                crownMat.transparent = false;
                crownMat.opacity = 1.0;
                crownMat.depthWrite = true;
                crownMat.roughness = 0.16;
                crownMat.clearcoat = 1.0;

                if (vis.treatmentStyle === 'implant') {
                    node.implantMesh.visible = true;
                    crownMat.color.set(vis.shadeHex ?? DEFAULT_ENAMEL);
                    crownMat.transparent = true;
                    crownMat.opacity = 0.88;
                } else if (vis.treatmentStyle === 'crown' || vis.treatmentStyle === 'bridge') {
                    crownMat.color.set(vis.shadeHex ?? CROWN_DEFAULT_TINT);
                    crownMat.roughness = 0.12;
                    crownMat.clearcoat = 1.0;
                } else if (vis.treatmentStyle === 'veneer') {
                    const veneerColor = vis.shadeHex ?? '#fafaf6';
                    crownMat.color.set(veneerColor);
                    node.veneerShell.visible = true;
                    node.veneerShell.material.color.set(
                        isSelected && !params.previewShade ? SELECTED_BLUE : veneerColor,
                    );
                } else if (vis.treatmentStyle === 'extraction_planned') {
                    crownMat.color.set(EXTRACT_COLOR);
                    crownMat.transparent = true;
                    crownMat.opacity = 0.58;
                    crownMat.depthWrite = false;
                } else if (vis.treatmentStyle === 'generic' && vis.accentColor) {
                    crownMat.color.set(vis.accentColor);
                } else if (isSelected && params.previewShade && vis.shadeHex) {
                    crownMat.color.set(vis.shadeHex);
                } else if (vis.hasOldWork && !vis.treatmentStyle) {
                    crownMat.color.set('#d6d3c9');
                } else {
                    crownMat.color.set(DEFAULT_ENAMEL);
                }

                // Clean anatomical blue highlight on selected tooth (preserving shade accuracy during live shade preview)
                if (isSelected && !params.previewShade) {
                    crownMat.color.set(SELECTED_BLUE);
                    crownMat.emissive.set(SELECTED_EMISSIVE);
                    crownMat.emissiveIntensity = 0.18;
                } else if (isSelected && params.previewShade) {
                    crownMat.emissive.set(HOVER_EMISSIVE);
                    crownMat.emissiveIntensity = 0.14;
                } else if (isHovered) {
                    crownMat.emissive.set(HOVER_EMISSIVE);
                    crownMat.emissiveIntensity = 0.16;
                } else if (vis.hasRootCanal) {
                    crownMat.emissive.set(RCT_COLOR);
                    crownMat.emissiveIntensity = 0.08;
                } else {
                    crownMat.emissive.set('#000000');
                    crownMat.emissiveIntensity = 0.0;
                }
            }

            // Multi-surface decay findings
            if (vis.hasDecay && !vis.isMissing) {
                for (const rawS of vis.decaySurfaces) {
                    node.decayPatches[toSurfaceSlot(rawS)].visible = true;
                }
            }

            // Old work metallic band
            if (vis.hasOldWork && !vis.isMissing) {
                node.oldWorkBand.visible = true;
            }

            // Multi-surface filling inlays
            if (vis.treatmentStyle === 'filling' && !vis.isMissing) {
                const fillColor = vis.accentColor ?? FILLING_COLOR;
                for (const rawS of vis.fillingSurfaces) {
                    const patch = node.fillingPatches[toSurfaceSlot(rawS)];
                    patch.material.color.set(fillColor);
                    patch.visible = true;
                }
            }

            // Endodontic root canal (inside root for X-Ray mode + small access indicator)
            if (vis.hasRootCanal && !vis.isMissing) {
                node.rctCanalMesh.visible = true;
                node.rctAccessDot.visible = true;
            }

            // Status indicator dot
            if (vis.status) {
                node.statusDot.visible = true;
                const hex = STATUS_DOT_HEX[vis.status];
                node.statusDot.material.color.set(hex);
                node.statusDot.material.emissive.set(hex);
            }
        }

        // Update matrix world before computing jaw-local archwire & bridge connectors
        this.archRoot.updateMatrixWorld(true);
        this.rebuildArchOverlays(params);
    }

    public setArchFilter(filter: ArchFilter): void {
        if (this.disposed) return;
        this.archFilter = filter;
        this.upperGroup.visible = filter === 'both' || filter === 'upper';
        this.lowerGroup.visible = filter === 'both' || filter === 'lower';

        if (filter === 'upper') {
            this.setCameraPreset('upper');
        } else if (filter === 'lower') {
            this.setCameraPreset('lower');
        } else {
            this.setCameraPreset('front');
        }
        this.emitLabels(true);
    }

    public setCameraPreset(preset: CameraPreset): void {
        if (this.disposed) return;
        const dist = this.dentitionType === 'deciduous' ? 8.4 : 10.6;
        switch (preset) {
            case 'upper':
                this.camTargetPos.set(0, -1.8, dist * 0.84);
                this.camTargetLook.set(0, 0.80, 0.15);
                break;
            case 'lower':
                this.camTargetPos.set(0, 2.2, dist * 0.84);
                this.camTargetLook.set(0, -0.80, 0.15);
                break;
            case 'left':
                this.camTargetPos.set(dist * 0.90, 0.45, 2.2);
                this.camTargetLook.set(0, 0, -0.15);
                break;
            case 'right':
                this.camTargetPos.set(-dist * 0.90, 0.45, 2.2);
                this.camTargetLook.set(0, 0, -0.15);
                break;
            case 'occlusal':
                if (this.archFilter === 'lower') {
                    this.camTargetPos.set(0, dist * 0.84, 1.5);
                    this.camTargetLook.set(0, -0.65, 0.15);
                } else {
                    this.camTargetPos.set(0, -dist * 0.84, 1.5);
                    this.camTargetLook.set(0, 0.65, 0.15);
                }
                break;
            case 'front':
            case 'reset':
            default:
                this.camTargetPos.set(0, 0.55, dist);
                this.camTargetLook.set(0, 0.0, 0.1);
                break;
        }
        this.camAnimActive = true;
    }

    public zoomBy(factor: number): void {
        if (this.disposed) return;
        this.camAnimActive = false;
        this.scratchVec.subVectors(this.camera.position, this.controls.target);
        const currentLen = this.scratchVec.length();
        const nextLen = Math.max(this.minDistance, Math.min(this.maxDistance, currentLen * factor));
        this.scratchVec.setLength(nextLen);
        this.camera.position.copy(this.controls.target).add(this.scratchVec);
        this.controls.update();
    }

    public resize(): void {
        if (this.disposed) return;
        const width = Math.max(this.container.clientWidth, 1);
        const height = Math.max(this.container.clientHeight, 1);
        this.camera.aspect = width / height;
        this.camera.updateProjectionMatrix();
        this.renderer.setSize(width, height, false);
        this.emitLabels(true);
    }

    private emitLabels(force = false): void {
        if (!this.callbacks.onLabelsUpdate || this.disposed) return;
        const width = this.container.clientWidth;
        const height = this.container.clientHeight;
        if (width === 0 || height === 0) return;

        const labels: ProjectedToothLabel[] = [];
        const stage = this.lastVisualParams?.viewStage ?? 'combined';
        let signature = `${stage}|`;

        for (const [tooth, node] of this.toothNodes.entries()) {
            const isUpper = node.placement.jaw === 'upper';
            const jawVisible = isUpper ? this.upperGroup.visible : this.lowerGroup.visible;
            if (!jawVisible) continue;

            // Anchor FDI label cleanly on attached gingiva above/below cervical margin
            node.group.updateWorldMatrix(true, false);
            this.scratchVec.set(0, isUpper ? 0.64 : -0.64, 0.50);
            node.group.localToWorld(this.scratchVec);

            this.scratchNormal.set(0, 0, 1).transformDirection(node.group.matrixWorld);
            this.scratchToCam.subVectors(this.camera.position, this.scratchVec).normalize();
            const dimmed = this.scratchNormal.dot(this.scratchToCam) < -0.15;

            this.scratchVec.project(this.camera);

            const sx = Math.round((this.scratchVec.x * 0.5 + 0.5) * width);
            const sy = Math.round((-this.scratchVec.y * 0.5 + 0.5) * height);
            const visible = this.scratchVec.z < 1 && sx >= 12 && sx <= width - 12 && sy >= 12 && sy <= height - 12;

            const recs = this.lastVisualParams?.recordsByTooth.get(tooth) ?? [];
            const findings = this.lastVisualParams?.findingsByTooth.get(tooth) ?? [];
            const vis = classifyToothVisualState(recs, findings, null, stage);
            const isSelected = this.lastVisualParams?.selectedTooth === tooth;
            const isHovered = this.hoveredTooth === tooth;

            signature += `${tooth}:${sx},${sy},${dimmed ? 1 : 0},${vis.status ?? ''},${vis.isMissing ? 1 : 0},${vis.hasDecay ? 1 : 0},${vis.hasOldWork ? 1 : 0},${isSelected ? 1 : 0},${isHovered ? 1 : 0}|`;

            labels.push({
                tooth,
                x: sx,
                y: sy,
                visible,
                dimmed,
                status: vis.status,
                isMissing: vis.isMissing,
                hasDecay: vis.hasDecay,
                hasOldWork: vis.hasOldWork,
                isSelected,
                isHovered,
            });
        }

        if (force || signature !== this.lastLabelSignature) {
            this.lastLabelSignature = signature;
            this.callbacks.onLabelsUpdate(labels);
        }
    }

    private animate = (): void => {
        if (this.disposed) return;
        this.rafId = window.requestAnimationFrame(this.animate);

        if (this.camAnimActive) {
            this.camera.position.lerp(this.camTargetPos, 0.11);
            this.controls.target.lerp(this.camTargetLook, 0.11);
            if (
                this.camera.position.distanceTo(this.camTargetPos) < 0.03 &&
                this.controls.target.distanceTo(this.camTargetLook) < 0.03
            ) {
                this.camera.position.copy(this.camTargetPos);
                this.controls.target.copy(this.camTargetLook);
                this.camAnimActive = false;
            }
        }

        this.controls.update();
        this.renderer.render(this.scene, this.camera);
        if (this.renderer.getContext().isContextLost()) {
            this.notifyUnavailable();
        }
        this.emitLabels(false);
    };

    public dispose(): void {
        if (this.disposed) return;
        this.disposed = true;

        if (this.rafId !== null) {
            window.cancelAnimationFrame(this.rafId);
            this.rafId = null;
        }
        this.resizeObserver.disconnect();

        const dom = this.renderer.domElement;
        dom.removeEventListener('pointerdown', this.handlePointerDown);
        dom.removeEventListener('pointermove', this.handlePointerMove);
        dom.removeEventListener('pointerup', this.handlePointerUp);
        dom.removeEventListener('pointerleave', this.handlePointerLeave);
        dom.removeEventListener('wheel', this.handleWheel);

        this.clearArchMeshes();
        for (const g of this.crownGeoms.values()) g.dispose();
        this.crownGeoms.clear();
        for (const g of this.rootGeoms.values()) g.dispose();
        this.rootGeoms.clear();

        this.rctUpperGeom.dispose();
        this.rctLowerGeom.dispose();
        this.implantGeom.dispose();
        this.bracketGeom.dispose();
        this.patchGeom.dispose();
        this.dotGeom.dispose();
        this.rctAccessGeom.dispose();
        this.oldWorkGeom.dispose();

        this.gingivaMaterial.dispose();
        this.sharedRootMat.dispose();
        this.sharedImplantMat.dispose();
        this.sharedBracketMat.dispose();
        this.sharedWireMat.dispose();
        this.sharedBridgeMat.dispose();
        this.sharedDecayMat.dispose();
        this.sharedOldWorkMat.dispose();
        this.sharedRctMat.dispose();

        this.textures.dispose();
        this.pmremTarget.dispose();
        this.controls.dispose();
        this.renderer.dispose();
        this.renderer.forceContextLoss();

        if (dom.parentNode === this.container) {
            this.container.removeChild(dom);
        }
    }
}
