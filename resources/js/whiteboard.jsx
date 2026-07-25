import React, { useEffect, useState, useRef } from "react";
import { createRoot } from "react-dom/client";
import { Excalidraw, exportToBlob } from "@excalidraw/excalidraw";

const WhiteboardApp = ({ boardId, initialData, saveUrl, csrfToken, readOnly = false }) => {
    const [excalidrawAPI, setExcalidrawAPI] = useState(null);
    const [isSaving, setIsSaving] = useState(false);

    // Provide initial data if it exists
    const initialDataParsed = initialData ? JSON.parse(initialData) : null;

    const handleSave = async () => {
        if (!excalidrawAPI) return;
        
        setIsSaving(true);
        const elements = excalidrawAPI.getSceneElements();
        const appState = excalidrawAPI.getAppState();
        
        // We only save the necessary state
        const boardData = JSON.stringify({
            elements,
            appState: {
                viewBackgroundColor: appState.viewBackgroundColor,
            }
        });

        try {
            const response = await fetch(saveUrl, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    board_data: boardData
                })
            });

            if (response.ok) {
                // Flash success (using standard toastr if available in adminlte, or just basic alert)
                if (window.toastr) {
                    window.toastr.success('Whiteboard saved successfully!');
                } else {
                    alert('Saved successfully!');
                }
            } else {
                console.error("Failed to save");
                if (window.toastr) window.toastr.error('Failed to save whiteboard.');
            }
        } catch (error) {
            console.error(error);
        } finally {
            setIsSaving(false);
        }
    };

    return (
        <div style={{ position: "relative", height: "600px", width: "800px", border: "1px solid #ccc", borderRadius: "4px", overflow: "hidden" }}>
            {!readOnly && (
                <div style={{ position: "absolute", top: 0, left: 0, right: 0, height: "60px", padding: "10px", backgroundColor: "#f8f9fa", borderBottom: "1px solid #dee2e6", zIndex: 10, display: "flex", justifyContent: "flex-end" }}>
                    <button 
                        onClick={handleSave} 
                        disabled={isSaving}
                        className="btn btn-primary"
                    >
                        {isSaving ? "Saving..." : "Save Whiteboard"}
                    </button>
                </div>
            )}
            <div style={{ position: "absolute", top: readOnly ? 0 : "60px", left: 0, right: 0, bottom: 0 }}>
                <Excalidraw
                    excalidrawAPI={(api) => setExcalidrawAPI(api)}
                    viewModeEnabled={readOnly}
                    theme="light"
                />
            </div>
        </div>
    );
};

// Mount the app
document.addEventListener("DOMContentLoaded", () => {
    const rootElement = document.getElementById("whiteboard-root");
    if (rootElement) {
        const boardId = rootElement.dataset.boardId;
        const initialData = rootElement.dataset.initialData;
        const saveUrl = rootElement.dataset.saveUrl;
        const csrfToken = rootElement.dataset.csrfToken;
        const readOnly = rootElement.dataset.readOnly === "true";

        const root = createRoot(rootElement);
        root.render(
            <WhiteboardApp 
                boardId={boardId}
                initialData={initialData}
                saveUrl={saveUrl}
                csrfToken={csrfToken}
                readOnly={readOnly}
            />
        );
    }
});
