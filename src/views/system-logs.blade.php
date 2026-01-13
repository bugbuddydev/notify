@extends('slack-notifier::layouts.app')

@section('content')
<div class="h-[calc(100vh-8rem)] flex flex-col md:flex-row gap-6">
    <!-- Sidebar: File List -->
    <div class="w-full md:w-1/4 bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 flex flex-col overflow-hidden">
        <div class="p-4 border-b border-stone-200 dark:border-slate-700 bg-stone-50 dark:bg-slate-800/50">
            <h2 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Log Files</h2>
            <p class="text-xs text-stone-500 dark:text-slate-400 mt-1">Found in storage/logs</p>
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
    <div class="w-full md:w-3/4 bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 flex flex-col overflow-hidden">
        <div class="p-4 border-b border-stone-200 dark:border-slate-700 flex justify-between items-center bg-stone-50 dark:bg-slate-800/50">
            <div>
                 <h2 class="text-lg font-semibold text-stone-900 dark:text-slate-100" id="currentFilename">Select a file</h2>
                 <p class="text-xs text-stone-500 dark:text-slate-400" id="currentFileSize"></p>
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
        <div class="flex-1 overflow-auto bg-slate-900 text-slate-300 p-4 font-mono text-xs leading-relaxed" id="logContentArea">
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

async function loadLogFiles() {
    const listEl = document.getElementById('logFileList');
    try {
        const response = await fetch(`${SYSTEM_LOGS_API}/files`, {
            headers: { 'Authorization': `Bearer ${auth_token}` }
        });
        const result = await response.json();
        
        if(result.success) {
            listEl.innerHTML = '';
            // Sort by modified desc just in case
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
            // Escape HTML and highlight log levels
            let safeContent = result.data.content
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;");
            
            // Simple syntax highlighting for logs
            safeContent = safeContent.replace(/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] ([a-zA-Z0-9_\.]+)\.([A-Z]+):/g, 
                '<span class="text-stone-500">[$1]</span> $2.<span class="$3 font-bold">$3</span>:');
            
            // Add colors for levels
            safeContent = safeContent.replace(/class="ERROR/g, 'class="text-red-500');
            safeContent = safeContent.replace(/class="WARNING/g, 'class="text-amber-500');
            safeContent = safeContent.replace(/class="INFO/g, 'class="text-blue-400');
            safeContent = safeContent.replace(/class="DEBUG/g, 'class="text-stone-400');
            safeContent = safeContent.replace(/class="CRITICAL/g, 'class="text-red-600 font-extrabold');
            safeContent = safeContent.replace(/class="EMERGENCY/g, 'class="text-purple-500 font-extrabold');

            contentArea.innerHTML = `<pre class="text-[11px] leading-relaxed whitespace-pre-wrap font-mono font-normal">${safeContent}</pre>`;
            
            // Scroll to bottom
            contentArea.scrollTop = contentArea.scrollHeight;
        } else {
             contentArea.innerHTML = `<div class="p-4 text-red-500">Error: ${result.message}</div>`;
        }
    } catch (e) {
        contentArea.innerHTML = '<div class="p-4 text-red-500">Failed to load content</div>';
    }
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
