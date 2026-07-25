<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Whiteboard Editor - {{ $board->name }}</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">
    
    <!-- Libraries -->
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.css') }}">
    
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --bg: #f9fafb;
            --header-bg: #ffffff;
            --border: #e5e7eb;
            --text: #111827;
            --text-muted: #6b7280;
        }

        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            width: 100%;
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .wb-header {
            height: 60px;
            background: var(--header-bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            z-index: 1000;
        }

        .wb-header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .wb-back-btn {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text-muted);
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .wb-back-btn:hover {
            background: #f3f4f6;
            color: var(--text);
            border-color: #d1d5db;
        }

        .wb-title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .wb-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            border-bottom: 1px dashed var(--text-muted);
        }

        .wb-title:hover {
            background: #f3f4f6;
        }

        .wb-header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .switch-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--text-muted);
        }

        /* Toggle Switch */
        .switch {
            position: relative;
            display: inline-block;
            width: 34px;
            height: 20px;
        }

        .switch input { 
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 20px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 14px;
            width: 14px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--primary);
        }

        input:checked + .slider:before {
            transform: translateX(14px);
        }

        .wb-save-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.2s;
        }

        .wb-save-btn:hover {
            background: var(--primary-hover);
        }

        .wb-save-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        #app-container {
            flex-grow: 1;
            position: relative;
        }

        .loader-overlay {
            position: absolute;
            inset: 0;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            transition: opacity 0.5s;
        }
        @media (max-width: 768px) {
            .wb-header {
                padding: 0 10px;
                gap: 10px;
            }
            .wb-back-btn span, 
            .switch-wrap span,
            .wb-save-btn span {
                display: none;
            }
            .wb-back-btn, .wb-save-btn {
                padding: 8px 10px;
            }
            .wb-title {
                max-width: 120px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

    <header class="wb-header">
        <div class="wb-header-left">
            <a href="{{ route('school.apps.whiteboard.index') }}" class="wb-back-btn" title="Back to Gallery">
                <i class="fas fa-chevron-left"></i>
                <span>Back</span>
            </a>
            <div class="wb-title-wrap">
                <i class="fas fa-file-alt text-muted d-none d-sm-inline" style="color: #9ca3af;"></i>
                <span id="boardTitleText" class="wb-title" onclick="renameBoard()">{{ $board->name }}</span>
            </div>
        </div>

        <div class="wb-header-right">
            <div class="switch-wrap" title="Toggle Public Sharing">
                <span>Public Share</span>
                <label class="switch">
                    <input type="checkbox" id="publicSwitch" {{ $board->is_public ? 'checked' : '' }} onchange="togglePublic(this.checked)">
                    <span class="slider"></span>
                </label>
            </div>
            
            <button id="saveBtn" class="wb-save-btn" onclick="saveBoard()">
                <i class="fas fa-save"></i>
                <span>Save Changes</span>
            </button>
        </div>
    </header>

    <main id="app-container">
        <div id="loader" class="loader-overlay">
            <i class="fas fa-circle-notch fa-spin fa-2x" style="color: var(--primary);"></i>
        </div>
        <div id="app" style="height: 100%; width: 100%;"></div>
    </main>

    <!-- Dependencies -->
    <script src="{{ asset('local-cdn-cache/code-jquery-com-jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.js') }}"></script>
    
    <script>
        window.EXCALIDRAW_ASSET_PATH = "https://cdn.jsdelivr.net/npm/@excalidraw/excalidraw@0.17.6/dist/";
        window.process = { env: { NODE_ENV: "production" } };
    </script>
    
    <!-- React & ReactDOM -->
    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-react.production.min.js') }}"></script>
    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-react-dom.production.min.js') }}"></script>
    <!-- Excalidraw -->
    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-excalidraw.production.min.js') }}"></script>

    <script>
    console.log("ExcalidrawLib Keys:", Object.keys(ExcalidrawLib || {}));
    let excalidrawAPI = null;
    const initialDataRaw = {!! json_encode($board->board_data) !!};
    let initialDataParsed = null;
        
        try {
            if (initialDataRaw) initialDataParsed = JSON.parse(initialDataRaw);
        } catch(e) {
            console.error("Failed to parse initial data", e);
        }

        const App = () => {
            const excalidrawProps = {
                excalidrawAPI: (api) => { 
                    excalidrawAPI = api; 
                    document.getElementById('loader').style.opacity = '0';
                    setTimeout(() => document.getElementById('loader').style.display = 'none', 500);
                },
                theme: "light",
                initialData: initialDataParsed
            };

            return React.createElement(
                "div",
                { style: { height: "100%", width: "100%" } },
                React.createElement(ExcalidrawLib.Excalidraw, excalidrawProps)
            );
        };

        const root = ReactDOM.createRoot(document.getElementById("app"));
        root.render(React.createElement(App));

        function renameBoard() {
            let newName = prompt("Rename Whiteboard:", document.getElementById('boardTitleText').innerText);
            if (newName && newName.trim() !== "") {
                fetch("{{ route('school.apps.whiteboard.save', $board->id) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ name: newName.trim() })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('boardTitleText').innerText = newName.trim();
                        toastr.success('Name updated');
                    }
                });
            }
        }

        async function saveBoard() {
            if (!excalidrawAPI) {
                console.error("Excalidraw API not ready");
                return;
            }
            
            const btn = document.getElementById('saveBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

            const elements = excalidrawAPI.getSceneElements();
            const appState = excalidrawAPI.getAppState();
            
            // Generate Thumbnail for Gallery
            let thumbnail = null;
            try {
                if (elements && elements.length > 0) {
                    console.log("Generating thumbnail...");
                    // Try to find the export function in various possible UMD locations
                    const exportFn = ExcalidrawLib.exportToCanvas;
                    
                    if (exportFn) {
                        const canvas = await exportFn({
                            elements,
                            appState: {
                                ...appState,
                                exportBackground: true,
                                viewBackgroundColor: "#ffffff"
                            },
                            files: excalidrawAPI.getFiles(),
                            maxWidthOrHeight: 300,
                        });
                        thumbnail = canvas.toDataURL("image/jpeg", 0.5);
                        console.log("Thumbnail generated successfully");
                    } else {
                        console.warn("ExcalidrawLib.exportToCanvas is missing");
                    }
                }
            } catch (e) {
                console.error("Thumbnail generation error:", e);
            }

            const boardData = JSON.stringify({
                elements,
                appState: {
                    viewBackgroundColor: appState.viewBackgroundColor,
                }
            });

            console.log("Sending save request...");
            fetch("{{ route('school.apps.whiteboard.save', $board->id) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ 
                    board_data: boardData,
                    thumbnail: thumbnail
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('Whiteboard saved successfully!');
                } else {
                    toastr.error('Failed to save.');
                }
            })
            .catch(err => {
                console.error(err);
                toastr.error('An error occurred while saving.');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
            });
        }

        function togglePublic(isPublic) {
            fetch("{{ route('school.apps.whiteboard.togglePublic', $board->id) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ is_public: isPublic })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success(data.is_public ? 'Public link active' : 'Public link disabled');
                }
            });
        }
    </script>
</body>
</html>
