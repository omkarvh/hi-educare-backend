<style>
/* Premium stat cards (Soft UI) */
.sc-stat-card {
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 15px rgba(0,0,0,0.02);
    transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.2s ease;
    background: #ffffff;
    position: relative;
}
.sc-stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(0,0,0,0.06);
}

.sc-bg-syllabus { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
.sc-bg-materials { background: rgba(16, 185, 129, 0.1); color: #10b981; }
.sc-bg-homework { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
.sc-bg-live { background: rgba(239, 68, 68, 0.1); color: #ef4444; }

.sc-stat-title {
    font-size: 0.8rem;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.sc-stat-value {
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1.2;
    margin-top: 4px;
    color: #0f172a;
    word-wrap: break-word;
    word-break: break-word;
}
.sc-stat-desc {
    font-size: 0.8rem;
    color: #94a3b8;
    margin-top: 6px;
    word-wrap: break-word;
    word-break: break-word;
}
.sc-stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    transition: transform 0.3s ease;
}
.sc-stat-card:hover .sc-stat-icon {
    transform: scale(1.1) rotate(5deg);
}

@media (max-width: 767px) {
    .sc-stat-card { padding: 15px 10px !important; }
    .sc-stat-card > .d-flex { flex-direction: column; align-items: flex-start !important; }
    .sc-stat-icon { width: 36px; height: 36px; font-size: 1.1rem; margin-right: 0 !important; margin-bottom: 8px; }
    .sc-stat-value { font-size: 1.25rem; }
    .sc-stat-title { font-size: 0.7rem; }
    .sc-stat-desc { font-size: 0.65rem; }
}

/* Status badges */
.badge-live {
    background: #ef4444;
    color: white;
    animation: pulse 1.5s infinite;
}
.badge-scheduled {
    background: #3b82f6;
    color: white;
}
.badge-ended {
    background: #6b7280;
    color: white;
}

/* Accordion syllabus tree */
.syllabus-chapter {
    border-left: 4px solid #3b82f6;
    background: #f8fafc;
    border-radius: 8px;
    margin-bottom: 12px;
}
.syllabus-topic {
    border-left: 3px solid #e5e7eb;
    margin-left: 20px;
    background: #fff;
    border-radius: 6px;
    margin-top: 8px;
}
.empty-state {
    padding: 40px;
    text-align: center;
    color: #64748b;
}
.empty-state i {
    font-size: 3rem;
    color: #cbd5e1;
    margin-bottom: 16px;
}

@keyframes pulse {
    0% {
        transform: scale(0.98);
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
    }
    70% {
        transform: scale(1);
        box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
    }
    100% {
        transform: scale(0.98);
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
    }
}

/* Spinner overlay compatibility with Bootstrap */
.sc-loader {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.85);
    z-index: 15;
    display: none; /* controlled by jQuery show/hide */
    align-items: center;
    justify-content: center;
}
</style>
