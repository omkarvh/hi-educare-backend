<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $board->name }} - Shared Whiteboard</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">
    
    <style>
        :root {
            --primary: #4f46e5;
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

        .wb-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
        }

        .wb-badge {
            background: #e0e7ff;
            color: #4338ca;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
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
            }
            .wb-badge span {
                display: none;
            }
            .wb-title {
                max-width: 150px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
        }
    </style>
</head>
<body>

    <header class="wb-header">
        <div class="wb-title">
            <i class="fas fa-chalkboard text-muted mr-2 d-none d-sm-inline" style="color: #9ca3af;"></i>
            {{ $board->name }}
        </div>
        <div class="wb-badge">
            <i class="fas fa-sync-alt fa-spin mr-1 text-success" id="syncIcon" style="display: none;"></i>
            <span id="syncText">Read-only View</span>
        </div>
    </header>

    <main id="app-container">
        <div id="loader" class="loader-overlay">
            <i class="fas fa-circle-notch fa-spin fa-2x" style="color: var(--primary);"></i>
        </div>
        <div id="app" style="height: 100%; width: 100%;"></div>
    </main>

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
        const { Excalidraw, MainMenu } = ExcalidrawLib;
        const initialDataRaw = {!! json_encode($board->board_data) !!};
        let initialDataParsed = null;
        let lastUpdatedAt = "{{ $board->updated_at->toIso8601String() }}";
        let exAPI = null;
        
        try {
            if (initialDataRaw) initialDataParsed = JSON.parse(initialDataRaw);
        } catch(e) {
            console.error("Failed to parse initial data", e);
        }

        const App = () => {
            const excalidrawProps = {
                theme: "light",
                viewModeEnabled: true,
                initialData: initialDataParsed,
                excalidrawAPI: (api) => {
                    exAPI = api;
                    document.getElementById('loader').style.opacity = '0';
                    setTimeout(() => document.getElementById('loader').style.display = 'none', 500);
                }
            };

            return React.createElement(
                "div",
                { style: { height: "100%", width: "100%" } },
                React.createElement(
                    Excalidraw, 
                    excalidrawProps,
                    React.createElement(MainMenu, null,
                        React.createElement(MainMenu.DefaultItems.SaveAsImage),
                        React.createElement(MainMenu.DefaultItems.Export),
                        React.createElement(MainMenu.Separator),
                        React.createElement(MainMenu.DefaultItems.ToggleTheme)
                    )
                )
            );
        };

        const root = ReactDOM.createRoot(document.getElementById("app"));
        root.render(React.createElement(App));

        // Pseudo-Realtime Polling
        setInterval(async () => {
            try {
                const response = await fetch("{{ route('school.apps.whiteboard.getData', $board->uuid) }}");
                const data = await response.json();
                
                if (data.updated_at !== lastUpdatedAt) {
                    console.log("Detecting board update, syncing...");
                    const syncIcon = document.getElementById('syncIcon');
                    const syncText = document.getElementById('syncText');
                    
                    syncIcon.style.display = 'inline-block';
                    syncText.innerText = 'Syncing...';
                    
                    lastUpdatedAt = data.updated_at;
                    const parsed = JSON.parse(data.board_data);
                    
                    if (exAPI && parsed.elements) {
                        exAPI.updateScene({
                            elements: parsed.elements,
                            appState: parsed.appState || {}
                        });
                    }
                    
                    setTimeout(() => {
                        syncIcon.style.display = 'none';
                        syncText.innerText = 'Read-only View';
                    }, 2000);
                }
            } catch (e) {
                console.warn("Polling failed", e);
            }
        }, 5000); // Poll every 5 seconds
    </script>
</body>
</html>
