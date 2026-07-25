<div x-data="documentViewerComponent()" 
     @open-document-viewer.window="open($event.detail.documents, $event.detail.index)"
     class="modal fade" 
     id="documentViewerModal" 
     tabindex="-1" 
     role="dialog" 
     aria-hidden="true"
     :class="{ 'show d-block': isOpen, 'd-none': !isOpen }"
     style="z-index: 1050; background: rgba(0,0,0,0.5);"
     @click="close()">
     
     <div class="modal-dialog modal-dialog-centered" :class="{ 'modal-xl': !isFullscreen, 'modal-fullscreen': isFullscreen }" role="document" @click.stop style="transition: all 0.3s ease;">
         <div class="modal-content shadow-lg" style="height: 85vh; border-radius: 0.5rem; overflow: hidden; display: flex; flex-direction: column;">
             <!-- Header -->
             <div class="modal-header bg-light py-2 flex-wrap align-items-center">
                 <div class="viewer-title-container d-flex align-items-center justify-content-between">
                     <h5 class="modal-title text-truncate pr-2" style="font-weight: 600;" x-text="currentDocument ? currentDocument.name : 'Document Viewer'"></h5>
                     <button type="button" class="close d-md-none" @click="close()" aria-label="Close" style="padding: 0.5rem; margin: -0.5rem -0.5rem -0.5rem 0;">
                         <span aria-hidden="true">&times;</span>
                     </button>
                 </div>
                 <div class="viewer-header-actions d-flex align-items-center mt-2 mt-md-0 ml-md-auto pb-1 pb-md-0">
                     <!-- Toolbar -->
                     <template x-if="isPdf && pdfDocTotalPages > 0">
                         <div class="btn-group btn-group-sm mr-2 shadow-sm flex-shrink-0">
                             <button type="button" class="btn btn-white border" @click="zoomOut()" title="Zoom Out"><i class="fas fa-search-minus text-secondary"></i></button>
                             <button type="button" class="btn btn-white border" @click="fitScreen()" title="Reset Zoom" style="min-width: 50px;" x-text="Math.round(scale * 100) + '%'"></button>
                             <button type="button" class="btn btn-white border" @click="zoomIn()" title="Zoom In"><i class="fas fa-search-plus text-secondary"></i></button>
                         </div>
                     </template>
                     <template x-if="isPdf && pdfDocTotalPages > 0">
                         <div class="btn-group btn-group-sm mr-2 shadow-sm flex-shrink-0">
                             <button type="button" class="btn btn-white border" @click="prevPage()" :disabled="pageNum <= 1"><i class="fas fa-chevron-left text-secondary"></i></button>
                             <button type="button" class="btn btn-white border" disabled style="min-width: 50px;">
                                 <span x-text="pageNum + ' / ' + pdfDocTotalPages" class="text-dark font-weight-bold"></span>
                             </button>
                             <button type="button" class="btn btn-white border" @click="nextPage()" :disabled="pageNum >= pdfDocTotalPages"><i class="fas fa-chevron-right text-secondary"></i></button>
                         </div>
                     </template>
                     <button type="button" class="btn btn-sm btn-outline-secondary mr-2 flex-shrink-0" @click="download()" title="Download / Print"><i class="fas fa-download"></i></button>
                     <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0" @click="isFullscreen = !isFullscreen" title="Toggle Fullscreen">
                         <i class="fas" :class="isFullscreen ? 'fa-compress' : 'fa-expand'"></i>
                     </button>
                     <button type="button" class="close d-none d-md-block ml-3" @click="close()" aria-label="Close" style="padding: 0.5rem; margin: -0.5rem -0.5rem -0.5rem 0;">
                         <span aria-hidden="true">&times;</span>
                     </button>
                 </div>
             </div>
             
             <!-- Body -->
             <div class="modal-body p-0 d-flex" style="flex: 1; overflow: hidden; background: #e9ecef;">
                 <!-- Sidebar (conditionally show if multiple documents) -->
                 <div class="bg-white border-right" x-show="documents.length > 1" style="width: 250px; overflow-y: auto; flex-shrink: 0;">
                     <div class="p-2 bg-light border-bottom text-muted small font-weight-bold text-uppercase">Documents</div>
                     <div class="list-group list-group-flush">
                         <template x-for="(doc, index) in documents" :key="index">
                             <button type="button" class="list-group-item list-group-item-action py-3 px-3 border-bottom"
                                     :class="{ 'bg-light text-primary border-left-primary': index === currentIndex }"
                                     @click="selectDocument(index)" style="border-left: 3px solid transparent; cursor: pointer;">
                                 <div class="d-flex align-items-center">
                                     <i class="fas mr-2" :class="getIcon(doc)" :style="index === currentIndex ? '' : 'color: #6c757d;'"></i>
                                     <div class="text-truncate" style="font-weight: 500; font-size: 0.9rem;" x-text="doc.name"></div>
                                 </div>
                             </button>
                         </template>
                     </div>
                 </div>
                 
                 <!-- Main Viewer Area -->
                 <div class="viewer-canvas flex-grow-1 position-relative bg-dark" style="overflow: auto; display: flex; justify-content: center; align-items: flex-start; padding: 20px; box-shadow: inset 0 0 15px rgba(0,0,0,0.5);">
                     <!-- Loading -->
                     <div x-show="isLoading">
                         <div class="position-absolute w-100 h-100 d-flex justify-content-center align-items-center bg-transparent" style="top: 0; left: 0; z-index: 10;">
                             <div class="spinner-border text-light" role="status">
                                 <span class="sr-only">Loading...</span>
                             </div>
                         </div>
                     </div>
                     
                     <!-- Error -->
                     <div x-show="error" class="alert alert-danger m-auto shadow-sm text-center">
                         <div><i class="fas fa-exclamation-triangle mr-2"></i> <span x-text="error"></span></div>
                         <div class="mt-3" x-show="currentDocument && currentDocument.url">
                             <a :href="currentDocument?.url" target="_blank" class="btn btn-outline-danger btn-sm font-weight-bold" @click="close()">
                                 <i class="fas fa-external-link-alt mr-1"></i> Open Safely in New Tab
                             </a>
                         </div>
                     </div>
                     
                     <!-- PDF Canvas -->
                     <canvas x-ref="pdfCanvas" x-show="isPdf && !error && !isLoading" class="shadow bg-white" style="max-width: 100%; transition: width 0.2s ease;"></canvas>
                     
                     <!-- Image -->
                     <img x-show="isImage && !error && !isLoading" :src="currentDocument ? currentDocument.url : ''" class="shadow bg-white" style="max-width: 100%; object-fit: contain;">
                 </div>
             </div>
         </div>
     </div>
     
     <style>
         .modal-fullscreen {
             width: 100vw;
             max-width: none;
             height: 100%;
             margin: 0;
         }
         .modal-fullscreen .modal-content {
             height: 100vh !important;
             border-radius: 0 !important;
         }
         .border-left-primary {
             border-left-color: #007bff !important;
         }
         
         /* Responsive Toolbar Styles */
         @media (max-width: 768px) {
             .viewer-title-container {
                 width: 100%;
             }
             .viewer-header-actions {
                 width: 100%;
                 overflow-x: auto;
                 white-space: nowrap;
             }
             .viewer-header-actions::-webkit-scrollbar {
                 height: 4px;
             }
             .viewer-header-actions::-webkit-scrollbar-thumb {
                 background: #ccc;
                 border-radius: 4px;
             }
         }
         @media (min-width: 769px) {
             .viewer-title-container {
                 flex: 1;
                 min-width: 0;
             }
         }
     </style>
     
     <!-- Include PDF.js scripts only once -->
     @once
     <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
     <script>
         if(typeof pdfjsLib !== 'undefined') {
             pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
         }
     </script>
     <!-- Alpine.js for component functionality -->
     <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
     @endonce
     
     @push('js')
     <script>
         function documentViewerComponent() {
             let pdfDocumentInstance = null; // Store PDF.js object non-reactively to prevent Proxy errors with private fields
             let currentRenderTask = null; // Track render task to allow cancellation
             
             return {
                 isOpen: false,
                 isFullscreen: false,
                 documents: [],
                 currentIndex: 0,
                 pdfDocTotalPages: 0,
                 pageNum: 1,
                 pageRendering: false,
                 pageNumPending: null,
                 scale: 1.2,
                 canvas: null,
                 ctx: null,
                 isLoading: false,
                 error: null,
                 detectedType: null, // 'image', 'pdf', or null (set by content-type detection fallback)
                 
                 get currentDocument() { return this.documents[this.currentIndex] || null; },
                 
                 /**
                  * Resolve the real file extension from a document object.
                  * Priority: doc.ext > URL pathname extension > null.
                  * For signed private URLs the filename may have a random hash extension
                  * (e.g. ".ufb"), so doc.ext is the authoritative source.
                  */
                 _resolveExt(doc) {
                     if (!doc) return '';
                     if (doc.ext) return doc.ext.toLowerCase();
                     if (!doc.url) return '';
                     try {
                         let pathname = new URL(doc.url, window.location.origin).pathname;
                         let ext = pathname.split('/').pop().split('.').pop().toLowerCase();
                         return ext || '';
                     } catch(e) {
                         return doc.url.split('.').pop().toLowerCase().split('?')[0].split('#')[0];
                     }
                 },
                 
                 _isKnownImageExt(ext) {
                     return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].includes(ext);
                 },
                 
                 _isKnownPdfExt(ext) {
                     return ext === 'pdf';
                 },

                 get isImage() {
                     if (!this.currentDocument || !this.currentDocument.url) return false;
                     let ext = this._resolveExt(this.currentDocument);
                     if (this._isKnownImageExt(ext)) return true;
                     if (this._isKnownPdfExt(ext)) return false;
                     // Fallback to content-type detection result
                     return this.detectedType === 'image';
                 },
                 get isPdf() {
                     if (!this.currentDocument || !this.currentDocument.url) return false;
                     let ext = this._resolveExt(this.currentDocument);
                     if (this._isKnownPdfExt(ext)) return true;
                     if (this._isKnownImageExt(ext)) return false;
                     // Fallback to content-type detection result
                     return this.detectedType === 'pdf';
                 },
                 
                 getIcon(doc) {
                     if (!doc || !doc.url) return 'fa-file';
                     let ext = this._resolveExt(doc);
                     if (this._isKnownImageExt(ext)) return 'fa-file-image text-success';
                     if (this._isKnownPdfExt(ext)) return 'fa-file-pdf text-danger';
                     return 'fa-file text-secondary';
                 },
                 
                 open(documents, startIndex = 0) {
                     if (!documents || documents.length === 0) return;
                     this.documents = documents;
                     this.currentIndex = startIndex;
                     this.isOpen = true;
                     this.isFullscreen = false;
                     this.scale = 1.2;
                     // Prevent body scroll
                     document.body.classList.add('modal-open');
                     this.$nextTick(() => { this.loadDocument(); });
                 },
                 
                 close() {
                     this.isOpen = false;
                     if (currentRenderTask) {
                         currentRenderTask.cancel();
                     }
                     pdfDocumentInstance = null;
                     this.pdfDocTotalPages = 0;
                     this.pageRendering = false;
                     this.pageNumPending = null;
                     this.detectedType = null;
                     document.body.classList.remove('modal-open');
                 },
                 
                 loadDocument() {
                     this.isLoading = true;
                     this.error = null;
                     this.detectedType = null;
                     if (currentRenderTask) {
                         currentRenderTask.cancel();
                     }
                     pdfDocumentInstance = null;
                     this.pdfDocTotalPages = 0;
                     this.pageRendering = false;
                     this.pageNumPending = null;
                     
                     let ext = this._resolveExt(this.currentDocument);
                     
                     if (this._isKnownPdfExt(ext)) {
                         this.loadPdf();
                     } else if (this._isKnownImageExt(ext)) {
                         this.isLoading = false;
                     } else if (ext && ext !== '' && this.currentDocument && this.currentDocument.url) {
                         // Unknown extension — try content-type detection via HEAD request
                         this._detectTypeFromResponse(this.currentDocument.url);
                     } else {
                         this.error = "This type of link or document cannot be previewed inside the viewer.";
                         this.isLoading = false;
                     }
                 },
                 
                 /**
                  * When the file extension is unrecognized (e.g. signed URL with random hash),
                  * make a HEAD request to sniff the Content-Type and decide how to render.
                  */
                 _detectTypeFromResponse(url) {
                     fetch(url, { method: 'HEAD', credentials: 'same-origin' })
                         .then(response => {
                             if (!response.ok) {
                                 this.error = "Failed to load file (HTTP " + response.status + "). The link may have expired.";
                                 this.isLoading = false;
                                 return;
                             }
                             let ct = (response.headers.get('Content-Type') || '').toLowerCase();
                             if (ct.startsWith('image/')) {
                                 this.detectedType = 'image';
                                 this.isLoading = false;
                             } else if (ct === 'application/pdf') {
                                 this.detectedType = 'pdf';
                                 this.loadPdf();
                             } else {
                                 this.error = "This type of link or document cannot be previewed inside the viewer.";
                                 this.isLoading = false;
                             }
                         })
                         .catch(() => {
                             this.error = "Preview blocked. External links (CORS) or unsupported formats cannot be loaded in the integrated viewer.";
                             this.isLoading = false;
                         });
                 },
                 
                 loadPdf() {
                     if (typeof pdfjsLib === 'undefined') {
                         this.error = "PDF Library failed to load.";
                         this.isLoading = false;
                         return;
                     }
                     
                     const url = this.currentDocument.url;
                     
                     pdfjsLib.getDocument(url).promise.then((pdfDoc_) => {
                         pdfDocumentInstance = pdfDoc_;
                         this.pdfDocTotalPages = pdfDoc_.numPages;
                         this.pageNum = 1;
                         this.isLoading = false;
                         this.$nextTick(() => {
                             this.canvas = this.$refs.pdfCanvas;
                             this.ctx = this.canvas.getContext('2d');
                             this.renderPage(this.pageNum);
                         });
                     }).catch((err) => {
                         this.error = "Preview blocked. External links (CORS) or unsupported formats cannot be loaded in the integrated viewer.";
                         this.isLoading = false;
                         console.error(err);
                     });
                 },
                 
                 renderPage(num) {
                     this.pageRendering = true;
                     if (!pdfDocumentInstance) return;
                     
                     pdfDocumentInstance.getPage(num).then((page) => {
                         const viewport = page.getViewport({scale: this.scale});
                         this.canvas.height = viewport.height;
                         this.canvas.width = viewport.width;

                         const renderContext = {
                             canvasContext: this.ctx,
                             viewport: viewport
                         };
                         
                         const executeRender = () => {
                             currentRenderTask = page.render(renderContext);
                             currentRenderTask.promise.then(() => {
                                 currentRenderTask = null;
                                 this.pageRendering = false;
                                 if (this.pageNumPending !== null) {
                                     this.renderPage(this.pageNumPending);
                                     this.pageNumPending = null;
                                 }
                             }).catch((err) => {
                                 currentRenderTask = null;
                                 this.pageRendering = false;
                                 if (err.name === 'RenderingCancelledException') {
                                     if (this.pageNumPending !== null) {
                                         this.renderPage(this.pageNumPending);
                                         this.pageNumPending = null;
                                     }
                                     return;
                                 }
                                 console.error("Render Error:", err);
                             });
                         };

                         if (currentRenderTask) {
                             currentRenderTask.cancel();
                             currentRenderTask.promise.catch(() => {}).then(executeRender);
                         } else {
                             executeRender();
                         }
                     });
                 },
                 
                 queueRenderPage(num) {
                     if (this.pageRendering) {
                         this.pageNumPending = num;
                     } else {
                         this.renderPage(num);
                     }
                 },
                 
                 prevPage() {
                     if (this.pageNum <= 1) return;
                     this.pageNum--;
                     this.queueRenderPage(this.pageNum);
                 },
                 
                 nextPage() {
                     if (this.pageNum >= this.pdfDocTotalPages) return;
                     this.pageNum++;
                     this.queueRenderPage(this.pageNum);
                 },
                 
                 zoomIn() {
                     this.scale += 0.25;
                     this.queueRenderPage(this.pageNum);
                 },
                 
                 zoomOut() {
                     if (this.scale <= 0.5) return;
                     this.scale -= 0.25;
                     this.queueRenderPage(this.pageNum);
                 },
                 
                 fitScreen() {
                     this.scale = 1.0;
                     this.queueRenderPage(this.pageNum);
                 },
                 
                 selectDocument(index) {
                     this.currentIndex = index;
                     this.loadDocument();
                 },
                 
                 download() {
                     if (this.currentDocument?.url) window.open(this.currentDocument.url, '_blank');
                 }
             }
         }
     </script>
     @endpush
</div>
