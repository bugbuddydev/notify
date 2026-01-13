@extends('slack-notifier::layouts.app')

@section('content')
<div class="h-[calc(100vh-8rem)] flex flex-col md:flex-row gap-6" id="layoutContainer">
    <!-- Sidebar: File List -->
    <div id="fileSidebar" class="w-full md:w-1/4 bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 flex flex-col overflow-hidden transition-all duration-300">
        <div class="p-4 border-b border-stone-200 dark:border-slate-700 bg-stone-50 dark:bg-slate-800/50 flex justify-between items-start">
            <div>
                <h2 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Log Files</h2>
                <p class="text-xs text-stone-500 dark:text-slate-400 mt-1">Found in storage/logs</p>
            </div>
            <!-- Collapse Button -->
            <button onclick="toggleSidebar()" class="text-stone-400 hover:text-stone-600 dark:hover:text-slate-200 p-1 rounded-md hover:bg-stone-200 dark:hover:bg-slate-700 transition-colors" title="Collapse Sidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                </svg>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-2 space-y-1" id="logFileList">
             <!-- Loader -->
             <div class="flex justify-center p-4">
                 <svg class="animate-spin h-5 w-5 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                     <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                     <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                 </svg>
             </div>
        </div>
    </div>

    <!-- Main: Content -->
    <div id="mainContent" class="w-full md:w-3/4 bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 flex flex-col overflow-hidden transition-all duration-300">
        <div class="p-4 border-b border-stone-200 dark:border-slate-700 flex justify-between items-center bg-stone-50 dark:bg-slate-800/50">
            <div class="flex items-center space-x-3">
                 <!-- Expand Button (Hidden by default) -->
                 <button id="expandSidebarBtn" onclick="toggleSidebar()" class="hidden text-stone-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400 p-1.5 rounded-md hover:bg-stone-200 dark:hover:bg-slate-700 transition-colors mr-2" title="Show File List">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                 </button>

                 <div>
                     <h2 class="text-lg font-semibold text-stone-900 dark:text-slate-100" id="currentFilename">Select a file</h2>
                     <p class="text-xs text-stone-500 dark:text-slate-400" id="currentFileSize"></p>
                 </div>
            </div>
            <div id="fileActions" class="hidden">
                <a id="downloadLink" href="#" class="inline-flex items-center px-3 py-1.5 bg-indigo-600 text-white text-xs font-medium rounded hover:bg-indigo-700 transition">
                    <svg class="w-3 h-3 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Download
                </a>
            </div>
        </div>
        <div class="flex-1 overflow-auto bg-stone-100 dark:bg-[#0f172a] p-4" id="logContentArea">
            <div class="flex h-full items-center justify-center text-slate-500">
                <div class="text-center">
                    <svg class="w-12 h-12 mx-auto mb-3 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <p>Select a log file to view its content</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const SYSTEM_LOGS_API = '/api/error-logs/system-logs';
let auth_token = localStorage.getItem('error_monitor_token');

document.addEventListener('DOMContentLoaded', () => {
    loadLogFiles();
});

function toggleSidebar() {
    const sidebar = document.getElementById('fileSidebar');
    const mainContent = document.getElementById('mainContent');
    const expandBtn = document.getElementById('expandSidebarBtn');
    
    // Check if hidden by checking display or class
    // We toggle a 'hidden' class on desktop mainly
    if (sidebar.classList.contains('hidden')) {
        // Show
        sidebar.classList.remove('hidden');
        mainContent.classList.remove('md:w-full');
        mainContent.classList.add('md:w-3/4');
        expandBtn.classList.add('hidden');
    } else {
        // Hide
        sidebar.classList.add('hidden');
        mainContent.classList.remove('md:w-3/4');
        mainContent.classList.add('md:w-full');
        expandBtn.classList.remove('hidden');
    }
}

async function loadLogFiles() {
    const listEl = document.getElementById('logFileList');
    try {
        const response = await fetch(`${SYSTEM_LOGS_API}/files`, {
            headers: { 'Authorization': `Bearer ${auth_token}` }
        });
        const result = await response.json();
        
        if(result.success) {
            listEl.innerHTML = '';
            result.data.forEach(file => {
                const item = document.createElement('div');
                item.className = 'p-3 hover:bg-stone-100 dark:hover:bg-slate-700 cursor-pointer border-b border-stone-100 dark:border-slate-700 transition flex justify-between items-center group';
                item.innerHTML = `
                    <div class="overflow-hidden">
                        <div class="text-sm font-medium text-stone-700 dark:text-slate-300 truncate group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">${file.name}</div>
                        <div class="text-xs text-stone-500 dark:text-slate-500">${file.modified}</div>
                    </div>
                     <span class="text-[10px] bg-stone-200 dark:bg-slate-600 px-1.5 py-0.5 rounded text-stone-600 dark:text-slate-300 font-mono ml-2 whitespace-nowrap">${file.size}</span>
                `;
                item.onclick = () => loadLogContent(file.name, file.size);
                listEl.appendChild(item);
            });
        }
    } catch(e) {
        listEl.innerHTML = '<div class="p-4 text-red-500 text-sm">Failed to load files</div>';
    }
}

async function loadLogContent(filename, size) {
    document.getElementById('currentFilename').textContent = filename;
    document.getElementById('currentFileSize').textContent = size;
    document.getElementById('fileActions').classList.remove('hidden');
    
    // Auto-collapse sidebar on mobile when file selected
    if(window.innerWidth < 768) {
        toggleSidebar();
    }
    
    const downloadBtn = document.getElementById('downloadLink');
    downloadBtn.onclick = (e) => {
        e.preventDefault();
        downloadLogFile(filename);
    };

    const contentArea = document.getElementById('logContentArea');
    contentArea.innerHTML = `
        <div class="flex h-full items-center justify-center text-slate-500">
            <svg class="animate-spin h-6 w-6 mr-2 text-indigo-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            Loading last 500KB...
        </div>`;

    try {
        const response = await fetch(`${SYSTEM_LOGS_API}/${filename}`, {
             headers: { 'Authorization': `Bearer ${auth_token}` }
        });
        const result = await response.json();
        
        if (result.success) {
            const raw = result.data.content;
            const parts = raw.split(/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/g);
            
            let html = '<div class="space-y-3 pb-8 max-w-full">';
            let entryCount = 0;

            if(parts[0] && parts[0].trim() !== "") {
                 html += `<div class="p-4 bg-stone-200 dark:bg-slate-900 rounded text-stone-500 text-xs text-center">...beginning of file or truncated...</div>`;
            }

            for (let i = 1; i < parts.length; i += 2) {
                const date = parts[i];
                const content = parts[i+1];
                entryCount++;
                
                const levelMatch = content.match(/^\s*([a-zA-Z0-9_\.]+)\.([A-Z]+):/);
                let env = 'local', level = 'INFO', message = content;
                
                if (levelMatch) {
                    env = levelMatch[1];
                    level = levelMatch[2];
                    message = content.substring(levelMatch[0].length);
                }
                
                let levelColor = 'bg-blue-500';
                if(level === 'ERROR') levelColor = 'bg-red-500';
                else if(level === 'CRITICAL' || level === 'EMERGENCY') levelColor = 'bg-red-600';
                else if(level === 'WARNING') levelColor = 'bg-amber-500';
                else if(level === 'DEBUG') levelColor = 'bg-stone-500';

                let mainMessage = message;
                let stackTrace = '';
                
                const stackIndex = message.search(/\[stacktrace\]|Stack trace:/i);
                if(stackIndex !== -1) {
                     mainMessage = message.substring(0, stackIndex);
                     stackTrace = message.substring(stackIndex);
                }

                html += `
                    <div class="bg-white dark:bg-slate-900 border border-stone-200 dark:border-slate-800 rounded-lg shadow-sm hover:shadow-md transition-shadow min-w-0">
                        <div class="px-4 py-2 bg-stone-50 dark:bg-slate-800/50 border-b border-stone-100 dark:border-slate-800 flex justify-between items-center">
                            <div class="flex items-center space-x-3">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold text-white ${levelColor}">${level}</span>
                                <span class="text-xs text-stone-500 dark:text-slate-400 font-mono">${date}</span>
                            </div>
                            <span class="text-[10px] text-stone-400 dark:text-slate-500 font-mono bg-stone-100 dark:bg-slate-800 px-2 rounded">${env}</span>
                        </div>
                        
                        <div class="p-4 min-w-0">
                            <div class="text-xs text-stone-800 dark:text-slate-300 font-mono whitespace-pre-wrap break-words leading-relaxed">${escapeHtml(mainMessage.trim())}</div>
                            
                            ${stackTrace ? `
                            <details class="mt-3 group">
                                <summary class="text-[10px] text-indigo-600 dark:text-indigo-400 cursor-pointer hover:underline focus:outline-none flex items-center select-none w-fit">
                                    <svg class="w-3 h-3 mr-1 transition-transform group-open:rotate-90 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    View Stack Trace
                                </summary>
                                <div class="mt-2 bg-stone-100 dark:bg-[#0b1120] rounded p-3 border border-stone-200 dark:border-slate-800 w-full overflow-hidden">
                                     <div class="overflow-x-auto max-w-full">
                                        <pre class="text-[10px] text-stone-600 dark:text-slate-400 font-mono leading-relaxed whitespace-pre">${escapeHtml(stackTrace.trim())}</pre>
                                     </div>
                                </div>
                            </details>
                            ` : ''}
                        </div>
                    </div>
                `;
            }
            
            html += '</div>';

            if(entryCount === 0) {
                 contentArea.innerHTML = `<pre class="p-4 text-xs font-mono text-slate-300 whitespace-pre-wrap">${escapeHtml(raw)}</pre>`;
            } else {
                 contentArea.innerHTML = html;
                 contentArea.scrollTop = contentArea.scrollHeight;
            }
        } else {
             contentArea.innerHTML = `<div class="p-4 text-red-500">Error: ${result.message}</div>`;
        }
    } catch (e) {
        contentArea.innerHTML = '<div class="p-4 text-red-500">Failed to load content</div>';
    }
}

function escapeHtml(text) {
    if(!text) return '';
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

async function downloadLogFile(filename) {
    const originalText = document.getElementById('downloadLink').innerHTML;
    document.getElementById('downloadLink').innerHTML = 'Downloading...';
    
    try {
        const response = await fetch(`${SYSTEM_LOGS_API}/${filename}/download`, {
             headers: { 'Authorization': `Bearer ${auth_token}` }
        });
        
        if(!response.ok) throw new Error("Download failed");
        
        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
    } catch(e) {
        alert("Download failed");
    } finally {
        document.getElementById('downloadLink').innerHTML = originalText;
    }
}
</script>
@endsection
