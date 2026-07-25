import React, { useEffect, useRef, useState, useCallback } from "react";
import { createRoot } from "react-dom/client";
import { Canvas, StaticCanvas, Point, IText, Textbox, Rect, Circle, Triangle, Polygon, Path, Line, FabricImage } from "fabric";

// 96 dpi editing scale — the imposition auto-fit handles exact print scale,
// and the exported SVG carries real mm dimensions.
const MM_TO_PX = 96 / 25.4;
const SNAP = 5; // px threshold for alignment snapping

const FONTS = [
    "Arial", "Helvetica", "Times New Roman", "Georgia", "Courier New",
    "Verdana", "Tahoma", "Trebuchet MS", "Impact",
];

// Non-tech-friendly quick pickers.
const SIZE_PRESETS = [
    { label: "S", size: 9 }, { label: "M", size: 12 },
    { label: "L", size: 18 }, { label: "XL", size: 26 },
];
const BG_SWATCHES = [
    "#ffffff", "#f8fafc", "#e0f2fe", "#eef2ff", "#fef3c7", "#fee2e2",
    "#111827", "#1e3a8a", "#4f46e5", "#0ea5e9", "#059669", "#7c3aed",
];
const COLOR_SWATCHES = [
    "#111827", "#ffffff", "#4f46e5", "#0ea5e9", "#059669",
    "#f59e0b", "#dc2626", "#7c3aed", "#db2777", "#6b7280",
];

// ---- Phase 4 · Elements Library — E1 Shapes+ ----
// Pure-geometry shapes: no external assets, no network. Each inserts a single
// fabric-native object (Rect / Triangle / Polygon / Path / Line) so it carries
// no data.placeholder (inert on substitution) and serialises cleanly through
// BOTH Strategy A (toSVG) and Strategy B (Browsershot StaticCanvas re-render).
// Recolour reuses the existing shape properties panel (fill / border swatches).
const _poly = (sides, r = 50, startDeg = -90) => {
    const pts = []; const start = (startDeg * Math.PI) / 180;
    for (let i = 0; i < sides; i++) {
        const a = start + (i * 2 * Math.PI) / sides;
        pts.push({ x: 50 + Math.cos(a) * r, y: 50 + Math.sin(a) * r });
    }
    return pts;
};
const _star = (spikes = 5, outer = 50, inner = 21) => {
    const pts = []; let rot = -Math.PI / 2; const step = Math.PI / spikes;
    for (let i = 0; i < spikes; i++) {
        pts.push({ x: 50 + Math.cos(rot) * outer, y: 50 + Math.sin(rot) * outer }); rot += step;
        pts.push({ x: 50 + Math.cos(rot) * inner, y: 50 + Math.sin(rot) * inner }); rot += step;
    }
    return pts;
};
const ARROW_PTS = [
    { x: 2, y: 34 }, { x: 60, y: 34 }, { x: 60, y: 12 }, { x: 98, y: 50 },
    { x: 60, y: 88 }, { x: 60, y: 66 }, { x: 2, y: 66 },
];
const BANNER_PTS = [
    { x: 2, y: 16 }, { x: 98, y: 16 }, { x: 84, y: 40 }, { x: 98, y: 64 },
    { x: 2, y: 64 }, { x: 16, y: 40 },
];
const CHEVRON_PTS = [
    { x: 2, y: 12 }, { x: 62, y: 12 }, { x: 98, y: 50 }, { x: 62, y: 88 },
    { x: 2, y: 88 }, { x: 38, y: 50 },
];
const HEART_D = "M50 84 C 16 58 8 40 8 28 C 8 16 18 8 30 8 C 40 8 47 15 50 22 C 53 15 60 8 70 8 C 82 8 92 16 92 28 C 92 40 84 58 50 84 Z";
const BUBBLE_D = "M14 8 H86 A10 10 0 0 1 96 18 V54 A10 10 0 0 1 86 64 H44 L26 82 L30 64 H14 A10 10 0 0 1 4 54 V18 A10 10 0 0 1 14 8 Z";
const SHIELD_D = "M50 6 L90 20 V48 C90 68 72 84 50 94 C28 84 10 68 10 48 V20 Z";

// Curated, domain-fit set — not a firehose (bundle discipline).
const ELEMENTS = [
    { key: "rrect", title: "Rounded box", cat: "Basic", kind: "rect" },
    { key: "triangle", title: "Triangle", cat: "Basic", kind: "triangle" },
    { key: "diamond", title: "Diamond", cat: "Basic", kind: "poly", pts: _poly(4) },
    { key: "pentagon", title: "Pentagon", cat: "Basic", kind: "poly", pts: _poly(5) },
    { key: "hexagon", title: "Hexagon", cat: "Basic", kind: "poly", pts: _poly(6) },
    { key: "arrow", title: "Arrow", cat: "Basic", kind: "poly", pts: ARROW_PTS },
    { key: "chevron", title: "Chevron", cat: "Basic", kind: "poly", pts: CHEVRON_PTS },
    { key: "star", title: "Star", cat: "Badges & seals", kind: "poly", pts: _star(5) },
    { key: "seal", title: "Award seal", cat: "Badges & seals", kind: "poly", pts: _star(14, 50, 41) },
    { key: "burst", title: "Starburst", cat: "Badges & seals", kind: "poly", pts: _star(10, 50, 28) },
    { key: "shield", title: "Shield", cat: "Badges & seals", kind: "path", d: SHIELD_D },
    { key: "banner", title: "Banner", cat: "Badges & seals", kind: "poly", pts: BANNER_PTS },
    { key: "heart", title: "Heart", cat: "Fun", kind: "path", d: HEART_D },
    { key: "bubble", title: "Speech bubble", cat: "Fun", kind: "path", d: BUBBLE_D },
    { key: "divider", title: "Divider line", cat: "Lines", kind: "divider" },
];
const ELEMENT_CATS = ["Basic", "Badges & seals", "Fun", "Lines"];
const _ptsStr = (pts) => pts.map((p) => `${p.x},${p.y}`).join(" ");

// ---- E3 Photo frames: clip the student/staff photo into a shape via fabric
// clipPath. The clip is authored centred (originX/originY 'center') and, at both
// insert and per-student re-render time, scaled to cover the image's *unscaled*
// box (see fitClip / refitPlaceholderImages) so it survives the cover-crop that
// Strategy B applies for the real photo. Serialises in content_json + toSVG.
const ARCH_D = "M8 96 L8 44 Q8 8 50 8 Q92 8 92 44 L92 96 Z";
const FRAMES = [
    { key: "circle", title: "Circle photo" },
    { key: "rounded", title: "Rounded photo" },
    { key: "hexagon", title: "Hexagon photo" },
    { key: "arch", title: "Arch photo" },
];

// ---- E4/E5 Certificate decorations & badges ----
// All parametric / hand-authored SVG paths (offline, no assets). Borders size to
// the card in-component; the rest are single fabric Path objects (fill or stroke)
// so they recolour via the shape panel and export unchanged through both strategies.
function _scallopPath(n, r, cx = 50, cy = 50) {
    const bump = (r * Math.sin(Math.PI / n)).toFixed(2);
    let d = "";
    for (let i = 0; i <= n; i++) {
        const a = (i / n) * 2 * Math.PI - Math.PI / 2;
        const x = (cx + Math.cos(a) * r).toFixed(2), y = (cy + Math.sin(a) * r).toFixed(2);
        d += i === 0 ? `M${x} ${y}` : `A${bump} ${bump} 0 0 1 ${x} ${y}`;
    }
    return d + "Z";
}
const SEAL_D = _scallopPath(16, 40);
const RIBBON_D = "M40 44 L31 98 L42 88 L47 72 Z M60 44 L69 98 L58 88 L53 72 Z M24 34 A26 26 0 1 1 76 34 A26 26 0 1 1 24 34 Z";
const WAVE_D = "M0 14 Q12.5 2 25 14 T50 14 T75 14 T100 14 L100 30 L0 30 Z";
const CORNER_D = "M2 46 L2 2 L46 2 M10 34 L10 10 L34 10";
const DIVDIAMOND_D = "M0 8 H40 M60 8 H100 M50 1 L57 8 L50 15 L43 8 Z";
const DIVDOTS_D = "M41 8 a3 3 0 1 0 6 0 a3 3 0 1 0 -6 0 M47 8 a3 3 0 1 0 6 0 a3 3 0 1 0 -6 0 M53 8 a3 3 0 1 0 6 0 a3 3 0 1 0 -6 0";
const DECOR_GOLD = "#b08d57";

const DECOR = [
    { key: "frame_simple", title: "Simple border", cat: "Borders", kind: "frame", vb: "0 0 100 66" },
    { key: "frame_double", title: "Double border", cat: "Borders", kind: "frame", vb: "0 0 100 66" },
    { key: "frame_rounded", title: "Rounded border", cat: "Borders", kind: "frame", vb: "0 0 100 66" },
    { key: "corner", title: "Corner accent", cat: "Corners & dividers", kind: "stroke", d: CORNER_D, vb: "0 0 50 50" },
    { key: "div_diamond", title: "Diamond divider", cat: "Corners & dividers", kind: "stroke", d: DIVDIAMOND_D, vb: "0 0 100 16", wide: true },
    { key: "div_dots", title: "Dots divider", cat: "Corners & dividers", kind: "fill", d: DIVDOTS_D, vb: "0 0 100 16", wide: true },
    { key: "seal", title: "Scalloped seal", cat: "Seals & ribbons", kind: "fill", d: SEAL_D, vb: "0 0 100 100" },
    { key: "ribbon", title: "Rosette ribbon", cat: "Seals & ribbons", kind: "fill", d: RIBBON_D, vb: "0 0 100 100" },
    { key: "wave", title: "Wave accent", cat: "Seals & ribbons", kind: "fill", d: WAVE_D, vb: "0 0 100 30", wide: true },
    { key: "badge_verified", title: "“Verified” badge", cat: "Badges", kind: "badge" },
    { key: "badge_sample", title: "“Sample” badge", cat: "Badges", kind: "badge" },
];
const DECOR_CATS = ["Borders", "Corners & dividers", "Seals & ribbons", "Badges"];
const BADGE_STYLE = {
    badge_verified: { text: "VERIFIED", fill: "#059669" },
    badge_sample: { text: "SAMPLE", fill: "#d97706" },
};

// One-click starter arrangements so users don't face a blank card.
const LAYOUTS = [
    { key: "photo_top", title: "Photo on top", icon: "fas fa-id-card" },
    { key: "photo_left", title: "Photo on left", icon: "fas fa-address-card" },
    { key: "header_band", title: "Coloured header", icon: "fas fa-heading" },
];

// Pre-styled compound "blocks" — dropped as a movable group of ready elements.
const BLOCKS = [
    { key: "name", title: "Name + class", icon: "fas fa-heading" },
    { key: "details", title: "ID details", icon: "fas fa-list-ul" },
    { key: "photo", title: "Photo + name", icon: "fas fa-user" },
    { key: "qr", title: "QR + caption", icon: "fas fa-qrcode" },
];

// Realistic sample values for the "Preview" toggle — never saved, only shown.
const SAMPLES = {
    student_name: "Aarav Sharma", admission_no: "ADM-2024-018", roll_no: "14",
    class_section: "Class X · A", dob: "15-08-2010", blood_group: "B+",
    house: "Emerald", academic_session: "2026–2027",
    father_name: "Rajesh Sharma", mother_name: "Priya Sharma",
    guardian_phone: "+91 98765 43210", emergency_contact: "+91 91234 56780",
    current_address: "12 MG Road, Pune", transport_route: "Route 7 · Kothrud",
    staff_name: "Meera Nair", staff_no: "STF-032", designation: "Senior Teacher",
    department: "Science", school_name: "Your School Name",
};

const C = {
    primary: "#4f46e5", border: "#e5e7eb", text: "#111827",
    muted: "#6b7280", faint: "#9ca3af", panel: "#ffffff", bg: "#f3f4f6",
};

// Checkerboard so transparent PNGs read on any tone — white logos show against
// the grey squares, dark logos against the white ones (the universal
// "transparency" backdrop). Used behind upload thumbnails.
const CHECKER_BG = {
    backgroundColor: "#ffffff",
    backgroundImage:
        "linear-gradient(45deg,#dbe0e6 25%,transparent 25%),linear-gradient(-45deg,#dbe0e6 25%,transparent 25%),linear-gradient(45deg,transparent 75%,#dbe0e6 75%),linear-gradient(-45deg,transparent 75%,#dbe0e6 75%)",
    backgroundSize: "14px 14px",
    backgroundPosition: "0 0,0 7px,7px -7px,-7px 0",
};

const S = {
    tool: {
        border: "1px solid transparent", background: "transparent", borderRadius: 6,
        width: 32, height: 32, fontSize: 13, cursor: "pointer", color: "#374151",
        display: "inline-flex", alignItems: "center", justifyContent: "center",
    },
    toolActive: { background: "#eef2ff", color: C.primary },
    toolDisabled: { color: "#d1d5db", cursor: "default" },
    divider: { width: 1, height: 20, background: C.border, margin: "0 6px" },
    sectionTitle: {
        fontSize: 10, fontWeight: 700, letterSpacing: ".06em", textTransform: "uppercase",
        color: C.faint, margin: "14px 2px 6px",
    },
    chip: {
        display: "flex", alignItems: "center", gap: 8, width: "100%", textAlign: "left",
        border: "1px solid " + C.border, background: "#fff", borderRadius: 6,
        padding: "6px 9px", fontSize: 12.5, color: "#374151", cursor: "pointer", marginBottom: 4,
    },
    label: { fontSize: 11, color: C.muted, display: "block", marginBottom: 3 },
    input: {
        width: "100%", border: "1px solid " + C.border, borderRadius: 6,
        padding: "5px 8px", fontSize: 13, color: C.text, outline: "none",
    },
    color: { width: 34, height: 30, padding: 1, border: "1px solid " + C.border, borderRadius: 6, cursor: "pointer" },
    tab: {
        border: "1px solid " + C.border, background: "#fff", color: "#4b5563",
        fontSize: 12.5, padding: "5px 14px", cursor: "pointer",
    },
    tabActive: { background: C.primary, borderColor: C.primary, color: "#fff" },
};

function ToolBtn({ icon, title, onClick, active, disabled, label }) {
    return (
        <button type="button" title={title} onClick={onClick} disabled={disabled}
            style={{ ...S.tool, ...(active ? S.toolActive : null), ...(disabled ? S.toolDisabled : null), ...(label ? { width: "auto", padding: "0 10px", gap: 6 } : null) }}
            onMouseEnter={(e) => { if (!disabled && !active) e.currentTarget.style.background = "#f3f4f6"; }}
            onMouseLeave={(e) => { if (!active) e.currentTarget.style.background = "transparent"; }}>
            <i className={icon} />{label ? <span style={{ fontSize: 12.5 }}>{label}</span> : null}
        </button>
    );
}

function Swatch({ color, active, onClick, title }) {
    return (
        <button type="button" title={title || color} onClick={onClick}
            style={{
                width: 22, height: 22, borderRadius: 5, cursor: "pointer", padding: 0,
                background: color,
                border: active ? "2px solid " + C.primary : "1px solid " + C.border,
                boxShadow: color.toLowerCase() === "#ffffff" ? "inset 0 0 0 1px #e5e7eb" : "none",
            }} />
    );
}

// Inline SVG thumbnail for an element tile (offline; mirrors the fabric shape).
function ElemThumb({ el }) {
    let inner = null;
    if (el.kind === "rect") inner = <rect x="8" y="24" width="84" height="52" rx="12" fill="currentColor" />;
    else if (el.kind === "triangle") inner = <polygon points="50,8 92,90 8,90" fill="currentColor" />;
    else if (el.kind === "poly") inner = <polygon points={_ptsStr(el.pts)} fill="currentColor" />;
    else if (el.kind === "path") inner = <path d={el.d} fill="currentColor" />;
    else if (el.kind === "divider") inner = <rect x="6" y="46" width="88" height="8" rx="4" fill="currentColor" />;
    return <svg viewBox="0 0 100 100" width="40" height="40" aria-hidden="true">{inner}</svg>;
}

// Thumbnail for a photo frame: the frame outline with a person silhouette clipped inside.
function FrameThumb({ el }) {
    let shape;
    if (el.key === "circle") shape = <circle cx="50" cy="50" r="46" />;
    else if (el.key === "rounded") shape = <rect x="6" y="6" width="88" height="88" rx="18" ry="18" />;
    else if (el.key === "hexagon") shape = <polygon points={_ptsStr(_poly(6))} />;
    else shape = <path d={ARCH_D} />;
    const cid = "frthumb_" + el.key;
    return (
        <svg viewBox="0 0 100 100" width="40" height="40" aria-hidden="true">
            <defs><clipPath id={cid}>{shape}</clipPath></defs>
            {React.cloneElement(shape, { fill: "currentColor", opacity: 0.16 })}
            <g clipPath={`url(#${cid})`} fill="currentColor">
                <circle cx="50" cy="42" r="15" />
                <ellipse cx="50" cy="92" rx="27" ry="22" />
            </g>
            {React.cloneElement(shape, { fill: "none", stroke: "currentColor", strokeWidth: 4 })}
        </svg>
    );
}

// Thumbnail for a decoration / badge tile.
function DecorThumb({ el }) {
    if (el.kind === "frame") {
        const rounded = el.key === "frame_rounded";
        const rx = rounded ? 10 : 0;
        return (
            <svg viewBox="0 0 100 66" width="42" height="30" aria-hidden="true" style={{ color: DECOR_GOLD }}>
                <rect x="5" y="5" width="90" height="56" rx={rx} fill="none" stroke="currentColor" strokeWidth="3" />
                {el.key === "frame_double" && <rect x="11" y="11" width="78" height="44" fill="none" stroke="currentColor" strokeWidth="1.6" />}
            </svg>
        );
    }
    if (el.kind === "badge") {
        const st = BADGE_STYLE[el.key];
        return (
            <svg viewBox="0 0 100 40" width="42" height="18" aria-hidden="true">
                <rect x="4" y="8" width="92" height="24" rx="12" fill={st.fill} />
                <text x="50" y="25" fontSize="12" fontWeight="700" fill="#fff" textAnchor="middle" fontFamily="Arial">{st.text}</text>
            </svg>
        );
    }
    const stroke = el.kind === "stroke";
    const w = el.wide ? 44 : 34, h = el.wide ? (el.vb === "0 0 100 30" ? 14 : 8) : 34;
    return (
        <svg viewBox={el.vb} width={w} height={el.wide ? undefined : 34} style={{ color: DECOR_GOLD, maxWidth: "100%" }} aria-hidden="true">
            <path d={el.d} fill={stroke ? "none" : "currentColor"} stroke={stroke ? "currentColor" : "none"} strokeWidth={stroke ? 3 : 0} strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

function CardDesigner({ config }) {
    const canvasElRef = useRef(null);
    const canvasRef = useRef(null);
    const fileInputRef = useRef(null);
    const workspaceRef = useRef(null);
    const cardRef = useRef({ w: config.cardW, h: config.cardH });
    const zoomRef = useRef(1.5);
    const historyRef = useRef({ stack: [], idx: -1, guard: false, timer: null });
    const dirtyRef = useRef(false);
    const submittingRef = useRef(false);
    const sidesRef = useRef({ front: config.initialJson || null, back: config.initialBackJson || null });
    const sideRef = useRef("front");
    const guidesRef = useRef({ v: null, h: null });
    const [side, setSideState] = useState("front");
    const [zoom, setZoomState] = useState(1.5);
    const [, setTick] = useState(0);
    const [selType, setSelType] = useState(null); // 'text' | 'shape' | 'image' | null
    const [bgColor, setBgColor] = useState("#ffffff");
    const [search, setSearch] = useState("");
    const [leftTab, setLeftTab] = useState("fields"); // 'fields' | 'elements' | 'uploads'
    const [leftCollapsed, setLeftCollapsed] = useState(false);
    const [elemKind, setElemKind] = useState("shapes"); // 'shapes' | 'icons'
    const [elemSearch, setElemSearch] = useState("");
    const iconsRef = useRef(null);
    const [icons, setIcons] = useState(null); // lazy-loaded E2 icon pack
    const [iconCats, setIconCats] = useState([]);
    const [iconsLoading, setIconsLoading] = useState(false);
    // E6 uploads library
    const uploadInputRef = useRef(null);
    const uploadsLoadedRef = useRef(false);
    const [uploads, setUploads] = useState(null);
    const [uploadsLoading, setUploadsLoading] = useState(false);
    const [uploadBusy, setUploadBusy] = useState(false);
    const [uploadErr, setUploadErr] = useState("");
    const [preview, setPreview] = useState(false); // sample-data preview mode
    const previewRef = useRef(false);
    const forceUpdate = useCallback(() => setTick((t) => t + 1), []);

    const pxW = () => cardRef.current.w * MM_TO_PX;
    const pxH = () => cardRef.current.h * MM_TO_PX;

    // Placeholder tag → human label (for the layers panel)
    const tagLabels = {};
    const tagStandin = {};
    config.placeholders.forEach((g) => g.items.forEach((i) => {
        tagLabels[i.tag] = i.label;
        if (i.kind === "image") tagStandin[i.tag] = i.standin;
    }));
    // The authoring src of an image placeholder (the stand-in + '#tag' the export
    // pipeline maps back to [tag]). Used to restore preview swaps and to sanitize.
    const authoringSrcFor = (tag) => {
        const st = tagStandin[tag];
        return st && config.standins[st] ? config.standins[st] + "#" + tag : null;
    };
    // A realistic sample image to show in Preview (null = keep the stand-in, e.g.
    // QR/barcode already look real; signatures have no sample).
    const sampleImageFor = (tag) => {
        const s = config.samples || {};
        if (/photo/i.test(tag)) return s.photo || null;
        if (/logo/i.test(tag)) return s.logo || null;
        return null;
    };

    const applyViewport = useCallback(() => {
        const c = canvasRef.current;
        if (!c) return;
        c.setZoom(zoomRef.current);
        c.setDimensions({ width: pxW() * zoomRef.current, height: pxH() * zoomRef.current });
        c.requestRenderAll();
    }, []);

    const setZoom = useCallback((z) => {
        zoomRef.current = Math.min(4, Math.max(0.2, z));
        setZoomState(zoomRef.current);
        applyViewport();
    }, [applyViewport]);

    const fitZoom = useCallback(() => {
        const el = workspaceRef.current;
        if (!el) return;
        setZoom(Math.min((el.clientWidth - 72) / pxW(), (el.clientHeight - 72) / pxH()));
    }, [setZoom]);

    // ---- History (undo/redo, per side) ----
    // Sanitize on serialize: any placeholder object is forced back to its
    // authoring form ([tag] text / stand-in src) REGARDLESS of live preview
    // state, so sample-preview content can never leak into content_json.
    const sanitizeNode = (o) => {
        const tag = o && o.data && o.data.placeholder;
        if (tag) {
            if (typeof o.text === "string") o.text = "[" + tag + "]";
            if (typeof o.src === "string") { const a = authoringSrcFor(tag); if (a) o.src = a; }
        }
        if (o && o.objects) o.objects.forEach(sanitizeNode);
    };
    const snapshot = () => {
        const json = canvasRef.current.toObject(["data"]);
        (json.objects || []).forEach(sanitizeNode);
        return JSON.stringify(json);
    };
    const seedHistory = useCallback(() => {
        historyRef.current.stack = [snapshot()];
        historyRef.current.idx = 0;
    }, []);
    const pushHistory = useCallback(() => {
        const h = historyRef.current;
        if (h.guard) return;
        dirtyRef.current = true;
        clearTimeout(h.timer);
        h.timer = setTimeout(() => {
            h.stack = h.stack.slice(0, h.idx + 1);
            h.stack.push(snapshot());
            if (h.stack.length > 50) h.stack.shift();
            h.idx = h.stack.length - 1;
            forceUpdate();
        }, 250);
    }, [forceUpdate]);

    const restore = useCallback((state) => {
        const c = canvasRef.current;
        const h = historyRef.current;
        h.guard = true;
        c.loadFromJSON(state).then(() => {
            h.guard = false;
            previewRef.current = false; setPreview(false); // reloaded JSON is authoring text
            setBgColor(typeof c.backgroundColor === "string" && c.backgroundColor ? c.backgroundColor : "#ffffff");
            c.discardActiveObject();
            setSelType(null);
            applyViewport();
            forceUpdate();
        });
    }, [applyViewport, forceUpdate]);

    const undo = useCallback(() => {
        const h = historyRef.current;
        if (h.idx > 0) restore(h.stack[--h.idx]);
    }, [restore]);
    const redo = useCallback(() => {
        const h = historyRef.current;
        if (h.idx < h.stack.length - 1) restore(h.stack[++h.idx]);
    }, [restore]);

    // ---- Front / back sides ----
    const switchSide = useCallback((next) => {
        if (next === sideRef.current) return;
        const c = canvasRef.current;
        // Exit preview first so sample text is never baked into the stored side JSON.
        if (previewRef.current) {
            c.getObjects().forEach((ob) => {
                const t = ob.data && ob.data.placeholder;
                if (t && typeof ob.text === "string") ob.set("text", "[" + t + "]");
            });
            previewRef.current = false; setPreview(false);
        }
        sidesRef.current[sideRef.current] = snapshot();
        sideRef.current = next;
        setSideState(next);
        const h = historyRef.current;
        h.guard = true;
        const stored = sidesRef.current[next];
        const done = () => {
            h.guard = false;
            setBgColor(typeof c.backgroundColor === "string" && c.backgroundColor ? c.backgroundColor : "#ffffff");
            c.discardActiveObject();
            setSelType(null);
            applyViewport();
            seedHistory();
            forceUpdate();
        };
        if (stored) {
            c.loadFromJSON(stored).then(done);
        } else {
            c.clear();
            c.backgroundColor = "#ffffff";
            done();
        }
    }, [applyViewport, seedHistory, forceUpdate]);

    const backHasContent = () => {
        const raw = sideRef.current === "back" ? snapshot() : sidesRef.current.back;
        if (!raw) return false;
        try { return (JSON.parse(raw).objects || []).length > 0; } catch { return false; }
    };

    // ---- Export: each side → JSON + Strategy-A SVG (offscreen StaticCanvas) ----
    const exportSide = async (jsonStr, withThumb) => {
        if (!jsonStr) return null;
        let parsed;
        try { parsed = JSON.parse(jsonStr); } catch { return null; }
        if (!parsed.objects || !parsed.objects.length) return null;

        const el = document.createElement("canvas");
        const sc = new StaticCanvas(el, { width: pxW(), height: pxH(), renderOnAddRemove: false });
        await sc.loadFromJSON(parsed);
        sc.renderAll();
        const { w, h } = cardRef.current;
        const svg = sc.toSVG({
            suppressPreamble: true,
            width: `${w}mm`,
            height: `${h}mm`,
            viewBox: { x: 0, y: 0, width: pxW(), height: pxH() },
        }).replace(
            // Placeholder stand-ins were loaded as ".../placeholder-x.svg#tag";
            // swap the whole href back to the raw [tag] for str_replace.
            /(xlink:href|href)="[^"]*placeholder-(?:avatar|qr|logo)\.svg#([a-z0-9_:]+)"/gi,
            '$1="[$2]"'
        );
        const thumb = withThumb ? sc.toDataURL({
            format: "png",
            multiplier: Math.min(2, Math.max(0.2, 320 / pxW())),
        }) : null;
        sc.dispose();
        return {
            html: `<div style="width:${w}mm;height:${h}mm;overflow:hidden;">` + svg + `</div>`,
            json: jsonStr,
            thumb,
        };
    };

    // ---- Mount ----
    useEffect(() => {
        const c = new Canvas(canvasElRef.current, {
            width: pxW() * zoomRef.current,
            height: pxH() * zoomRef.current,
            backgroundColor: "#ffffff",
            preserveObjectStacking: true,
        });
        canvasRef.current = c;
        c.setZoom(zoomRef.current);

        const onSel = () => {
            const o = c.getActiveObject();
            if (!o) setSelType(null);
            else if (o.isType("i-text", "textbox")) setSelType("text");
            else if (o.isType("image")) setSelType("image");
            else setSelType("shape");
            forceUpdate();
        };
        c.on("selection:created", onSel);
        c.on("selection:updated", onSel);
        c.on("selection:cleared", () => setSelType(null));
        c.on("object:added", () => { pushHistory(); forceUpdate(); });
        c.on("object:removed", () => { pushHistory(); forceUpdate(); });
        c.on("object:modified", () => { pushHistory(); forceUpdate(); });

        // --- Snap-to-guides while dragging: card center, edges ---
        c.on("object:moving", (e) => {
            const o = e.target;
            if (!o) return;
            const W0 = pxW(), H0 = pxH();
            const g = { v: null, h: null };
            const ctr = o.getCenterPoint();
            const br = o.getBoundingRect();
            let cx = ctr.x, cy = ctr.y;

            if (Math.abs(ctr.x - W0 / 2) < SNAP) { cx = W0 / 2; g.v = W0 / 2; }
            else if (Math.abs(br.left) < SNAP) { cx = ctr.x - br.left; g.v = 0; }
            else if (Math.abs(br.left + br.width - W0) < SNAP) { cx = ctr.x + (W0 - br.left - br.width); g.v = W0; }

            if (Math.abs(ctr.y - H0 / 2) < SNAP) { cy = H0 / 2; g.h = H0 / 2; }
            else if (Math.abs(br.top) < SNAP) { cy = ctr.y - br.top; g.h = 0; }
            else if (Math.abs(br.top + br.height - H0) < SNAP) { cy = ctr.y + (H0 - br.top - br.height); g.h = H0; }

            if (g.v !== null || g.h !== null) {
                o.setPositionByOrigin(new Point(cx, cy), "center", "center");
            }
            guidesRef.current = g;
        });
        c.on("after:render", () => {
            const g = guidesRef.current;
            if (g.v === null && g.h === null) return;
            const ctx = c.contextTop;
            if (!ctx) return;
            const z = c.getZoom();
            ctx.save();
            ctx.strokeStyle = "#f43f5e";
            ctx.lineWidth = 1;
            ctx.setLineDash([4, 4]);
            if (g.v !== null) { ctx.beginPath(); ctx.moveTo(g.v * z + 0.5, 0); ctx.lineTo(g.v * z + 0.5, c.height); ctx.stroke(); }
            if (g.h !== null) { ctx.beginPath(); ctx.moveTo(0, g.h * z + 0.5); ctx.lineTo(c.width, g.h * z + 0.5); ctx.stroke(); }
            ctx.restore();
        });
        c.on("mouse:up", () => {
            if (guidesRef.current.v !== null || guidesRef.current.h !== null) {
                guidesRef.current = { v: null, h: null };
                c.clearContext(c.contextTop);
                c.requestRenderAll();
            }
        });

        const seed = () => {
            seedHistory();
            dirtyRef.current = false;
            fitZoom();
        };
        if (config.initialJson) {
            historyRef.current.guard = true;
            c.loadFromJSON(config.initialJson).then(() => {
                historyRef.current.guard = false;
                if (!c.backgroundColor) c.backgroundColor = "#ffffff";
                setBgColor(typeof c.backgroundColor === "string" ? c.backgroundColor : "#ffffff");
                applyViewport();
                seed();
            });
        } else {
            seed();
        }

        // Intercept submit: export BOTH sides asynchronously, then really submit
        // (form.submit() does not re-fire this handler).
        const form = document.getElementById(config.rootId).closest("form");
        const onSubmit = (e) => {
            if (submittingRef.current) return;
            e.preventDefault();
            submittingRef.current = true;
            // Never persist sample-preview text — restore [tag]s before exporting.
            if (previewRef.current) {
                c.getObjects().forEach((ob) => {
                    const t = ob.data && ob.data.placeholder;
                    if (t && typeof ob.text === "string") ob.set("text", "[" + t + "]");
                });
                previewRef.current = false;
            }
            sidesRef.current[sideRef.current] = snapshot();

            const set = (id, v) => { const inp = document.getElementById(id); if (inp) inp.value = v; };
            Promise.all([
                exportSide(sidesRef.current.front, true),
                exportSide(sidesRef.current.back, false),
            ]).then(([front, back]) => {
                set(config.contentInputId, front ? front.html : "");
                set(config.jsonInputId, front ? front.json : "");
                set(config.thumbInputId, front && front.thumb ? front.thumb : "");
                set(config.backContentInputId, back ? back.html : "");
                set(config.backJsonInputId, back ? back.json : "");
                form.submit();
            }).catch(() => {
                submittingRef.current = false;
                alert("Could not prepare the design for saving — please try again.");
            });
        };
        if (form) form.addEventListener("submit", onSubmit);

        // Live-resize the canvas when the header card-size fields change
        const wIn = document.getElementById("card_width_mm");
        const hIn = document.getElementById("card_height_mm");
        const preset = document.getElementById("card_size_preset");
        const onSize = () => {
            setTimeout(() => {
                cardRef.current = {
                    w: parseFloat(wIn && wIn.value) || config.cardW,
                    h: parseFloat(hIn && hIn.value) || config.cardH,
                };
                fitZoom();
                forceUpdate();
            }, 0);
        };
        if (wIn) wIn.addEventListener("change", onSize);
        if (hIn) hIn.addEventListener("change", onSize);
        if (preset) preset.addEventListener("change", onSize);

        // Keyboard: delete, undo/redo, arrow nudge
        const onKey = (e) => {
            const tag = (document.activeElement || {}).tagName;
            const typing = tag === "INPUT" || tag === "TEXTAREA" || tag === "SELECT";
            if ((e.ctrlKey || e.metaKey) && !typing) {
                const k = e.key.toLowerCase();
                if (k === "z" && !e.shiftKey) { e.preventDefault(); undo(); return; }
                if (k === "y" || (k === "z" && e.shiftKey)) { e.preventDefault(); redo(); return; }
            }
            const o = c.getActiveObject();
            if (!o || o.isEditing || typing) return;
            if (e.key === "Delete" || e.key === "Backspace") {
                e.preventDefault();
                c.remove(o); c.discardActiveObject(); c.requestRenderAll();
                return;
            }
            const step = e.shiftKey ? 10 : 1;
            const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };
            if (moves[e.key]) {
                e.preventDefault();
                o.set({ left: o.left + moves[e.key][0], top: o.top + moves[e.key][1] });
                o.setCoords();
                c.requestRenderAll();
                pushHistory();
            }
        };
        document.addEventListener("keydown", onKey);

        const onUnload = (e) => {
            if (dirtyRef.current && !submittingRef.current) { e.preventDefault(); e.returnValue = ""; }
        };
        window.addEventListener("beforeunload", onUnload);
        const onResize = () => fitZoom();
        window.addEventListener("resize", onResize);

        return () => {
            if (form) form.removeEventListener("submit", onSubmit);
            if (wIn) wIn.removeEventListener("change", onSize);
            if (hIn) hIn.removeEventListener("change", onSize);
            if (preset) preset.removeEventListener("change", onSize);
            document.removeEventListener("keydown", onKey);
            window.removeEventListener("beforeunload", onUnload);
            window.removeEventListener("resize", onResize);
            c.dispose();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // ---- Object factories ----
    const addAndSelect = (obj) => {
        const c = canvasRef.current;
        c.add(obj);
        c.setActiveObject(obj);
        c.requestRenderAll();
    };

    const addText = () => addAndSelect(new Textbox("Your text here", {
        left: pxW() * 0.1, top: pxH() * 0.4, width: pxW() * 0.8,
        fontSize: 14, fontFamily: "Arial", fill: "#212529",
    }));

    // Text placeholders use IText (no wrapping) so a [tag] can never be split
    // across SVG tspans, which would break the str_replace substitution.
    const addTextPlaceholder = (tag) => addAndSelect(new IText(`[${tag}]`, {
        left: pxW() * 0.1, top: pxH() * 0.45,
        fontSize: 12, fontFamily: "Arial", fill: "#212529",
        data: { placeholder: tag },
    }));

    const addImagePlaceholder = (tag, standin, wMm) => {
        // '#tag' fragment rides along in the exported SVG href so the export
        // step knows which [tag] this stand-in represents.
        FabricImage.fromURL(config.standins[standin] + "#" + tag).then((img) => {
            img.scaleToWidth(wMm * MM_TO_PX);
            img.set({ left: pxW() * 0.1, top: pxH() * 0.1, data: { placeholder: tag } });
            addAndSelect(img);
        });
    };

    const addPlaceholder = (item) => {
        if (item.kind === "image") addImagePlaceholder(item.tag, item.standin, item.w || 20);
        else addTextPlaceholder(item.tag);
    };

    const addShape = (kind) => {
        const common = { left: pxW() * 0.2, top: pxH() * 0.2, fill: "#e9ecef", stroke: "#495057", strokeWidth: 1 };
        if (kind === "rect") addAndSelect(new Rect({ ...common, width: pxW() * 0.4, height: pxH() * 0.15 }));
        if (kind === "circle") addAndSelect(new Circle({ ...common, radius: pxW() * 0.15 }));
        if (kind === "line") addAndSelect(new Line([0, 0, pxW() * 0.6, 0], { left: pxW() * 0.2, top: pxH() * 0.5, stroke: "#495057", strokeWidth: 2 }));
    };

    // ---- Elements Library (E1 Shapes+) ----
    // Insert a single recolourable fabric object. Explicit top-left origin —
    // fabric v7's JSON-load default is CENTER (see the block/layout gotcha).
    const addElement = (el) => {
        const O = { originX: "left", originY: "top" };
        const fill = "#6366f1";
        let obj = null;
        if (el.kind === "rect") obj = new Rect({ ...O, width: 100, height: 64, rx: 12, ry: 12, fill });
        else if (el.kind === "triangle") obj = new Triangle({ ...O, width: 100, height: 92, fill });
        else if (el.kind === "poly") obj = new Polygon(el.pts.map((p) => ({ ...p })), { ...O, fill });
        else if (el.kind === "path") obj = new Path(el.d, { ...O, fill });
        else if (el.kind === "divider") obj = new Line([0, 0, 100, 0], { ...O, stroke: "#6366f1", strokeWidth: 3, strokeLineCap: "round" });
        if (!obj) return;
        obj.scaleToWidth(el.kind === "divider" ? pxW() * 0.7 : pxW() * 0.32);
        obj.set({ left: pxW() * 0.34, top: pxH() * 0.34 });
        addAndSelect(obj);
    };

    // E2 icon pack lives in a separate chunk — dynamic import on first use so the
    // designer's first paint stays lean (bundle discipline, plan §10).
    const loadIcons = useCallback(() => {
        if (iconsRef.current || iconsLoading) return;
        setIconsLoading(true);
        import("./card-icons.js")
            .then((m) => { iconsRef.current = m.ICONS; setIcons(m.ICONS); setIconCats(m.ICON_CATS); })
            .finally(() => setIconsLoading(false));
    }, [iconsLoading]);

    // Icons insert as ONE fabric Path (compound `d`) — single object, recolourable
    // via the shape panel, exports unchanged through Strategy A & B. Explicit
    // top-left origin (fabric v7 JSON-load default is CENTER).
    const addIcon = (icon) => {
        const obj = new Path(icon.d, { originX: "left", originY: "top", fill: "#334155" });
        obj.scaleToWidth(pxW() * 0.22);
        obj.set({ left: pxW() * 0.39, top: pxH() * 0.39 });
        addAndSelect(obj);
    };

    // ---- E3 Photo frames ----
    // Clip shapes authored centred at a 100-unit box; fitClip() then scales them
    // to cover the image's current *unscaled* box. The same fitClip runs in the
    // Strategy-B renderer after cover-crop, so the frame stays correct per student.
    const buildFrameClip = (key) => {
        const O = { originX: "center", originY: "center", left: 0, top: 0 };
        if (key === "circle") return new Circle({ ...O, radius: 50 });
        if (key === "rounded") return new Rect({ ...O, width: 100, height: 100, rx: 22, ry: 22 });
        if (key === "hexagon") return new Polygon(_poly(6).map((p) => ({ ...p })), { ...O });
        return new Path(ARCH_D, { ...O });
    };
    const fitClip = (obj) => {
        const cp = obj.clipPath;
        if (!cp || !cp.width || !cp.height) return;
        cp.scaleX = obj.width / cp.width;
        cp.scaleY = obj.height / cp.height;
    };
    // The photo placeholder for this designer context (student or staff).
    const photoField = () => {
        for (const g of config.placeholders) for (const it of g.items)
            if (it.kind === "image" && /photo/i.test(it.tag)) return it;
        return { tag: "student_photo_url", standin: "avatar" };
    };
    const addFrame = (key) => {
        const pf = photoField();
        const boxW = pxW() * 0.34;
        const boxH = key === "arch" ? pxH() * 0.32 : boxW;
        FabricImage.fromURL(config.standins[pf.standin] + "#" + pf.tag).then((img) => {
            img.set({
                originX: "left", originY: "top",
                scaleX: boxW / img.width, scaleY: boxH / img.height,
                left: pxW() * 0.33, top: pxH() * 0.22,
                data: { placeholder: pf.tag },
            });
            img.clipPath = buildFrameClip(key);
            fitClip(img);
            addAndSelect(img);
        });
    };

    // ---- E4/E5 decorations & badges ----
    // Borders size to the card (stroke only, strokeUniform so they stay crisp).
    const addFrameBorder = (key) => {
        const inset = Math.min(pxW(), pxH()) * 0.05;
        const w = pxW() - 2 * inset, h = pxH() - 2 * inset;
        const base = { fill: "transparent", stroke: DECOR_GOLD, strokeWidth: 2, strokeUniform: true, originX: "left", originY: "top" };
        let obj;
        if (key === "frame_double") {
            const g = Math.min(w, h) * 0.045;
            const d = `M0 0 H${w.toFixed(1)} V${h.toFixed(1)} H0 Z M${g.toFixed(1)} ${g.toFixed(1)} H${(w - g).toFixed(1)} V${(h - g).toFixed(1)} H${g.toFixed(1)} Z`;
            obj = new Path(d, { ...base, left: inset, top: inset });
        } else {
            const r = key === "frame_rounded" ? Math.min(w, h) * 0.06 : 0;
            obj = new Rect({ ...base, left: inset, top: inset, width: w, height: h, rx: r, ry: r });
        }
        addAndSelect(obj);
    };

    // Badges drop a pill + editable caption (a set, not a group — each stays editable).
    const addBadge = (key) => {
        const st = BADGE_STYLE[key];
        const cx = pxW() * 0.5, cy = pxH() * 0.5;
        const h = Math.max(pxH() * 0.12, 16);
        const w = Math.min(pxW() * 0.6, st.text.length * h * 0.62 + h);
        const pill = new Rect({ originX: "center", originY: "center", left: cx, top: cy, width: w, height: h, rx: h / 2, ry: h / 2, fill: st.fill });
        const txt = new IText(st.text, { originX: "center", originY: "center", left: cx, top: cy, fontSize: h * 0.5, fontFamily: "Arial", fontWeight: "bold", fill: "#ffffff" });
        const c = canvasRef.current;
        c.add(pill); c.add(txt);
        c.setActiveObject(txt);
        c.requestRenderAll();
        forceUpdate();
    };

    const addDecor = (item) => {
        if (item.kind === "frame") return addFrameBorder(item.key);
        if (item.kind === "badge") return addBadge(item.key);
        const stroke = item.kind === "stroke";
        const obj = new Path(item.d, {
            originX: "left", originY: "top",
            fill: stroke ? "transparent" : DECOR_GOLD,
            stroke: stroke ? DECOR_GOLD : "",
            strokeWidth: stroke ? 3 : 0, strokeUniform: true,
            strokeLineCap: "round", strokeLineJoin: "round",
        });
        obj.scaleToWidth(item.wide ? pxW() * 0.7 : pxW() * 0.3);
        obj.set({ left: pxW() * 0.3, top: pxH() * 0.3 });
        addAndSelect(obj);
    };

    const uploadImage = (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            FabricImage.fromURL(ev.target.result).then((img) => {
                const maxW = pxW() * 0.5;
                if (img.width > maxW) img.scaleToWidth(maxW);
                img.set({ left: pxW() * 0.1, top: pxH() * 0.1 });
                addAndSelect(img);
            });
        };
        reader.readAsDataURL(file);
        e.target.value = "";
    };

    // ---- E6 Uploads library (reusable school + global assets) ----
    const uploadsCfg = config.uploads;
    const loadUploads = useCallback(() => {
        if (!uploadsCfg || uploadsLoadedRef.current || uploadsLoading) return;
        setUploadsLoading(true);
        fetch(uploadsCfg.url, { headers: { Accept: "application/json" }, credentials: "same-origin" })
            .then((r) => r.json())
            .then((d) => { uploadsLoadedRef.current = true; setUploads(d.assets || []); })
            .catch(() => setUploadErr("Couldn't load your uploads."))
            .finally(() => setUploadsLoading(false));
    }, [uploadsCfg, uploadsLoading]);

    const uploadAssetFile = (e) => {
        const file = e.target.files && e.target.files[0];
        e.target.value = "";
        if (!file || !uploadsCfg) return;
        setUploadErr("");
        setUploadBusy(true);
        const body = new FormData();
        body.append("file", file);
        fetch(uploadsCfg.url, {
            method: "POST", credentials: "same-origin", body,
            headers: { Accept: "application/json", "X-CSRF-TOKEN": uploadsCfg.csrf, "X-Requested-With": "XMLHttpRequest" },
        })
            .then((r) => r.json().then((d) => ({ ok: r.ok, d })))
            .then(({ ok, d }) => {
                if (!ok || !d.asset) throw new Error((d && (d.message || (d.errors && Object.values(d.errors)[0][0]))) || "Upload failed");
                setUploads((prev) => [d.asset, ...(prev || [])]);
            })
            .catch((err) => setUploadErr(err.message || "Upload failed"))
            .finally(() => setUploadBusy(false));
    };

    const deleteUpload = (asset) => {
        if (!uploadsCfg || !asset.can_delete) return;
        if (!window.confirm(`Delete “${asset.name}” from your uploads?`)) return;
        fetch(uploadsCfg.url + "/" + asset.id, {
            method: "DELETE", credentials: "same-origin",
            headers: { Accept: "application/json", "X-CSRF-TOKEN": uploadsCfg.csrf, "X-Requested-With": "XMLHttpRequest" },
        })
            .then((r) => { if (r.ok) setUploads((prev) => (prev || []).filter((a) => a.id !== asset.id)); })
            .catch(() => setUploadErr("Couldn't delete that upload."));
    };

    // Insert as a base64 image so content_json stays self-contained (same as the
    // toolbar upload) — works across Strategy A/B, Browsershot and DomPDF.
    // The base64 comes from a same-origin app route (…/{id}/data), never a direct
    // fetch of the storage URL, which can be a different origin (CORS-blocked) or
    // a cloud disk even when the <img> thumbnail loads fine.
    const insertUpload = (asset) => {
        setUploadErr("");
        fetch(uploadsCfg.url + "/" + asset.id + "/data", { credentials: "same-origin", headers: { Accept: "application/json" } })
            .then((r) => { if (!r.ok) throw new Error("http " + r.status); return r.json(); })
            .then((d) => FabricImage.fromURL(d.data_url))
            .then((img) => {
                const maxW = pxW() * 0.4;
                if (img.width > maxW) img.scaleToWidth(maxW);
                img.set({ left: pxW() * 0.12, top: pxH() * 0.12 });
                addAndSelect(img);
            })
            .catch(() => setUploadErr("Couldn't add that image."));
    };

    // ---- Starter layouts ----
    // Positions are fractions of the card so a layout adapts to any card size.
    const buildLayout = (key) => {
        const W = pxW(), H = pxH();
        const O = { originX: "left", originY: "top" }; // explicit — fabric v7 defaults to center
        const mk = {
            text: (tag, opts) => Promise.resolve(new IText("[" + tag + "]", { ...O, fontFamily: "Arial", fill: "#1f2937", data: { placeholder: tag }, ...opts })),
            rect: (opts) => Promise.resolve(new Rect({ ...O, ...opts })),
            img: (tag, standin, w, opts) => FabricImage.fromURL(config.standins[standin] + "#" + tag).then((img) => {
                img.scaleToWidth(w); img.set({ ...O, data: { placeholder: tag }, ...opts }); return img;
            }),
        };

        if (key === "photo_left") {
            return Promise.all([
                mk.img("student_photo_url", "avatar", W * 0.36, { left: W * 0.07, top: H * 0.1 }),
                mk.text("student_name", { left: W * 0.5, top: H * 0.12, fontSize: 12, fontWeight: "bold" }),
                mk.text("class_section", { left: W * 0.5, top: H * 0.22, fontSize: 8.5 }),
                mk.text("admission_no", { left: W * 0.5, top: H * 0.3, fontSize: 8, fill: "#6b7280" }),
                mk.text("roll_no", { left: W * 0.5, top: H * 0.37, fontSize: 8, fill: "#6b7280" }),
                mk.text("school_name", { left: W * 0.07, top: H * 0.62, fontSize: 9, fontWeight: "bold" }),
                mk.img("qr_code_url", "qr", W * 0.2, { left: W * 0.07, top: H * 0.74 }),
            ]);
        }
        if (key === "header_band") {
            return Promise.all([
                mk.rect({ left: 0, top: 0, width: W, height: H * 0.2, fill: "#4f46e5" }),
                mk.text("school_name", { originX: "center", left: W / 2, top: H * 0.06, fontSize: 10, fontWeight: "bold", fill: "#ffffff", textAlign: "center" }),
                mk.img("student_photo_url", "avatar", W * 0.42, { originX: "center", left: W / 2, top: H * 0.26 }),
                mk.text("student_name", { originX: "center", left: W / 2, top: H * 0.64, fontSize: 13, fontWeight: "bold", textAlign: "center" }),
                mk.text("class_section", { originX: "center", left: W / 2, top: H * 0.73, fontSize: 9, textAlign: "center" }),
                mk.img("qr_code_url", "qr", W * 0.2, { originX: "center", left: W / 2, top: H * 0.83 }),
            ]);
        }
        // photo_top (default)
        return Promise.all([
            mk.img("school_logo_url", "logo", W * 0.16, { originX: "center", left: W / 2, top: H * 0.04 }),
            mk.text("school_name", { originX: "center", left: W / 2, top: H * 0.15, fontSize: 9, fontWeight: "bold", textAlign: "center" }),
            mk.img("student_photo_url", "avatar", W * 0.5, { originX: "center", left: W / 2, top: H * 0.24 }),
            mk.text("student_name", { originX: "center", left: W / 2, top: H * 0.63, fontSize: 13, fontWeight: "bold", textAlign: "center" }),
            mk.text("class_section", { originX: "center", left: W / 2, top: H * 0.72, fontSize: 9, textAlign: "center" }),
            mk.text("admission_no", { originX: "center", left: W / 2, top: H * 0.79, fontSize: 8, fill: "#6b7280", textAlign: "center" }),
            mk.img("qr_code_url", "qr", W * 0.2, { originX: "center", left: W / 2, top: H * 0.85 }),
        ]);
    };

    const applyLayout = (key) => {
        const c = canvasRef.current;
        if (c.getObjects().length && !window.confirm("Replace the current design with this starter layout?")) return;
        previewRef.current = false; setPreview(false); // starter text is authoring [tag]s
        buildLayout(key).then((objs) => {
            const hist = historyRef.current;
            hist.guard = true;
            c.remove(...c.getObjects());
            objs.forEach((ob) => c.add(ob));
            c.discardActiveObject();
            setSelType(null);
            c.requestRenderAll();
            hist.guard = false;
            pushHistory();
            forceUpdate();
        });
    };

    // ---- Pre-styled blocks (a set of pre-arranged, individually-editable elements) ----
    const buildBlock = (key, ax, ay) => {
        const W = pxW();
        const O = { originX: "left", originY: "top" }; // explicit — fabric v7 defaults to center
        const mkT = (tag, opts) => Promise.resolve(new IText("[" + tag + "]", { ...O, fontFamily: "Arial", fill: "#1f2937", data: { placeholder: tag }, ...opts }));
        const mkL = (txt, opts) => Promise.resolve(new IText(txt, { ...O, fontFamily: "Arial", fill: "#6b7280", ...opts }));
        const mkImg = (tag, standin, w, opts) => FabricImage.fromURL(config.standins[standin] + "#" + tag).then((img) => {
            img.scaleToWidth(w); img.set({ ...O, data: { placeholder: tag }, ...opts }); return img;
        });

        if (key === "name") {
            return Promise.all([
                mkT("student_name", { left: ax, top: ay, fontSize: 14, fontWeight: "bold" }),
                mkT("class_section", { left: ax, top: ay + 20, fontSize: 9, fill: "#6b7280" }),
            ]);
        }
        if (key === "details") {
            const rows = [["Adm No", "admission_no"], ["Roll No", "roll_no"], ["D.O.B", "dob"]];
            const objs = [];
            rows.forEach(([label, tag], i) => {
                objs.push(mkL(label, { left: ax, top: ay + i * 16, fontSize: 8, fontWeight: "bold" }));
                objs.push(mkT(tag, { left: ax + W * 0.28, top: ay + i * 16, fontSize: 8, fill: "#1f2937" }));
            });
            return Promise.all(objs);
        }
        if (key === "qr") {
            return Promise.all([
                mkImg("qr_code_url", "qr", W * 0.22, { left: ax, top: ay }),
                mkL("Scan to verify", { left: ax, top: ay + W * 0.22 + 3, fontSize: 7 }),
            ]);
        }
        // photo + name
        return Promise.all([
            mkImg("student_photo_url", "avatar", W * 0.4, { left: ax, top: ay }),
            mkT("student_name", { left: ax, top: ay + W * 0.4 + 4, fontSize: 12, fontWeight: "bold" }),
        ]);
    };

    const addBlock = (key) => {
        const c = canvasRef.current;
        const ax = pxW() * 0.12, ay = pxH() * 0.15;
        previewRef.current = false; setPreview(false); // block text is authoring [tag]s
        buildBlock(key, ax, ay).then((objs) => {
            objs.forEach((ob) => c.add(ob));
            c.setActiveObject(objs[0]); // feedback that it landed; still individually editable
            c.requestRenderAll();
            forceUpdate();
        });
    };

    // ---- Selected-object helpers ----
    const active = () => canvasRef.current && canvasRef.current.getActiveObject();
    const setProp = (prop, value) => {
        const o = active();
        if (!o) return;
        o.set(prop, value);
        canvasRef.current.requestRenderAll();
        pushHistory();
        forceUpdate();
    };
    const removeActive = () => {
        const c = canvasRef.current, o = active();
        if (!o) return;
        c.remove(o); c.discardActiveObject(); c.requestRenderAll();
    };
    const duplicateActive = () => {
        const o = active();
        if (!o) return;
        o.clone(["data"]).then((cl) => {
            cl.set({ left: o.left + 12, top: o.top + 12 });
            addAndSelect(cl);
        });
    };
    const reorder = (dir, target = null) => {
        const c = canvasRef.current, o = target || active();
        if (!o) return;
        if (dir === "up") c.bringObjectForward(o); else c.sendObjectBackwards(o);
        c.requestRenderAll();
        pushHistory();
        forceUpdate();
    };
    const centerOnCard = (axis) => {
        const c = canvasRef.current, o = active();
        if (!o) return;
        if (axis === "h") c.centerObjectH(o); else c.centerObjectV(o);
        o.setCoords();
        c.requestRenderAll();
        pushHistory();
    };
    const changeBg = (v) => {
        setBgColor(v);
        canvasRef.current.backgroundColor = v;
        canvasRef.current.requestRenderAll();
        pushHistory();
    };

    // ---- Sample-data preview (non-destructive; never saved) ----
    const sampleFor = (tag) => (tag === "current_date" ? new Date().toLocaleDateString() : SAMPLES[tag]);
    const setSampleMode = (on) => {
        const c = canvasRef.current;
        if (!c) return;
        const hist = historyRef.current, prevGuard = hist.guard;
        hist.guard = true; // preview edits must not enter undo history
        c.getObjects().forEach((ob) => {
            const tag = ob.data && ob.data.placeholder;
            if (!tag) return;
            if (typeof ob.text === "string") {
                if (on) { const v = sampleFor(tag); ob.set("text", v == null ? ob.text : String(v)); }
                else ob.set("text", "[" + tag + "]");
            } else if (ob.isType && ob.isType("image")) {
                // Swap photo/logo to a realistic sample; snapshot() sanitizes the
                // src back on save, so this display-only swap is never persisted.
                const url = on ? sampleImageFor(tag) : authoringSrcFor(tag);
                if (url && typeof ob.getSrc === "function" && ob.getSrc() !== url) {
                    ob.setSrc(url).then(() => c.requestRenderAll()).catch(() => {});
                }
            }
        });
        c.requestRenderAll();
        hist.guard = prevGuard;
    };
    const togglePreview = () => {
        const next = !previewRef.current;
        previewRef.current = next;
        setPreview(next);
        setSampleMode(next);
    };

    const layerLabel = (o) => {
        if (o.data && o.data.placeholder) return tagLabels[o.data.placeholder] || o.data.placeholder;
        if (typeof o.text === "string") return o.text.length > 20 ? o.text.slice(0, 20) + "…" : (o.text || "Text");
        if (o.isType("image")) return "Image";
        if (o.isType("rect")) return "Rectangle";
        if (o.isType("circle")) return "Circle";
        if (o.isType("line")) return "Line";
        return "Element";
    };
    const layerIcon = (o) => {
        if (o.isType("image")) return "far fa-image";
        if (typeof o.text === "string") return "fas fa-font";
        return "fas fa-shapes";
    };

    const o = active();
    const h = historyRef.current;
    const { w: cw, h: ch } = cardRef.current;
    const q = search.trim().toLowerCase();
    const groups = config.placeholders
        .map((g) => ({ ...g, items: q ? g.items.filter((i) => (i.label + i.tag).toLowerCase().includes(q)) : g.items }))
        .filter((g) => g.items.length);
    const layerObjects = canvasRef.current ? canvasRef.current.getObjects().slice().reverse() : [];

    return (
        <div style={{ flex: 1, display: "flex", minWidth: 0, fontFamily: "inherit" }}>
            {/* Left: data fields / elements / uploads (collapsible) */}
            {!leftCollapsed && (
            <div style={{ width: 288, flexShrink: 0, background: C.panel, borderRight: "1px solid " + C.border, display: "flex", flexDirection: "column" }}>
                {/* Fields | Elements tab switcher */}
                <div style={{ display: "flex", padding: "10px 12px 0", gap: 5, flexShrink: 0 }}>
                    {[["fields", "Fields", "fas fa-database"], ["elements", "Elements", "fas fa-shapes"],
                      ...(config.uploads ? [["uploads", "Uploads", "fas fa-cloud-upload-alt"]] : [])].map(([key, lbl, ic]) => (
                        <button key={key} type="button" onClick={() => { setLeftTab(key); if (key === "uploads") loadUploads(); }}
                            style={{
                                flex: 1, borderRadius: 7, padding: "7px 3px", cursor: "pointer", fontSize: 11.5, fontWeight: 600,
                                display: "flex", alignItems: "center", justifyContent: "center", gap: 5,
                                border: "1px solid " + (leftTab === key ? C.primary : C.border),
                                background: leftTab === key ? "#eef2ff" : "#fff",
                                color: leftTab === key ? C.primary : "#4b5563",
                            }}>
                            <i className={ic} style={{ fontSize: 11 }} />{lbl}
                        </button>
                    ))}
                </div>

                {leftTab === "fields" && (<>
                {/* Starter layouts */}
                <div style={{ padding: "12px 12px 0" }}>
                    <div style={{ ...S.sectionTitle, marginTop: 0 }}>Start with a layout</div>
                    <div style={{ display: "flex", gap: 6 }}>
                        {LAYOUTS.map((l) => (
                            <button key={l.key} type="button" title={l.title} onClick={() => applyLayout(l.key)}
                                style={{
                                    flex: 1, border: "1px solid " + C.border, background: "#fff", borderRadius: 7,
                                    padding: "8px 4px", cursor: "pointer", display: "flex", flexDirection: "column",
                                    alignItems: "center", gap: 4, color: "#4b5563", fontSize: 10, lineHeight: 1.2, textAlign: "center",
                                }}
                                onMouseEnter={(e) => { e.currentTarget.style.borderColor = C.primary; e.currentTarget.style.color = C.primary; }}
                                onMouseLeave={(e) => { e.currentTarget.style.borderColor = C.border; e.currentTarget.style.color = "#4b5563"; }}>
                                <i className={l.icon} style={{ fontSize: 16 }} />
                                {l.title}
                            </button>
                        ))}
                    </div>
                    <div style={S.sectionTitle}>Add a block</div>
                    <div style={{ display: "flex", flexWrap: "wrap", gap: 6 }}>
                        {BLOCKS.map((b) => (
                            <button key={b.key} type="button" title={b.title} onClick={() => addBlock(b.key)}
                                style={{
                                    flex: "1 1 46%", border: "1px solid " + C.border, background: "#fff", borderRadius: 7,
                                    padding: "7px 4px", cursor: "pointer", display: "flex", alignItems: "center",
                                    justifyContent: "center", gap: 6, color: "#4b5563", fontSize: 11, lineHeight: 1.2,
                                }}
                                onMouseEnter={(e) => { e.currentTarget.style.borderColor = C.primary; e.currentTarget.style.color = C.primary; }}
                                onMouseLeave={(e) => { e.currentTarget.style.borderColor = C.border; e.currentTarget.style.color = "#4b5563"; }}>
                                <i className={b.icon} style={{ fontSize: 12 }} />
                                {b.title}
                            </button>
                        ))}
                    </div>
                </div>
                <div style={{ padding: "12px 12px 4px" }}>
                    <div style={{ position: "relative" }}>
                        <i className="fas fa-search" style={{ position: "absolute", left: 9, top: 9, fontSize: 11, color: C.faint }} />
                        <input style={{ ...S.input, paddingLeft: 26 }} placeholder="Search fields…" value={search} onChange={(e) => setSearch(e.target.value)} />
                    </div>
                </div>
                <div style={{ flex: 1, overflowY: "auto", padding: "0 12px 12px" }}>
                    {groups.map((group) => (
                        <div key={group.group}>
                            <div style={S.sectionTitle}>{group.group}</div>
                            {group.items.map((item) => (
                                <button key={item.tag} type="button" style={S.chip} onClick={() => addPlaceholder(item)}
                                    onMouseEnter={(e) => { e.currentTarget.style.borderColor = C.primary; e.currentTarget.style.color = C.primary; }}
                                    onMouseLeave={(e) => { e.currentTarget.style.borderColor = C.border; e.currentTarget.style.color = "#374151"; }}>
                                    <i className={item.kind === "image" ? "far fa-image" : "fas fa-font"} style={{ fontSize: 11, width: 14, textAlign: "center" }} />
                                    {item.label}
                                    <i className="fas fa-plus" style={{ marginLeft: "auto", fontSize: 10, opacity: .45 }} />
                                </button>
                            ))}
                        </div>
                    ))}
                    {!groups.length && <div style={{ fontSize: 12, color: C.faint, padding: 8 }}>No fields match.</div>}
                </div>
                </>)}

                {leftTab === "elements" && (<>
                <div style={{ padding: "12px 12px 4px", flexShrink: 0 }}>
                    {/* Shapes | Icons | Frames | Decor sub-toggle */}
                    <div style={{ display: "flex", gap: 4, marginBottom: 8 }}>
                        {[["shapes", "Shapes"], ["icons", "Icons"], ["frames", "Frames"], ["decor", "Decor"]].map(([key, lbl]) => (
                            <button key={key} type="button"
                                onClick={() => { setElemKind(key); if (key === "icons") loadIcons(); }}
                                style={{
                                    flex: 1, borderRadius: 6, padding: "5px 2px", cursor: "pointer", fontSize: 10.5, fontWeight: 600,
                                    textAlign: "center",
                                    border: "1px solid " + (elemKind === key ? C.primary : C.border),
                                    background: elemKind === key ? "#eef2ff" : "#fff",
                                    color: elemKind === key ? C.primary : "#6b7280",
                                }}>
                                {lbl}
                            </button>
                        ))}
                    </div>
                    {(elemKind === "shapes" || elemKind === "icons") && (
                        <div style={{ position: "relative" }}>
                            <i className="fas fa-search" style={{ position: "absolute", left: 9, top: 9, fontSize: 11, color: C.faint }} />
                            <input style={{ ...S.input, paddingLeft: 26 }} placeholder={elemKind === "icons" ? "Search icons…" : "Search shapes…"} value={elemSearch} onChange={(e) => setElemSearch(e.target.value)} />
                        </div>
                    )}
                    <div style={{ fontSize: 11, color: C.faint, marginTop: 8, lineHeight: 1.5 }}>
                        {elemKind === "icons"
                            ? "Education & ID icons — recolour them from the right panel. They stay the same on every card."
                            : elemKind === "frames"
                            ? "Drop the student/staff photo pre-clipped into a shape. It fills with each person's photo on generation."
                            : elemKind === "decor"
                            ? "Borders, seals, ribbons & badges — great for certificates. Recolour from the right panel."
                            : "Decorative shapes — recolour them from the right panel. They stay the same on every card."}
                    </div>
                </div>
                <div style={{ flex: 1, overflowY: "auto", padding: "0 12px 12px" }}>
                    {elemKind === "shapes" && (() => {
                        const eq = elemSearch.trim().toLowerCase();
                        const matches = ELEMENTS.filter((el) => !eq || el.title.toLowerCase().includes(eq));
                        const cats = ELEMENT_CATS.filter((cat) => matches.some((el) => el.cat === cat));
                        if (!matches.length) return <div style={{ fontSize: 12, color: C.faint, padding: 8 }}>No shapes match.</div>;
                        return cats.map((cat) => (
                            <div key={cat}>
                                <div style={S.sectionTitle}>{cat}</div>
                                <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr 1fr", gap: 6 }}>
                                    {matches.filter((el) => el.cat === cat).map((el) => (
                                        <button key={el.key} type="button" title={el.title} onClick={() => addElement(el)}
                                            style={{
                                                aspectRatio: "1 / 1", border: "1px solid " + C.border, background: "#fff",
                                                borderRadius: 8, cursor: "pointer", color: "#64748b",
                                                display: "flex", alignItems: "center", justifyContent: "center",
                                            }}
                                            onMouseEnter={(e) => { e.currentTarget.style.borderColor = C.primary; e.currentTarget.style.color = C.primary; }}
                                            onMouseLeave={(e) => { e.currentTarget.style.borderColor = C.border; e.currentTarget.style.color = "#64748b"; }}>
                                            <ElemThumb el={el} />
                                        </button>
                                    ))}
                                </div>
                            </div>
                        ));
                    })()}
                    {elemKind === "icons" && (() => {
                        if (iconsLoading || !icons) return (
                            <div style={{ fontSize: 12, color: C.faint, padding: 12, textAlign: "center" }}>
                                <i className="fas fa-spinner fa-spin" style={{ marginRight: 6 }} />Loading icons…
                            </div>
                        );
                        const eq = elemSearch.trim().toLowerCase();
                        const matches = icons.filter((ic) => !eq || ic.title.toLowerCase().includes(eq) || ic.key.includes(eq));
                        const cats = iconCats.filter((cat) => matches.some((ic) => ic.cat === cat));
                        if (!matches.length) return <div style={{ fontSize: 12, color: C.faint, padding: 8 }}>No icons match.</div>;
                        return cats.map((cat) => (
                            <div key={cat}>
                                <div style={S.sectionTitle}>{cat}</div>
                                <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr 1fr 1fr", gap: 6 }}>
                                    {matches.filter((ic) => ic.cat === cat).map((ic) => (
                                        <button key={ic.key} type="button" title={ic.title} onClick={() => addIcon(ic)}
                                            style={{
                                                aspectRatio: "1 / 1", border: "1px solid " + C.border, background: "#fff",
                                                borderRadius: 8, cursor: "pointer", color: "#475569",
                                                display: "flex", alignItems: "center", justifyContent: "center", padding: 6,
                                            }}
                                            onMouseEnter={(e) => { e.currentTarget.style.borderColor = C.primary; e.currentTarget.style.color = C.primary; }}
                                            onMouseLeave={(e) => { e.currentTarget.style.borderColor = C.border; e.currentTarget.style.color = "#475569"; }}>
                                            <svg viewBox={`0 0 ${ic.w} ${ic.h}`} width="26" height="26" aria-hidden="true">
                                                <path d={ic.d} fill="currentColor" />
                                            </svg>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        ));
                    })()}
                    {elemKind === "frames" && (
                        <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 8 }}>
                            {FRAMES.map((fr) => (
                                <button key={fr.key} type="button" title={fr.title} onClick={() => addFrame(fr.key)}
                                    style={{
                                        border: "1px solid " + C.border, background: "#fff", borderRadius: 8,
                                        cursor: "pointer", color: "#475569", padding: "12px 4px 8px",
                                        display: "flex", flexDirection: "column", alignItems: "center", gap: 6, fontSize: 10.5, lineHeight: 1.2,
                                    }}
                                    onMouseEnter={(e) => { e.currentTarget.style.borderColor = C.primary; e.currentTarget.style.color = C.primary; }}
                                    onMouseLeave={(e) => { e.currentTarget.style.borderColor = C.border; e.currentTarget.style.color = "#475569"; }}>
                                    <FrameThumb el={fr} />
                                    {fr.title}
                                </button>
                            ))}
                        </div>
                    )}
                    {elemKind === "decor" && DECOR_CATS.map((cat) => (
                        <div key={cat}>
                            <div style={S.sectionTitle}>{cat}</div>
                            <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 8 }}>
                                {DECOR.filter((d) => d.cat === cat).map((d) => (
                                    <button key={d.key} type="button" title={d.title} onClick={() => addDecor(d)}
                                        style={{
                                            border: "1px solid " + C.border, background: "#fff", borderRadius: 8,
                                            cursor: "pointer", color: "#475569", padding: "11px 4px 8px", minHeight: 62,
                                            display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center",
                                            gap: 6, fontSize: 10.5, lineHeight: 1.2, textAlign: "center",
                                        }}
                                        onMouseEnter={(e) => { e.currentTarget.style.borderColor = C.primary; e.currentTarget.style.color = C.primary; }}
                                        onMouseLeave={(e) => { e.currentTarget.style.borderColor = C.border; e.currentTarget.style.color = "#475569"; }}>
                                        <DecorThumb el={d} />
                                        {d.title}
                                    </button>
                                ))}
                            </div>
                        </div>
                    ))}
                </div>
                </>)}

                {leftTab === "uploads" && (<>
                    <div style={{ padding: "12px 12px 4px", flexShrink: 0 }}>
                        <button type="button" onClick={() => uploadInputRef.current && uploadInputRef.current.click()} disabled={uploadBusy}
                            style={{
                                width: "100%", border: "1px dashed " + C.primary, background: "#eef2ff", color: C.primary,
                                borderRadius: 8, padding: "9px", cursor: uploadBusy ? "default" : "pointer", fontSize: 12.5,
                                fontWeight: 600, display: "flex", alignItems: "center", justifyContent: "center", gap: 7,
                            }}>
                            <i className={uploadBusy ? "fas fa-spinner fa-spin" : "fas fa-cloud-upload-alt"} />
                            {uploadBusy ? "Uploading…" : "Upload image"}
                        </button>
                        <input ref={uploadInputRef} type="file" accept="image/png,image/jpeg,image/webp" style={{ display: "none" }} onChange={uploadAssetFile} />
                        <div style={{ fontSize: 11, color: C.faint, marginTop: 8, lineHeight: 1.5 }}>
                            Upload a logo or signature once, then reuse it on any card. PNG/JPG/WebP, up to 2 MB.
                        </div>
                        {uploadErr && <div style={{ fontSize: 11.5, color: "#b91c1c", background: "#fef2f2", border: "1px solid #fecaca", borderRadius: 6, padding: "6px 8px", marginTop: 8 }}>{uploadErr}</div>}
                    </div>
                    <div style={{ flex: 1, overflowY: "auto", padding: "4px 12px 12px" }}>
                        {uploadsLoading && <div style={{ fontSize: 12, color: C.faint, padding: 12, textAlign: "center" }}><i className="fas fa-spinner fa-spin" style={{ marginRight: 6 }} />Loading…</div>}
                        {!uploadsLoading && uploads && !uploads.length && (
                            <div style={{ fontSize: 12, color: C.faint, padding: "16px 8px", textAlign: "center", lineHeight: 1.6 }}>
                                <i className="far fa-images" style={{ fontSize: 22, display: "block", marginBottom: 8, opacity: .5 }} />
                                No uploads yet — add your logo or signature above.
                            </div>
                        )}
                        {!uploadsLoading && uploads && uploads.length > 0 && (
                            <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 8 }}>
                                {uploads.map((a) => (
                                    <div key={a.id} style={{ position: "relative", border: "1px solid " + C.border, borderRadius: 8, overflow: "hidden", background: "#fff" }}>
                                        <button type="button" title={"Add " + a.name} onClick={() => insertUpload(a)}
                                            style={{ display: "block", width: "100%", height: 76, border: "none", cursor: "pointer", padding: 0, ...CHECKER_BG }}>
                                            <img src={a.url} alt={a.name} style={{ width: "100%", height: "100%", objectFit: "contain", padding: 6, boxSizing: "border-box" }} />
                                        </button>
                                        <div style={{ display: "flex", alignItems: "center", gap: 4, padding: "4px 6px", borderTop: "1px solid " + C.border }}>
                                            {a.scope === "global" && <i className="fas fa-globe" title="Shared by admin" style={{ fontSize: 9, color: C.faint }} />}
                                            <span style={{ flex: 1, fontSize: 10, color: C.muted, overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap" }}>{a.name}</span>
                                            {a.can_delete && <i className="far fa-trash-alt" title="Delete upload" onClick={() => deleteUpload(a)} style={{ fontSize: 10, color: C.faint, cursor: "pointer", padding: 2 }} />}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </>)}
            </div>
            )}

            {/* Center: toolbar + workspace */}
            <div style={{ flex: 1, minWidth: 0, display: "flex", flexDirection: "column" }}>
                <div style={{ height: 44, flexShrink: 0, background: C.panel, borderBottom: "1px solid " + C.border, display: "flex", alignItems: "center", padding: "0 10px", gap: 2 }}>
                    <ToolBtn icon={leftCollapsed ? "fas fa-angle-double-right" : "fas fa-angle-double-left"}
                        title={leftCollapsed ? "Show elements panel" : "Hide elements panel (more canvas)"}
                        onClick={() => { setLeftCollapsed((v) => !v); setTimeout(fitZoom, 60); }} />
                    <div style={S.divider} />
                    {/* Front/back tabs */}
                    <div style={{ display: "flex", marginRight: 8 }}>
                        <button type="button" onClick={() => switchSide("front")}
                            style={{ ...S.tab, borderRadius: "6px 0 0 6px", ...(side === "front" ? S.tabActive : null) }}>
                            Front
                        </button>
                        <button type="button" onClick={() => switchSide("back")} title="Design the card's back side (optional)"
                            style={{ ...S.tab, borderRadius: "0 6px 6px 0", borderLeft: "none", ...(side === "back" ? S.tabActive : null) }}>
                            Back{backHasContent() && side !== "back" ? " •" : ""}
                        </button>
                    </div>
                    <div style={S.divider} />
                    <ToolBtn icon="fas fa-font" title="Add text" onClick={addText} label="Text" />
                    <ToolBtn icon="far fa-square" title="Rectangle" onClick={() => addShape("rect")} />
                    <ToolBtn icon="far fa-circle" title="Circle" onClick={() => addShape("circle")} />
                    <ToolBtn icon="fas fa-minus" title="Line" onClick={() => addShape("line")} />
                    <ToolBtn icon="far fa-image" title="Upload image" onClick={() => fileInputRef.current.click()} label="Image" />
                    <input ref={fileInputRef} type="file" accept="image/*" style={{ display: "none" }} onChange={uploadImage} />
                    <div style={S.divider} />
                    <ToolBtn icon="fas fa-undo" title="Undo (Ctrl+Z)" onClick={undo} disabled={h.idx <= 0} />
                    <ToolBtn icon="fas fa-redo" title="Redo (Ctrl+Y)" onClick={redo} disabled={h.idx >= h.stack.length - 1} />
                    <div style={S.divider} />
                    <ToolBtn icon="fas fa-arrows-alt-h" title="Center horizontally on card" onClick={() => centerOnCard("h")} disabled={!o} />
                    <ToolBtn icon="fas fa-arrows-alt-v" title="Center vertically on card" onClick={() => centerOnCard("v")} disabled={!o} />
                    <ToolBtn icon="fas fa-level-up-alt" title="Bring forward" onClick={() => reorder("up")} disabled={!o} />
                    <ToolBtn icon="fas fa-level-down-alt" title="Send backward" onClick={() => reorder("down")} disabled={!o} />
                    <ToolBtn icon="far fa-copy" title="Duplicate" onClick={duplicateActive} disabled={!o} />
                    <ToolBtn icon="far fa-trash-alt" title="Delete (Del)" onClick={removeActive} disabled={!o} />
                    <div style={S.divider} />
                    <ToolBtn icon="far fa-eye" title="Preview with sample student data — your design isn't changed" active={preview} onClick={togglePreview} label="Preview" />

                    <div style={{ marginLeft: "auto", display: "flex", alignItems: "center", gap: 6 }}>
                        <span style={{ fontSize: 11, color: C.muted }}>Card</span>
                        <input type="color" value={bgColor} onChange={(e) => changeBg(e.target.value)} style={S.color} title="Card background color" />
                        <div style={S.divider} />
                        <ToolBtn icon="fas fa-search-minus" title="Zoom out" onClick={() => setZoom(zoomRef.current / 1.2)} />
                        <span style={{ fontSize: 12, color: C.muted, minWidth: 40, textAlign: "center" }}>{Math.round(zoom * 100)}%</span>
                        <ToolBtn icon="fas fa-search-plus" title="Zoom in" onClick={() => setZoom(zoomRef.current * 1.2)} />
                        <ToolBtn icon="fas fa-expand" title="Fit to screen" onClick={fitZoom} />
                    </div>
                </div>

                <div ref={workspaceRef} style={{
                    flex: 1, minHeight: 0, overflow: "auto", display: "flex",
                    background: "radial-gradient(circle, #d7dade 1px, transparent 1px) 0 0 / 22px 22px, " + C.bg,
                }}>
                    <div style={{ margin: "auto", padding: 28 }}>
                        <div style={{ boxShadow: "0 4px 24px rgba(0,0,0,.16)", lineHeight: 0, background: "#fff" }}>
                            <canvas ref={canvasElRef} />
                        </div>
                        <div style={{ fontSize: 11, color: C.faint, textAlign: "center", marginTop: 8, lineHeight: 1.4 }}>
                            {side === "back" ? "Back side · " : ""}{cw} × {ch} mm
                        </div>
                    </div>
                </div>
            </div>

            {/* Right: properties + layers */}
            <div style={{ width: 236, flexShrink: 0, background: C.panel, borderLeft: "1px solid " + C.border, padding: 14, overflowY: "auto" }}>
                <div style={{ fontSize: 13, fontWeight: 600, color: C.text, marginBottom: 10 }}>
                    {o ? (selType === "text" ? "Text" : selType === "image" ? "Image" : "Shape") : "Properties"}
                </div>

                {!o && (
                    <div style={{ fontSize: 12.5, color: C.faint, lineHeight: 1.6 }}>
                        {/* Card background — quick swatches + custom */}
                        <div>
                            <span style={S.label}>Card background</span>
                            <div style={{ display: "flex", flexWrap: "wrap", gap: 5, marginBottom: 8 }}>
                                {BG_SWATCHES.map((col) => (
                                    <Swatch key={col} color={col} active={(bgColor || "").toLowerCase() === col} onClick={() => changeBg(col)} />
                                ))}
                            </div>
                            <div style={{ display: "flex", alignItems: "center", gap: 8 }}>
                                <input type="color" value={bgColor} onChange={(e) => changeBg(e.target.value)} style={S.color} title="Custom background color" />
                                <span style={{ fontSize: 12, color: C.muted }}>Custom colour</span>
                            </div>
                        </div>
                        <div style={{ marginTop: 14, borderTop: "1px solid " + C.border, paddingTop: 12 }}>
                            Select an element on the card to edit it.
                            <div style={{ marginTop: 10 }}>
                                <div style={{ marginBottom: 6 }}><i className="far fa-eye" style={{ width: 18 }} />“Preview” shows sample data</div>
                                <div style={{ marginBottom: 6 }}><i className="fas fa-mouse-pointer" style={{ width: 18 }} />Drag to move & resize</div>
                                <div style={{ marginBottom: 6 }}><i className="fas fa-keyboard" style={{ width: 18 }} />Arrows nudge · Del removes</div>
                                <div><i className="fas fa-undo" style={{ width: 18 }} />Ctrl+Z / Ctrl+Y undo & redo</div>
                            </div>
                        </div>
                    </div>
                )}

                {o && o.data && o.data.placeholder && (
                    <div style={{ fontSize: 11.5, background: "#eef2ff", border: "1px solid #e0e7ff", color: "#3730a3", borderRadius: 6, padding: "7px 9px", marginBottom: 12, lineHeight: 1.5 }}>
                        <i className="fas fa-magic" style={{ marginRight: 5 }} />
                        Data field <code style={{ background: "transparent", color: "inherit" }}>[{o.data.placeholder}]</code> — filled per student on generation.
                    </div>
                )}

                {o && selType === "text" && (
                    <>
                        <div style={{ marginBottom: 10 }}>
                            <span style={S.label}>Font</span>
                            <select style={S.input} value={o.fontFamily || "Arial"} onChange={(e) => setProp("fontFamily", e.target.value)}>
                                {FONTS.map((f) => <option key={f} value={f}>{f}</option>)}
                            </select>
                        </div>
                        <div style={{ display: "flex", gap: 8, marginBottom: 8 }}>
                            <div style={{ flex: 1 }}>
                                <span style={S.label}>Size</span>
                                <input type="number" style={S.input} min="4" max="120" value={Math.round(o.fontSize || 12)} onChange={(e) => setProp("fontSize", parseFloat(e.target.value) || 12)} />
                            </div>
                            <div>
                                <span style={S.label}>Color</span>
                                <input type="color" value={typeof o.fill === "string" ? o.fill : "#212529"} onChange={(e) => setProp("fill", e.target.value)} style={S.color} />
                            </div>
                        </div>
                        <div style={{ display: "flex", alignItems: "center", gap: 4, marginBottom: 8 }}>
                            <span style={{ ...S.label, marginBottom: 0, marginRight: 2 }}>Quick</span>
                            {SIZE_PRESETS.map((p) => (
                                <button key={p.label} type="button" onClick={() => setProp("fontSize", p.size)}
                                    style={{ ...S.tab, borderRadius: 6, padding: "4px 11px", ...(Math.round(o.fontSize || 12) === p.size ? S.tabActive : null) }}>
                                    {p.label}
                                </button>
                            ))}
                        </div>
                        <div style={{ display: "flex", flexWrap: "wrap", gap: 5, marginBottom: 10 }}>
                            {COLOR_SWATCHES.map((col) => (
                                <Swatch key={col} color={col} active={typeof o.fill === "string" && o.fill.toLowerCase() === col} onClick={() => setProp("fill", col)} title={"Text colour " + col} />
                            ))}
                        </div>
                        <div style={{ display: "flex", gap: 4, marginBottom: 10 }}>
                            <ToolBtn icon="fas fa-bold" title="Bold" active={o.fontWeight === "bold"} onClick={() => setProp("fontWeight", o.fontWeight === "bold" ? "normal" : "bold")} />
                            <ToolBtn icon="fas fa-italic" title="Italic" active={o.fontStyle === "italic"} onClick={() => setProp("fontStyle", o.fontStyle === "italic" ? "normal" : "italic")} />
                            <ToolBtn icon="fas fa-underline" title="Underline" active={!!o.underline} onClick={() => setProp("underline", !o.underline)} />
                            <div style={S.divider} />
                            {["left", "center", "right"].map((a) => (
                                <ToolBtn key={a} icon={`fas fa-align-${a}`} title={`Align ${a}`} active={o.textAlign === a} onClick={() => setProp("textAlign", a)} />
                            ))}
                        </div>
                    </>
                )}

                {o && selType === "shape" && (
                    <>
                        <div style={{ display: "flex", gap: 12, marginBottom: 8 }}>
                            <div>
                                <span style={S.label}>Fill</span>
                                <input type="color" value={typeof o.fill === "string" ? o.fill : "#e9ecef"} onChange={(e) => setProp("fill", e.target.value)} style={S.color} />
                            </div>
                            <div>
                                <span style={S.label}>Border</span>
                                <input type="color" value={typeof o.stroke === "string" ? o.stroke : "#495057"} onChange={(e) => setProp("stroke", e.target.value)} style={S.color} />
                            </div>
                        </div>
                        <div style={{ display: "flex", flexWrap: "wrap", gap: 5, marginBottom: 10 }}>
                            {COLOR_SWATCHES.map((col) => (
                                <Swatch key={col} color={col} active={typeof o.fill === "string" && o.fill.toLowerCase() === col} onClick={() => setProp("fill", col)} title={"Fill " + col} />
                            ))}
                        </div>
                    </>
                )}

                {o && (
                    <div style={{ marginBottom: 10 }}>
                        <span style={S.label}>Opacity — {Math.round((o.opacity ?? 1) * 100)}%</span>
                        <input type="range" min="10" max="100" style={{ width: "100%" }}
                            value={Math.round((o.opacity ?? 1) * 100)}
                            onChange={(e) => setProp("opacity", parseInt(e.target.value, 10) / 100)} />
                    </div>
                )}

                {/* Layers */}
                <div style={{ borderTop: "1px solid " + C.border, marginTop: 12, paddingTop: 10 }}>
                    <div style={{ fontSize: 12, fontWeight: 600, color: C.text, marginBottom: 8 }}>
                        <i className="fas fa-layer-group" style={{ marginRight: 5, color: C.muted }} />Layers
                    </div>
                    {!layerObjects.length && <div style={{ fontSize: 12, color: C.faint }}>Nothing on this side yet.</div>}
                    {layerObjects.map((lo, i) => {
                        const isActive = lo === o;
                        return (
                            <div key={i}
                                onClick={() => { canvasRef.current.setActiveObject(lo); canvasRef.current.requestRenderAll(); forceUpdate(); }}
                                style={{
                                    display: "flex", alignItems: "center", gap: 7, padding: "4px 7px",
                                    borderRadius: 6, fontSize: 12, cursor: "pointer", marginBottom: 2,
                                    background: isActive ? "#eef2ff" : "transparent",
                                    color: isActive ? C.primary : "#4b5563",
                                }}>
                                <i className={layerIcon(lo)} style={{ fontSize: 10, width: 14, textAlign: "center", opacity: .7 }} />
                                <span style={{ flex: 1, overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap" }}>{layerLabel(lo)}</span>
                                <i className="fas fa-chevron-up" title="Bring forward" style={{ fontSize: 9, color: C.faint, padding: 3 }}
                                   onClick={(e) => { e.stopPropagation(); reorder("up", lo); }} />
                                <i className="fas fa-chevron-down" title="Send backward" style={{ fontSize: 9, color: C.faint, padding: 3 }}
                                   onClick={(e) => { e.stopPropagation(); reorder("down", lo); }} />
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}

document.addEventListener("DOMContentLoaded", () => {
    const el = document.getElementById("card-designer-root");
    if (!el) return;
    const config = JSON.parse(el.dataset.config);
    config.rootId = "card-designer-root";
    el.innerHTML = "";
    createRoot(el).render(<CardDesigner config={config} />);
});
