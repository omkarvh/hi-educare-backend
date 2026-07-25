/*
 * OSM Annotation Canvas (Phase 2)
 * --------------------------------
 * Renders an answer-sheet page (PDF via PDF.js, or an image) as the background of
 * a Fabric.js canvas, and lets the evaluator draw typed annotations on top:
 * tick, cross, underline, circle, highlight, free text.
 *
 * Annotations are persisted per page as PERCENTAGES of the page dimensions, so
 * they survive any zoom / screen / DPI and map cleanly onto the PDF when the
 * "evaluated copy" is generated server-side (see EvaluatedPdfGenerator).
 *
 * Depends on globals: fabric (fabric.js), pdfjsLib (pdf.js), jQuery optional.
 *
 * Usage:
 *   const ann = new OsmAnnotator({
 *     canvasId, isPdf, fileUrl, pageCount, workerSrc,
 *     loadUrl, saveUrl, csrf, allowAnnotations,
 *     getActiveQuestionId: () => window.osmActiveQuestionId || null,
 *     onPageChange: (n, total) => {...},
 *   });
 *   ann.init();
 */
(function (global) {
    'use strict';

    function hexToRgba(hex, alpha) {
        if (!hex) return 'rgba(234,179,8,' + alpha + ')';
        hex = hex.replace('#', '');
        var r = parseInt(hex.substring(0, 2), 16),
            g = parseInt(hex.substring(2, 4), 16),
            b = parseInt(hex.substring(4, 6), 16);
        return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
    }

    function OsmAnnotator(cfg) {
        this.cfg = cfg;
        this.tool = 'select';
        this.color = '#e11d48';
        this.page = 1;
        this.pageCount = cfg.pageCount || 1;
        this.pdfDoc = null;
        this._dragStart = null;
        this._saveTimer = null;
        this._suppressSave = false;
    }

    OsmAnnotator.prototype.init = function () {
        var self = this;
        this.canvas = new fabric.Canvas(this.cfg.canvasId, { selection: this.cfg.allowAnnotations });
        if (!this.cfg.allowAnnotations) {
            this.canvas.skipTargetFind = true;
        }

        // Persist on any change (debounced).
        ['object:modified', 'object:added', 'object:removed'].forEach(function (ev) {
            self.canvas.on(ev, function () { if (!self._suppressSave) self.scheduleSave(); });
        });

        // Drawing interactions.
        this.canvas.on('mouse:down', function (opt) { self._onDown(opt); });
        this.canvas.on('mouse:move', function (opt) { self._onMove(opt); });
        this.canvas.on('mouse:up', function (opt) { self._onUp(opt); });

        // Freehand pen: fabric emits this once a stroke is finished.
        this.canvas.on('path:created', function (e) {
            var pth = e.path;
            self._tag(pth, 'pen', self.color);
            // Lock position/scale so the stored absolute path stays valid; still
            // selectable (and deletable) by clicking it with the Select tool.
            pth.set({
                selectable: self.cfg.allowAnnotations, hasControls: false,
                lockMovementX: true, lockMovementY: true, lockScalingX: true, lockScalingY: true
            });
            pth.perPixelTargetFind = true;
            self.scheduleSave();
        });

        // Delete key removes the active object.
        document.addEventListener('keydown', function (e) {
            if ((e.key === 'Delete' || e.key === 'Backspace') && self.tool === 'select') {
                var t = document.activeElement;
                if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA')) return;
                self.deleteActive();
            }
        });

        if (this.cfg.isPdf) {
            pdfjsLib.GlobalWorkerOptions.workerSrc = this.cfg.workerSrc;
            pdfjsLib.getDocument(this.cfg.fileUrl).promise.then(function (doc) {
                self.pdfDoc = doc;
                self.pageCount = doc.numPages;
                self.renderPage(1);
            }).catch(function (e) {
                console.error('PDF load failed', e);
                self._renderError();
            });
        } else {
            this.renderPage(1);
        }

        // Re-render when the viewport changes (sidebar toggle, window resize).
        var resizeTimer = null;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () { self.renderPage(self.page); }, 200);
        });
    };

    OsmAnnotator.prototype._containerWidth = function () {
        // Fabric wraps the <canvas> in its own <div class="canvas-container">, so
        // parentNode is that wrapper, NOT the visible scroll area. Read the real
        // scroll container (#osmCanvasScroll) directly for an accurate width.
        var el = document.getElementById('osmCanvasScroll')
              || document.getElementById(this.cfg.canvasId).parentNode.parentNode;
        return Math.max(320, (el.clientWidth || 800) - 24);
    };

    OsmAnnotator.prototype.renderPage = function (n) {
        var self = this;
        this.page = n;
        if (this.cfg.onPageChange) this.cfg.onPageChange(n, this.pageCount);

        if (this.cfg.isPdf && this.pdfDoc) {
            this.pdfDoc.getPage(n).then(function (page) {
                var base = page.getViewport({ scale: 1 });
                var scale = self._containerWidth() / base.width;
                var vp = page.getViewport({ scale: scale });
                var tmp = document.createElement('canvas');
                tmp.width = vp.width; tmp.height = vp.height;
                return page.render({ canvasContext: tmp.getContext('2d'), viewport: vp }).promise
                    .then(function () { self._setBackground(tmp.toDataURL('image/png'), vp.width, vp.height); });
            });
        } else {
            var img = new Image();
            img.onload = function () {
                var scale = self._containerWidth() / img.naturalWidth;
                self._setBackground(self.cfg.fileUrl, img.naturalWidth * scale, img.naturalHeight * scale);
            };
            img.onerror = function () { self._renderError(); };
            img.src = this.cfg.fileUrl;
        }
    };

    OsmAnnotator.prototype._setBackground = function (url, w, h) {
        var self = this;
        this.canvas.setWidth(w);
        this.canvas.setHeight(h);
        fabric.Image.fromURL(url, function (img) {
            img.set({ selectable: false, evented: false });
            self.canvas.setBackgroundImage(img, self.canvas.renderAll.bind(self.canvas), {
                scaleX: w / img.width, scaleY: h / img.height
            });
            self.loadAnnotations();
        });
    };

    OsmAnnotator.prototype._renderError = function () {
        var el = document.getElementById(this.cfg.canvasId).parentNode;
        el.innerHTML = '<div style="color:#cbd5e1;padding:40px;text-align:center;">Could not render this page. <a href="' + this.cfg.fileUrl + '" target="_blank" style="color:#a78bfa;">Open the file directly</a>.</div>';
    };

    /* ----------------------------- tools ----------------------------- */

    OsmAnnotator.prototype.setTool = function (t) {
        this.tool = t;
        var pen = (t === 'pen');

        // Freehand pen uses Fabric's native drawing mode for smooth strokes.
        this.canvas.isDrawingMode = pen && this.cfg.allowAnnotations;
        if (this.canvas.isDrawingMode) {
            var H = this.canvas.getHeight();
            this.canvas.freeDrawingBrush = new fabric.PencilBrush(this.canvas);
            this.canvas.freeDrawingBrush.color = this.color;
            this.canvas.freeDrawingBrush.width = Math.max(2, Math.round(H * 0.004));
        }

        this.canvas.selection = (t === 'select');
        this.canvas.defaultCursor = (t === 'select') ? 'default' : 'crosshair';
        this.canvas.discardActiveObject();
        this.canvas.requestRenderAll();
    };
    OsmAnnotator.prototype.setColor = function (c) {
        this.color = c;
        if (this.canvas.isDrawingMode && this.canvas.freeDrawingBrush) {
            this.canvas.freeDrawingBrush.color = c;
        }
    };

    /** Scale every coordinate in a Fabric path command array (x by sx, y by sy). */
    function scalePath(path, sx, sy) {
        return (path || []).map(function (seg) {
            return seg.map(function (v, i) {
                if (i === 0) return v;            // command letter
                return (i % 2 === 1) ? v * sx : v * sy; // odd = x, even = y
            });
        });
    }

    OsmAnnotator.prototype.deleteActive = function () {
        var objs = this.canvas.getActiveObjects();
        var self = this;
        objs.forEach(function (o) { self.canvas.remove(o); });
        this.canvas.discardActiveObject().requestRenderAll();
    };

    OsmAnnotator.prototype.clearPage = function () {
        var self = this;
        this.canvas.getObjects().slice().forEach(function (o) { self.canvas.remove(o); });
        this.canvas.requestRenderAll();
    };

    OsmAnnotator.prototype._tag = function (obj, type, color) {
        obj._osmType = type;
        obj._osmColor = color || this.color;
        obj.osmQuestionId = this.cfg.getActiveQuestionId ? this.cfg.getActiveQuestionId() : null;
        return obj;
    };

    OsmAnnotator.prototype._onDown = function (opt) {
        if (!this.cfg.allowAnnotations || this.tool === 'select' || this.tool === 'pen') return;
        // Don't start a new mark if the click landed on an existing object.
        if (opt.target) return;

        var p = this.canvas.getPointer(opt.e);
        var H = this.canvas.getHeight();

        if (this.tool === 'tick' || this.tool === 'cross') {
            var sym = this.tool === 'tick' ? '✓' : '✗';
            var col = this.tool === 'tick' ? '#16a34a' : '#e11d48';
            var fs = Math.round(H * 0.04);
            // Center the glyph on the cursor (origin stays top-left for storage/PDF parity).
            var t = new fabric.Text(sym, { left: p.x - fs * 0.32, top: p.y - fs * 0.62, fontSize: fs, fill: col, fontWeight: 'bold' });
            this._tag(t, this.tool, col);
            this.canvas.add(t).setActiveObject(t);
            this.canvas.requestRenderAll();
        } else if (this.tool === 'text') {
            var txt = window.prompt('Comment text:');
            if (txt) {
                var fz = Math.round(H * 0.025);
                var it = new fabric.IText(txt, { left: p.x, top: p.y - fz * 0.6, fontSize: fz, fill: this.color });
                this._tag(it, 'text', this.color);
                this.canvas.add(it).setActiveObject(it);
                this.canvas.requestRenderAll();
            }
        } else {
            // Drag shapes (underline / circle / highlight) — create a live draft now
            // and resize it on mouse:move so the evaluator sees what they're drawing.
            this._dragStart = p;
            this._suppressSave = true;
            this._draft = this._makeDragShape(this.tool, p.x, p.y, 1, 1);
            if (this._draft) {
                this._draft.selectable = false;
                this.canvas.add(this._draft);
            }
        }
    };

    OsmAnnotator.prototype._onMove = function (opt) {
        if (!this._dragStart || !this._draft) return;
        var p = this.canvas.getPointer(opt.e);
        var x = Math.min(this._dragStart.x, p.x), y = Math.min(this._dragStart.y, p.y);
        var w = Math.abs(p.x - this._dragStart.x), h = Math.abs(p.y - this._dragStart.y);
        var H = this.canvas.getHeight();

        if (this.tool === 'underline') {
            this._draft.set({ left: x, top: y, width: Math.max(w, 1), height: Math.max(3, Math.round(H * 0.004)) });
        } else if (this.tool === 'highlight') {
            this._draft.set({ left: x, top: y, width: Math.max(w, 1), height: Math.max(h, 1) });
        } else if (this.tool === 'circle') {
            this._draft.set({ left: x, top: y, rx: Math.max(w / 2, 1), ry: Math.max(h / 2, 1) });
        }
        this.canvas.requestRenderAll();
    };

    OsmAnnotator.prototype._onUp = function (opt) {
        if (!this._dragStart) return;
        var p = this.canvas.getPointer(opt.e);
        var w = Math.abs(p.x - this._dragStart.x), h = Math.abs(p.y - this._dragStart.y);
        var draft = this._draft;
        this._dragStart = null;
        this._draft = null;

        // Discard accidental clicks (too small to be intentional).
        var tooSmall = (this.tool === 'underline') ? (w < 8) : (w < 6 && h < 6);
        if (!draft) { this._suppressSave = false; return; }
        if (tooSmall) {
            this.canvas.remove(draft);
            this._suppressSave = false;
            this.canvas.requestRenderAll();
            return;
        }

        // Enforce a sensible minimum so a thin drag is still visible.
        if (this.tool === 'highlight' && draft.height < 10) draft.set({ height: 10 });
        if (this.tool === 'underline' && draft.width < 12) draft.set({ width: 12 });

        this._tag(draft, this.tool, draft._osmColor || this.color);
        draft.selectable = true;
        this._suppressSave = false;
        this.canvas.setActiveObject(draft);
        this.canvas.requestRenderAll();
        this.scheduleSave();
    };

    /** Build the shape for a drag tool, using the currently-selected colour. */
    OsmAnnotator.prototype._makeDragShape = function (tool, x, y, w, h) {
        var H = this.canvas.getHeight();
        if (tool === 'underline') {
            return new fabric.Rect({ left: x, top: y, width: w, height: Math.max(3, Math.round(H * 0.004)), fill: this.color, objectCaching: false });
        }
        if (tool === 'highlight') {
            var r = new fabric.Rect({ left: x, top: y, width: w, height: h, fill: hexToRgba(this.color, 0.3), objectCaching: false });
            r._osmColor = this.color;
            return r;
        }
        if (tool === 'circle') {
            return new fabric.Ellipse({ left: x, top: y, rx: w / 2, ry: h / 2, fill: '', stroke: this.color, strokeWidth: Math.max(2, Math.round(H * 0.003)), objectCaching: false });
        }
        return null;
    };

    /* -------------------------- persistence -------------------------- */

    OsmAnnotator.prototype.serialize = function () {
        var W = this.canvas.getWidth(), H = this.canvas.getHeight(), out = [];
        this.canvas.getObjects().forEach(function (o) {
            if (!o._osmType) return;

            if (o._osmType === 'pen') {
                out.push({
                    type: 'pen',
                    osm_question_id: o.osmQuestionId || null,
                    data: {
                        path: scalePath(o.path, 1 / W, 1 / H),
                        color: o._osmColor,
                        strokeWidthPct: (o.strokeWidth || 2) / H
                    }
                });
                return;
            }

            out.push({
                type: o._osmType,
                osm_question_id: o.osmQuestionId || null,
                data: {
                    xPct: o.left / W,
                    yPct: o.top / H,
                    wPct: (o.width * (o.scaleX || 1)) / W,
                    hPct: (o.height * (o.scaleY || 1)) / H,
                    angle: o.angle || 0,
                    color: o._osmColor,
                    text: (o.text !== undefined) ? o.text : null,
                    fontPct: o.fontSize ? (o.fontSize * (o.scaleY || 1)) / H : null
                }
            });
        });
        return out;
    };

    OsmAnnotator.prototype.loadAnnotations = function () {
        var self = this;
        fetch(this.cfg.loadUrl + '?page=' + this.page, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (res) { self._render(res.annotations || []); })
            .catch(function () { /* leave canvas empty */ });
    };

    OsmAnnotator.prototype._render = function (list) {
        var self = this, W = this.canvas.getWidth(), H = this.canvas.getHeight();
        this._suppressSave = true;
        this.clearPage();
        list.forEach(function (a) {
            var d = a.data || {};
            var x = (d.xPct || 0) * W, y = (d.yPct || 0) * H,
                w = (d.wPct || 0) * W, h = (d.hPct || 0) * H,
                color = d.color || '#e11d48', obj = null;

            if (a.type === 'pen') {
                var cmds = scalePath(d.path, W, H);
                if (cmds.length) {
                    obj = new fabric.Path(cmds, {
                        fill: '', stroke: color, strokeWidth: (d.strokeWidthPct || 0.004) * H,
                        strokeLineCap: 'round', strokeLineJoin: 'round',
                        hasControls: false, lockMovementX: true, lockMovementY: true,
                        lockScalingX: true, lockScalingY: true
                    });
                }
            } else if (a.type === 'tick' || a.type === 'cross') {
                obj = new fabric.Text(a.type === 'tick' ? '✓' : '✗',
                    { left: x, top: y, fontSize: (d.fontPct || 0.04) * H, fill: color, fontWeight: 'bold', angle: d.angle || 0 });
            } else if (a.type === 'text' || a.type === 'stamp') {
                obj = new fabric.IText(d.text || '', { left: x, top: y, fontSize: (d.fontPct || 0.025) * H, fill: color, angle: d.angle || 0 });
            } else if (a.type === 'underline') {
                obj = new fabric.Rect({ left: x, top: y, width: w, height: Math.max(2, h), fill: color, angle: d.angle || 0 });
            } else if (a.type === 'highlight') {
                obj = new fabric.Rect({ left: x, top: y, width: w, height: h, fill: hexToRgba(color, 0.3), angle: d.angle || 0 });
            } else if (a.type === 'circle') {
                obj = new fabric.Ellipse({ left: x, top: y, rx: w / 2, ry: h / 2, fill: '', stroke: color, strokeWidth: 2, angle: d.angle || 0 });
            }
            if (obj) {
                self._tag(obj, a.type, color);
                obj.osmQuestionId = a.osm_question_id || null;
                obj.selectable = self.cfg.allowAnnotations;
                self.canvas.add(obj);
            }
        });
        this.canvas.requestRenderAll();
        this._suppressSave = false;
    };

    OsmAnnotator.prototype.scheduleSave = function () {
        var self = this;
        clearTimeout(this._saveTimer);
        if (this.cfg.onDirty) this.cfg.onDirty('saving');
        this._saveTimer = setTimeout(function () { self.save(); }, 800);
    };

    OsmAnnotator.prototype.save = function (sync) {
        if (!this.cfg.allowAnnotations) return;
        var self = this;
        var payload = JSON.stringify({ page_number: this.page, annotations: this.serialize() });
        if (sync && navigator.sendBeacon) {
            var blob = new Blob([payload], { type: 'application/json' });
            // sendBeacon can't set CSRF header; include token in URL-safe way via fetch keepalive instead.
        }
        fetch(this.cfg.saveUrl, {
            method: 'POST', keepalive: !!sync,
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: payload
        }).then(function () { if (self.cfg.onDirty) self.cfg.onDirty('saved'); })
          .catch(function () { if (self.cfg.onDirty) self.cfg.onDirty('error'); });
    };

    OsmAnnotator.prototype.flush = function () { clearTimeout(this._saveTimer); this.save(true); };

    OsmAnnotator.prototype.prevPage = function () { if (this.page > 1) { this.flush(); this.renderPage(this.page - 1); } };
    OsmAnnotator.prototype.nextPage = function () { if (this.page < this.pageCount) { this.flush(); this.renderPage(this.page + 1); } };

    global.OsmAnnotator = OsmAnnotator;
})(window);
