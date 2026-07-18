<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure IPTV Admin Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    
    <style>
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #0ea5e9; }
        .sortable-ghost { opacity: 0.4; background-color: #27272a !important; }
    </style>
</head>
<body class="bg-zinc-950 text-slate-100 font-sans min-h-screen p-4 md:p-8">

    <header class="max-w-6xl mx-auto mb-8 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="bg-gradient-to-r from-amber-500 to-red-600 p-3 rounded-xl shadow-lg shadow-red-500/10">
                <i data-lucide="shield-alert" class="w-6 h-6 text-white"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-400 bg-clip-text text-transparent">SECURE IPTV PORTAL</h1>
                <p class="text-xs text-zinc-400">Database Channels Administration Panel</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="index.html" class="flex items-center gap-2 bg-zinc-900 hover:bg-zinc-800 text-slate-300 text-xs font-semibold px-4 py-2.5 rounded-lg border border-zinc-800 transition-all">
                <i data-lucide="tv" class="w-4 h-4"></i>
                Player
            </a>
            <a href="logout.php" class="flex items-center gap-2 bg-red-950/40 hover:bg-red-900 border border-red-800/50 text-red-400 text-xs font-semibold px-4 py-2.5 rounded-lg transition-all">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                Sign Out
            </a>
        </div>
    </header>

    <main class="max-w-6xl mx-auto space-y-6">
        
        <!-- STATUS COUNTERS -->
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-zinc-900 p-4 rounded-xl border border-zinc-800 flex items-center justify-between">
                <div>
                    <p class="text-xs text-zinc-400 font-medium uppercase tracking-wider">Total Channels</p>
                    <h3 id="adminTotalCount" class="text-2xl font-bold text-sky-400 mt-1">0</h3>
                </div>
                <div class="bg-sky-500/10 p-3 rounded-lg text-sky-400">
                    <i data-lucide="database" class="w-6 h-6"></i>
                </div>
            </div>
            <div class="bg-zinc-900 p-4 rounded-xl border border-zinc-800 flex items-center justify-between">
                <div>
                    <p class="text-xs text-zinc-400 font-medium uppercase tracking-wider">Online / Active</p>
                    <h3 id="adminOnlineCount" class="text-2xl font-bold text-emerald-400 mt-1">0</h3>
                </div>
                <div class="bg-emerald-500/10 p-3 rounded-lg text-emerald-400">
                    <i data-lucide="check-circle" class="w-6 h-6"></i>
                </div>
            </div>
            <div class="bg-zinc-900 p-4 rounded-xl border border-zinc-800 flex items-center justify-between">
                <div>
                    <p class="text-xs text-zinc-400 font-medium uppercase tracking-wider">Offline / Down</p>
                    <h3 id="adminOfflineCount" class="text-2xl font-bold text-red-500 mt-1">0</h3>
                </div>
                <div class="bg-red-500/10 p-3 rounded-lg text-red-400">
                    <i data-lucide="x-circle" class="w-6 h-6"></i>
                </div>
            </div>
        </section>

        <!-- DYNAMIC IMPORT & CREATION GATEWAY -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <div class="bg-zinc-900 p-5 rounded-xl border border-zinc-800 lg:col-span-7 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-200 flex items-center gap-2">
                        <i data-lucide="file-text" class="w-4 h-4 text-emerald-400"></i>
                        Import M3U Playlist (Dynamic)
                    </h3>
                    <span class="text-[10px] text-zinc-500">M3U File or Plain Text Content</span>
                </div>
                
                <div class="flex border-b border-zinc-800 text-xs">
                    <button onclick="switchImportTab('file')" id="tabBtnFile" class="py-2 px-4 border-b-2 border-sky-500 text-sky-400 font-semibold focus:outline-none flex items-center gap-1.5">
                        <i data-lucide="file" class="w-3.5 h-3.5"></i>
                        Upload M3U File
                    </button>
                    <button onclick="switchImportTab('text')" id="tabBtnText" class="py-2 px-4 border-b-2 border-transparent text-zinc-400 hover:text-slate-200 font-semibold focus:outline-none flex items-center gap-1.5">
                        <i data-lucide="align-left" class="w-3.5 h-3.5"></i>
                        Paste Raw Text
                    </button>
                </div>

                <div id="importFileContainer" class="space-y-3 py-2">
                    <div class="border-2 border-dashed border-zinc-800 rounded-lg p-6 flex flex-col items-center justify-center bg-zinc-950 hover:border-sky-500/50 transition duration-200 relative">
                        <input type="file" id="m3uFileInput" accept=".m3u,.m3u8" class="absolute inset-0 opacity-0 cursor-pointer" onchange="handleFileSelected()">
                        <i data-lucide="upload-cloud" class="w-10 h-10 text-zinc-500 mb-2"></i>
                        <p id="m3uFileName" class="text-xs text-zinc-400 text-center font-medium">Drag & Drop or Click to browse .m3u file</p>
                    </div>
                </div>

                <div id="importTextContainer" class="hidden space-y-3 py-2">
                    <textarea id="adminM3uInput" rows="5" placeholder="#EXTM3U&#10;#EXTINF:-1 tvg-logo=&quot;&quot; group-title=&quot;News&quot;,Sample News Channel&#10;https://example.com/stream.m3u8" class="w-full bg-zinc-950 border border-zinc-800 focus:border-sky-500 rounded-lg p-2.5 text-xs text-slate-300 font-mono focus:outline-none transition-all"></textarea>
                </div>

                <div class="flex justify-end">
                    <button onclick="processM3uImport()" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold px-5 py-2.5 rounded-lg transition-all shadow-md flex items-center gap-2">
                        <i data-lucide="file-up" class="w-4 h-4"></i>
                        Parse & Append Playlist
                    </button>
                </div>
            </div>

            <!-- MANUAL CHANNEL INSERT / EDIT FORM -->
            <div class="bg-zinc-900 p-5 rounded-xl border border-zinc-800 lg:col-span-5 space-y-3 relative">
                <h3 id="formTitle" class="text-sm font-bold text-slate-200 flex items-center gap-2">
                    <i data-lucide="plus-circle" class="w-4 h-4 text-sky-400"></i>
                    Add / Edit Stream (HLS or DASH)
                </h3>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" id="adminAddName" placeholder="Channel Name" class="col-span-2 bg-zinc-950 border border-zinc-800 focus:border-sky-500 rounded-md p-2 text-xs text-slate-200 focus:outline-none">
                    <input type="text" id="adminAddUrl" placeholder="Link (e.g. https://.../stream.m3u8 or .mpd)" class="col-span-2 bg-zinc-950 border border-zinc-800 focus:border-sky-500 rounded-md p-2 text-xs text-slate-200 focus:outline-none">
                    <input type="text" id="adminAddGroup" placeholder="Group / Category" class="bg-zinc-950 border border-zinc-800 focus:border-sky-500 rounded-md p-2 text-xs text-slate-200 focus:outline-none">
                    <input type="text" id="adminAddLogo" placeholder="Logo Link (Optional)" class="bg-zinc-950 border border-zinc-800 focus:border-sky-500 rounded-md p-2 text-xs text-slate-200 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2">
                    <button id="cancelEditBtn" onclick="cancelEdit()" class="hidden bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-semibold px-4 py-2.5 rounded-lg transition-all shadow-md">
                        Cancel
                    </button>
                    <button id="adminSaveBtn" onclick="saveAdminSingleChannel()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold px-4 py-2.5 rounded-lg transition-all shadow-md">
                        Add Channel
                    </button>
                </div>
            </div>
        </section>

        <!-- LIVE CHANNELS TABLE -->
        <section class="bg-zinc-900 rounded-xl border border-zinc-800 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-100 flex items-center gap-2">
                        <i data-lucide="database" class="w-4 h-4 text-sky-400"></i>
                        Live Channels Database
                    </h3>
                    <p class="text-xs text-zinc-400 mt-1">Drag channels to reorder. Review active links and sync changes permanently.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="verifyAllChannels()" class="bg-amber-600 hover:bg-amber-500 text-white text-xs font-semibold px-3 py-2 rounded-lg transition-all flex items-center gap-1.5 shadow-md">
                        <i data-lucide="activity" class="w-3.5 h-3.5 animate-pulse"></i>
                        Verify All links
                    </button>
                    <button onclick="saveDatabaseState()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold px-3 py-2 rounded-lg transition-all flex items-center gap-1.5 shadow-md">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        Save & Sync Database
                    </button>
                    <button onclick="confirmReset()" class="bg-red-950 hover:bg-red-900 border border-red-800 text-red-400 text-xs font-semibold px-3 py-2 rounded-lg transition-all flex items-center gap-1.5">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                        Reset All
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-zinc-800 text-zinc-400 text-[10px] uppercase font-bold tracking-wider">
                            <th class="pb-3 w-8"></th>
                            <th class="pb-3 pl-2">Channel Name</th>
                            <th class="pb-3">Category / Group</th>
                            <th class="pb-3">Stream Address (URL)</th>
                            <th class="pb-3 text-center">Status</th>
                            <th class="pb-3 text-right pr-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminTableBody" class="text-xs divide-y divide-zinc-800/50">
                        <!-- Populated dynamically via JavaScript -->
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <!-- TOAST NOTIFICATIONS -->
    <div id="toast" class="fixed bottom-4 right-4 z-50 transform translate-y-12 opacity-0 bg-zinc-900 border border-zinc-800 shadow-2xl rounded-lg p-3 flex items-center gap-2 transition-all duration-300 max-w-xs">
        <div id="toastIconBg" class="bg-emerald-500/10 p-1.5 rounded text-emerald-400">
            <i id="toastIcon" data-lucide="check-circle-2" class="w-4 h-4"></i>
        </div>
        <div>
            <p id="toastMessage" class="text-xs font-semibold text-slate-200">Success!</p>
        </div>
    </div>

    <!-- CONFIRMATION DIALOG -->
    <div id="confirmModal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl w-full max-w-sm p-5 shadow-2xl">
            <div class="flex items-start gap-3">
                <div class="bg-red-500/10 p-2 rounded-lg text-red-500 shrink-0">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-100">Are you sure?</h3>
                    <p id="confirmDesc" class="text-xs text-zinc-400 mt-1">This will modify active data settings in your live database.</p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 mt-5">
                <button onclick="closeConfirmModal()" class="px-3 py-1.5 bg-zinc-800 hover:bg-zinc-700 text-slate-300 text-[11px] font-semibold rounded-md transition-all">Cancel</button>
                <button id="confirmProceedBtn" class="px-3 py-1.5 bg-red-600 hover:bg-red-500 text-white text-[11px] font-semibold rounded-md transition-all">Proceed</button>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT APP LOGIC -->
    <script>
        let channels = [];
        let editingIndex = null; // Gidugang para sa Edit function
        let currentImportTab = 'file';
        let sortableTable = null; 

        window.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
            loadChannelsFromDatabase();

            const tbody = document.getElementById('adminTableBody');
            sortableTable = new Sortable(tbody, {
                animation: 150,
                handle: '.drag-handle',
                ghostClass: 'sortable-ghost',
                onEnd: function (evt) {
                    const movedItem = channels.splice(evt.oldIndex, 1)[0];
                    channels.splice(evt.newIndex, 0, movedItem);
                    renderAdminTable(); 
                    showToast("Channel order changed! Click 'Save & Sync' to finalize.", "info");
                }
            });
        });

        function switchImportTab(tab) {
            currentImportTab = tab;
            const fileBtn = document.getElementById('tabBtnFile');
            const textBtn = document.getElementById('tabBtnText');
            const fileContainer = document.getElementById('importFileContainer');
            const textContainer = document.getElementById('importTextContainer');

            if (tab === 'file') {
                fileBtn.className = "py-2 px-4 border-b-2 border-sky-500 text-sky-400 font-semibold focus:outline-none flex items-center gap-1.5";
                textBtn.className = "py-2 px-4 border-b-2 border-transparent text-zinc-400 hover:text-slate-200 font-semibold focus:outline-none flex items-center gap-1.5";
                fileContainer.classList.remove('hidden');
                textContainer.classList.add('hidden');
            } else {
                fileBtn.className = "py-2 px-4 border-b-2 border-transparent text-zinc-400 hover:text-slate-200 font-semibold focus:outline-none flex items-center gap-1.5";
                textBtn.className = "py-2 px-4 border-b-2 border-sky-500 text-sky-400 font-semibold focus:outline-none flex items-center gap-1.5";
                fileContainer.classList.add('hidden');
                textContainer.classList.remove('hidden');
            }
        }

        function handleFileSelected() {
            const fileInput = document.getElementById('m3uFileInput');
            const fileNameLabel = document.getElementById('m3uFileName');
            if (fileInput.files.length > 0) {
                fileNameLabel.innerText = `Selected: ${fileInput.files[0].name}`;
                fileNameLabel.className = "text-xs text-sky-400 text-center font-bold";
            } else {
                fileNameLabel.innerText = "Drag & Drop or Click to browse .m3u file";
                fileNameLabel.className = "text-xs text-zinc-400 text-center font-medium";
            }
        }

        async function processM3uImport() {
            if (currentImportTab === 'file') {
                const fileInput = document.getElementById('m3uFileInput');
                const file = fileInput.files[0];
                if (!file) {
                    showToast("Please choose an M3U file to upload.", "error");
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    const rawText = e.target.result;
                    parseM3uTextAndAppend(rawText);
                };
                reader.readAsText(file);
            } else {
                const rawText = document.getElementById('adminM3uInput').value.trim();
                if (!rawText) {
                    showToast("Please paste some plain M3U text inside the textarea.", "error");
                    return;
                }
                parseM3uTextAndAppend(rawText);
            }
        }

        function parseM3uTextAndAppend(text) {
            if (!text.startsWith("#EXTM3U")) {
                showToast("Invalid M3U playlist format. Header must begin with #EXTM3U", "error");
                return;
            }

            const parsedChannels = [];
            const lines = text.split('\n');
            let currentMeta = {};

            for (let i = 0; i < lines.length; i++) {
                const line = lines[i].trim();
                if (!line) continue;

                if (line.startsWith("#EXTINF:")) {
                    currentMeta = {};
                    
                    const lastCommaIdx = line.lastIndexOf(',');
                    if (lastCommaIdx !== -1) {
                        currentMeta.name = line.substring(lastCommaIdx + 1).trim();
                    } else {
                        currentMeta.name = "Imported Channel";
                    }

                    const groupMatch = line.match(/group-title="([^"]+)"/);
                    if (groupMatch) {
                        currentMeta.group = groupMatch[1];
                    } else {
                        currentMeta.group = "Imported List";
                    }

                    const logoMatch = line.match(/tvg-logo="([^"]+)"/);
                    if (logoMatch) {
                        currentMeta.logo = logoMatch[1];
                    } else {
                        currentMeta.logo = `https://placehold.co/100x100/101010/0ea5e9?text=${currentMeta.name.slice(0, 3)}`;
                    }
                } 
                else if (line.length > 0 && !line.startsWith("#")) {
                    if (currentMeta.name) {
                        currentMeta.url = line;
                        currentMeta.favorite = false;
                        currentMeta.status = "Unknown";
                        parsedChannels.push(currentMeta);
                        currentMeta = {};
                    }
                }
            }

            if (parsedChannels.length > 0) {
                channels = [...parsedChannels, ...channels];
                
                document.getElementById('m3uFileInput').value = '';
                document.getElementById('m3uFileName').innerText = "Drag & Drop or Click to browse .m3u file";
                document.getElementById('m3uFileName').className = "text-xs text-zinc-400 text-center font-medium";
                document.getElementById('adminM3uInput').value = '';

                renderAdminTable();
                updateAdminStats();
                showToast(`Successfully parsed ${parsedChannels.length} channels locally! Please click 'Save & Sync' to save them.`, "success");
            } else {
                showToast("No active stream links found inside the M3U content.", "error");
            }
        }

        async function loadChannelsFromDatabase() {
            try {
                const response = await fetch('api.php');
                if (response.ok) {
                    channels = await response.json();
                    renderAdminTable();
                    updateAdminStats();
                } else {
                    showToast("Error loading channels from database", "error");
                }
            } catch (err) {
                showToast("Connection failed to database API.", "error");
            }
        }

        async function saveDatabaseState() {
            try {
                showToast("Saving changes to remote MySQL database...", "info");
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(channels)
                });
                
                if (response.ok) {
                    showToast("Database synchronized successfully!", "success");
                    loadChannelsFromDatabase();
                } else {
                    showToast("Failed to save channels to remote server.", "error");
                }
            } catch (e) {
                showToast("Database server connection timed out.", "error");
            }
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            const toastIcon = document.getElementById('toastIcon');
            const toastIconBg = document.getElementById('toastIconBg');

            toastMessage.innerText = message;
            
            if (type === 'success') {
                toastIconBg.className = "bg-emerald-500/10 p-1.5 rounded text-emerald-400";
                toastIcon.setAttribute('data-lucide', 'check-circle-2');
            } else if (type === 'error') {
                toastIconBg.className = "bg-red-500/10 p-1.5 rounded text-red-400";
                toastIcon.setAttribute('data-lucide', 'x-circle');
            } else if (type === 'info') {
                toastIconBg.className = "bg-sky-500/10 p-1.5 rounded text-sky-400";
                toastIcon.setAttribute('data-lucide', 'info');
            }
            
            lucide.createIcons();
            toast.classList.remove('translate-y-12', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');

            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-12', 'opacity-0');
            }, 3000);
        }

        function updateAdminStats() {
            const total = channels.length;
            const online = channels.filter(c => c.status === "Online").length;
            const offline = channels.filter(c => c.status === "Offline").length;

            document.getElementById('adminTotalCount').innerText = total;
            document.getElementById('adminOnlineCount').innerText = online;
            document.getElementById('adminOfflineCount').innerText = offline;
        }

        function renderAdminTable() {
            const tbody = document.getElementById('adminTableBody');
            tbody.innerHTML = '';

            if (channels.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="py-8 text-center text-zinc-500">No channels stored. Add channels using the panels above.</td></tr>`;
                return;
            }

            channels.forEach((ch, index) => {
                let statusBadge = '';
                if (ch.status === 'Unknown' || !ch.status) {
                    statusBadge = `<span class="bg-zinc-800 text-zinc-400 border border-zinc-700 px-2 py-0.5 rounded-full text-[10px] font-bold">UNCHECKED</span>`;
                } else if (ch.status === 'Checking') {
                    statusBadge = `<span class="bg-amber-950 text-amber-400 border border-amber-800/50 px-2 py-0.5 rounded-full text-[10px] font-bold animate-pulse">CHECKING...</span>`;
                } else if (ch.status === 'Online') {
                    statusBadge = `<span class="bg-emerald-950 text-emerald-400 border border-emerald-800/50 px-2 py-0.5 rounded-full text-[10px] font-bold">🟢 ONLINE</span>`;
                } else if (ch.status === 'Offline') {
                    statusBadge = `<span class="bg-red-950 text-red-400 border border-red-800/50 px-2 py-0.5 rounded-full text-[10px] font-bold">🔴 OFFLINE</span>`;
                }
                
                const categoryBadge = `<span class="bg-sky-900/30 text-sky-400 border border-sky-800/50 px-2 py-1 rounded text-[10px] font-semibold">${ch.group || ch.category || 'Default'}</span>`;

                const tr = document.createElement('tr');
                tr.className = "border-b border-zinc-800/40 hover:bg-zinc-900/30 transition-colors";
                tr.innerHTML = `
                    <td class="py-3 text-zinc-600 drag-handle cursor-move hover:text-sky-400 transition-colors text-center" title="Drag to reorder">
                        <i data-lucide="grip-vertical" class="w-4 h-4 inline-block"></i>
                    </td>
                    <td class="py-3 pl-2 font-bold text-slate-200 truncate max-w-[150px]">${ch.name}</td>
                    <td class="py-3">${categoryBadge}</td>
                    <td class="py-3 font-mono text-zinc-500 truncate max-w-[200px]" title="${ch.url}">${ch.url}</td>
                    <td class="py-3 text-center" id="status-cell-${index}">${statusBadge}</td>
                    <td class="py-3 text-right pr-2 space-x-1 whitespace-nowrap">
                        <button onclick="editChannel(${index})" class="p-1.5 bg-zinc-800 hover:bg-zinc-700 text-sky-400 rounded border border-zinc-700 transition" title="Edit channel">
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                        </button>
                        <button onclick="verifySingleLink(${index})" class="p-1.5 bg-zinc-800 hover:bg-zinc-700 text-amber-500 rounded border border-zinc-700 transition" title="Verify link status">
                            <i data-lucide="activity" class="w-3.5 h-3.5"></i>
                        </button>
                        <button onclick="deleteChannel(${index})" class="p-1.5 bg-zinc-800 hover:bg-zinc-700 text-red-400 rounded border border-zinc-700 transition" title="Remove stream channel">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            });

            lucide.createIcons();
        }

        // BAG-O: Function para ma-edit ang channel
        function editChannel(index) {
            editingIndex = index;
            const ch = channels[index];
            
            document.getElementById('adminAddName').value = ch.name;
            document.getElementById('adminAddUrl').value = ch.url;
            document.getElementById('adminAddGroup').value = ch.group || ch.category || '';
            document.getElementById('adminAddLogo').value = ch.logo || '';
            
            // Usbon ang porma sa button
            const saveBtn = document.getElementById('adminSaveBtn');
            saveBtn.innerText = "Update Channel";
            saveBtn.classList.remove('bg-sky-600', 'hover:bg-sky-500');
            saveBtn.classList.add('bg-amber-600', 'hover:bg-amber-500');
            
            document.getElementById('cancelEditBtn').classList.remove('hidden');
            
            // Pa-scroll padulong sa form
            document.getElementById('formTitle').scrollIntoView({ behavior: 'smooth' });
        }

        // BAG-O: Function para ma-cancel ang pag-edit
        function cancelEdit() {
            editingIndex = null;
            document.getElementById('adminAddName').value = '';
            document.getElementById('adminAddUrl').value = '';
            document.getElementById('adminAddGroup').value = '';
            document.getElementById('adminAddLogo').value = '';

            const saveBtn = document.getElementById('adminSaveBtn');
            saveBtn.innerText = "Add Channel";
            saveBtn.classList.remove('bg-amber-600', 'hover:bg-amber-500');
            saveBtn.classList.add('bg-sky-600', 'hover:bg-sky-500');
            
            document.getElementById('cancelEditBtn').classList.add('hidden');
        }

        function saveAdminSingleChannel() {
            const name = document.getElementById('adminAddName').value.trim();
            const url = document.getElementById('adminAddUrl').value.trim();
            const group = document.getElementById('adminAddGroup').value.trim() || 'Custom';
            const logo = document.getElementById('adminAddLogo').value.trim() || `https://placehold.co/100x100/101010/0ea5e9?text=${name.slice(0, 3)}`;

            if (!name || !url) {
                showToast("Please provide both channel name and stream URL.", "error");
                return;
            }

            if (editingIndex !== null) {
                // Kon nag-Edit
                channels[editingIndex] = { ...channels[editingIndex], name, url, group, logo, status: "Unknown" };
                showToast(`'${name}' has been updated! Remember to click 'Save & Sync'.`, "success");
                cancelEdit(); // I-reset ang form inig human edit
            } else {
                // Kon nag-Add bago
                const newChannel = { name, url, group, logo, favorite: false, status: "Unknown" };
                channels.unshift(newChannel);
                showToast(`${name} added! Remember to click 'Save & Sync'.`, "success");
                
                // Clear entry forms
                document.getElementById('adminAddName').value = '';
                document.getElementById('adminAddUrl').value = '';
                document.getElementById('adminAddGroup').value = '';
                document.getElementById('adminAddLogo').value = '';
            }

            renderAdminTable();
            updateAdminStats();
        }

        function deleteChannel(index) {
            const name = channels[index].name;
            showConfirm(`Are you sure you want to delete '${name}'?`, () => {
                channels.splice(index, 1);
                
                // Kon ang gi-delete kay mao ang gi-edit karon, i-cancel ang edit
                if (editingIndex === index) { cancelEdit(); }
                
                renderAdminTable();
                updateAdminStats();
                showToast(`Removed '${name}' locally. Remember to click 'Save & Sync'.`, "info");
            });
        }

        async function verifySingleLink(index) {
            if (index < 0 || index >= channels.length) return;

            const ch = channels[index];
            ch.status = "Checking";
            renderAdminTable();

            const statusCell = document.getElementById(`status-cell-${index}`);
            statusCell.innerHTML = `<span class="bg-amber-950 text-amber-400 border border-amber-800/50 px-2 py-0.5 rounded-full text-[10px] font-bold animate-pulse">CHECKING...</span>`;

            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 5000);

            try {
                await fetch(ch.url, {
                    method: 'GET',
                    mode: 'no-cors',
                    signal: controller.signal
                });
                
                clearTimeout(timeoutId);
                ch.status = "Online";
                showToast(`Connection validated for ${ch.name}`, "success");
            } catch (err) {
                clearTimeout(timeoutId);
                ch.status = "Offline";
                showToast(`Failed connecting to ${ch.name}`, "error");
            }

            renderAdminTable();
            updateAdminStats();
        }

        async function verifyAllChannels() {
            if (channels.length === 0) {
                showToast("No channels to verify.", "error");
                return;
            }

            showToast("Verifying connections... Please wait...", "info");
            channels.forEach(ch => ch.status = "Checking");
            renderAdminTable();

            const promises = channels.map(async (ch, index) => {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 5000);

                try {
                    await fetch(ch.url, {
                        method: 'GET',
                        mode: 'no-cors',
                        signal: controller.signal
                    });
                    clearTimeout(timeoutId);
                    ch.status = "Online";
                } catch (err) {
                    clearTimeout(timeoutId);
                    ch.status = "Offline";
                }
            });

            await Promise.all(promises);
            renderAdminTable();
            updateAdminStats();
            showToast("Channels verification task completed!", "success");
        }

        function confirmReset() {
            showConfirm("Are you sure you want to reset everything back to the default list?", async () => {
                channels = [];
                await saveDatabaseState();
                showToast("Channels database reset!", "info");
            });
        }

        let onConfirmAction = null;
        function showConfirm(desc, onConfirm) {
            document.getElementById('confirmDesc').innerText = desc;
            document.getElementById('confirmModal').classList.remove('hidden');
            onConfirmAction = onConfirm;
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').classList.add('hidden');
            onConfirmAction = null;
        }

        document.getElementById('confirmProceedBtn').addEventListener('click', () => {
            if (onConfirmAction) onConfirmAction();
            closeConfirmModal();
        });
    </script>
</body>
</html>