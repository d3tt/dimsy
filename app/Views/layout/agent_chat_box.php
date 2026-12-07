<style>
    @keyframes dyTuing {
        0%, 100% { transform: translateY(0) scale(1.08, 0.92); }
        18%      { transform: translateY(-3px) scale(0.95, 1.06); }
        48%      { transform: translateY(-16px) scale(0.98, 1.03); }
        82%      { transform: translateY(0) scale(1.09, 0.91); }
    }
    @keyframes dyTuingShadow {
        0%, 100% { transform: scaleX(1.1); opacity: 0.30; }
        48%      { transform: scaleX(0.58); opacity: 0.12; }
    }
    @keyframes dycMsgIn {
        from { opacity: 0; transform: translateY(8px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes dycChipIn {
        from { opacity: 0; transform: translateY(5px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .dyc-card {
        margin-top: 22px;
        background: #ffffff;
        border: 1px solid #efe5d8;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(28, 25, 23, 0.04);
        display: flex;
        flex-direction: column;
        max-height: calc(100vh - 104px);
    }

    /* Header Chat Lebih Ringkas */
    .dyc-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 14px;
        background: #fcfaf8;
        border-bottom: 1px solid #f5eee6;
        flex-wrap: nowrap;
    }
    .dyc-head-left {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
    }
    .dyc-avatar {
        width: 28px;
        height: 28px;
        border-radius: 9px;
        background: #fff3eb;
        border: 1px solid #fed7aa;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .dyc-avatar img {
        width: 20px;
        height: 20px;
        object-fit: contain;
        transform-origin: center bottom;
    }
    .dyc-head:hover .dyc-avatar img {
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .dyc-title {
        font-size: 0.83rem;
        font-weight: 700;
        color: #1c1917;
        margin: 0;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .dyc-sub {
        font-size: 0.67rem;
        color: #78716c;
        margin-top: 2px;
        line-height: 1.3;
    }

    .dyc-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.65rem;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 50px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .dyc-status-pill.is-locked {
        background: #fff7ed;
        color: #c2410c;
        border: 1px solid #fed7aa;
    }
    .dyc-status-pill.is-ready {
        background: #e6f7f1;
        color: #047857;
        border: 1px solid #86dfc1;
    }

    .dyc-lock-banner {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        background: #fffaf5;
        border-bottom: 1px solid #f5eee6;
        font-size: 0.76rem;
        color: #57534e;
        line-height: 1.45;
    }
    .dyc-lock-ico {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: #ffedd5;
        color: #c2410c;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        flex-shrink: 0;
    }
    .dyc-lock-banner strong { color: #1c1917; }

    /* Bar Konteks Aktif Ringkas (Maks 2 Baris) */
    .dyc-ctx-bar {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        padding: 6px 14px;
        background: #f2fbf7;
        border-bottom: 1px solid #d1f2e4;
        font-size: 0.68rem;
        color: #065f46;
        line-height: 1.35;
    }
    .dyc-ctx-bar i {
        color: #047857;
        flex-shrink: 0;
        margin-top: 2px;
        font-size: 0.72rem;
    }
    #dycCtxText {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .dyc-ctx-bar[hidden], .dyc-lock-banner[hidden] { display: none !important; }

    .dyc-messages {
        padding: 14px 14px;
        flex: 1 1 auto;
        min-height: 180px;
        overflow-y: auto;
        overscroll-behavior: contain;
        scroll-behavior: smooth;
        display: flex;
        flex-direction: column;
        gap: 11px;
        background: #fffefd;
    }
    .dyc-messages:empty { display: none; }
    .dyc-messages::-webkit-scrollbar { width: 5px; }
    .dyc-messages::-webkit-scrollbar-thumb { background: #eadbc9; border-radius: 10px; }

    .dyc-msg {
        display: flex;
        align-items: flex-end;
        gap: 8px;
        max-width: 94%;
        animation: dycMsgIn 0.24s ease-out forwards;
    }
    .dyc-msg.is-user {
        align-self: flex-end;
        flex-direction: row-reverse;
        max-width: 86%;
    }
    .dyc-msg.is-bot {
        align-self: flex-start;
        width: 100%;
    }
    .dyc-bot-mini {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: #fff3eb;
        border: 1px solid #fed7aa;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .dyc-bot-mini img {
        width: 18px;
        height: 18px;
        object-fit: contain;
    }

    .dyc-bubble {
        padding: 10px 13px;
        border-radius: 15px;
        font-size: 0.8rem;
        line-height: 1.54;
        color: #1c1917;
        overflow-wrap: break-word;
        min-width: 0;
        flex: 1;
    }
    .dyc-msg.is-user .dyc-bubble {
        flex: 0 1 auto;
        background: linear-gradient(135deg, #c81e1e 0%, #ea580c 70%, #f59e0b 100%);
        color: #ffffff;
        border-bottom-right-radius: 5px;
    }
    .dyc-msg.is-bot .dyc-bubble {
        background: #fcfaf8;
        border: 1px solid #efe5d8;
        border-bottom-left-radius: 5px;
    }
    .dyc-bubble p { margin: 0 0 7px 0; }
    .dyc-bubble p:last-child { margin-bottom: 0; }

    /* Kotak Tabel Anti-Potong + Tombol Perbesar */
    .dyc-tbl-box {
        margin: 9px 0;
        border: 1px solid #efe5d8;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
        animation: dycMsgIn 0.25s ease-out forwards;
    }
    .dyc-tbl-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 6px 10px;
        background: #fff8f1;
        border-bottom: 1px solid #f5e6d8;
    }
    .dyc-tbl-hint {
        font-size: 0.69rem;
        font-weight: 600;
        color: #9a3412;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .dyc-tbl-expand-btn {
        border: 1px solid #fed7aa;
        background: #ffffff;
        color: #c2410c;
        font-size: 0.69rem;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 50px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .dyc-tbl-expand-btn:hover {
        background: #ea580c;
        border-color: #ea580c;
        color: #ffffff;
    }

    .dyc-tbl-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .dyc-tbl-wrap::-webkit-scrollbar { height: 5px; }
    .dyc-tbl-wrap::-webkit-scrollbar-thumb { background: #e7d7c5; border-radius: 10px; }

    .dyc-tbl {
        width: max-content;
        min-width: 100%;
        border-collapse: collapse;
        font-size: 0.74rem;
        background: #ffffff;
    }
    .dyc-tbl th {
        text-align: left;
        padding: 7px 10px;
        background: #fff3eb;
        color: #9a3412;
        font-weight: 600;
        border-bottom: 1px solid #fed7aa;
        white-space: nowrap;
        word-break: normal;
    }
    .dyc-tbl td {
        padding: 7px 10px;
        border-bottom: 1px solid #f5eee6;
        color: #292524;
        white-space: nowrap;
        word-break: normal;
        vertical-align: top;
    }
    .dyc-tbl td:first-child {
        white-space: normal;
        min-width: 125px;
        max-width: 190px;
        font-weight: 500;
    }
    .dyc-tbl tr:last-child td { border-bottom: none; }

    /* Modal Perbesar Tabel */
    .dyc-tbl-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10600;
        background: rgba(28, 25, 23, 0.45);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .dyc-tbl-modal-backdrop[hidden] { display: none !important; }
    .dyc-tbl-modal-panel {
        width: min(860px, 95vw);
        max-height: 82vh;
        background: #ffffff;
        border: 1px solid #efe5d8;
        border-radius: 20px;
        box-shadow: 0 24px 60px rgba(28, 25, 23, 0.22);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: dycMsgIn 0.18s ease-out forwards;
    }
    .dyc-tbl-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 20px;
        background: #fcfaf8;
        border-bottom: 1px solid #f1ece6;
    }
    .dyc-tbl-modal-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #1c1917;
    }
    .dyc-tbl-modal-close {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 1px solid #e7e2dc;
        background: #ffffff;
        color: #57534e;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .dyc-tbl-modal-close:hover { background: #fee2e2; border-color: #fecaca; color: #b91c1c; }
    .dyc-tbl-modal-body {
        padding: 16px 20px 20px;
        overflow: auto;
    }
    .dyc-tbl-modal-body .dyc-tbl {
        width: 100%;
        font-size: 0.83rem;
    }
    .dyc-tbl-modal-body .dyc-tbl th,
    .dyc-tbl-modal-body .dyc-tbl td {
        padding: 10px 14px;
    }
    .dyc-tbl-modal-body .dyc-tbl td:first-child {
        max-width: none;
    }

    /* Gelembung Loading Dimsy Tuing-Tuing */
    .dyc-loading-bubble {
        display: inline-flex;
        align-items: center;
        gap: 11px;
        padding: 10px 15px;
        border-radius: 16px;
        border-bottom-left-radius: 5px;
        background: #fcfaf8;
        border: 1px solid #fed7aa;
    }
    .dyc-tuing-stage {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        height: 44px;
        width: 34px;
        flex-shrink: 0;
    }
    .dyc-tuing-img {
        width: 30px;
        height: 30px;
        object-fit: contain;
        transform-origin: center bottom;
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
        will-change: transform;
    }
    .dyc-tuing-shadow {
        width: 20px;
        height: 5px;
        margin-top: 2px;
        border-radius: 50%;
        background: rgba(234, 88, 12, 0.22);
        animation: dyTuingShadow 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .dyc-loading-text {
        font-size: 0.78rem;
        font-weight: 500;
        color: #78716c;
    }

    /* Saran Pertanyaan Lebih Kecil & Rapi */
    .dyc-saran-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        padding: 7px 12px 6px 12px;
        background: #ffffff;
        border-top: 1px solid #f7f1ea;
    }
    .dyc-saran-wrap:empty { display: none; }
    .dyc-saran-chip {
        border: 1px solid #efe5d8;
        background: #fcfaf8;
        color: #44403c;
        font-size: 0.67rem;
        padding: 4px 9px;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.15s ease;
        text-align: left;
        line-height: 1.28;
        animation: dycChipIn 0.22s ease-out forwards;
    }
    .dyc-saran-chip:hover {
        border-color: #fb923c;
        background: #fff7ed;
        color: #c2410c;
    }

    .dyc-form {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border-top: 1px solid #f5eee6;
        background: #ffffff;
    }
    .dyc-input {
        flex: 1;
        font-size: 0.8rem;
        padding: 9px 14px;
        border: 1px solid #efe5d8;
        border-radius: 50px;
        background: #fdfbf8;
        color: #1c1917;
        outline: none;
        transition: border-color 0.16s ease, background 0.16s ease;
    }
    .dyc-input:focus { border-color: #ea580c; background: #ffffff; }
    .dyc-input:disabled { background: #f5f3f0; color: #a8a29e; cursor: not-allowed; }

    .dyc-send-btn {
        border: none;
        border-radius: 50px;
        padding: 9px 14px;
        background: linear-gradient(135deg, #c81e1e 0%, #ea580c 55%, #f59e0b 100%);
        color: #ffffff;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        transition: opacity 0.16s ease;
    }
    .dyc-send-btn:hover:not(:disabled) { opacity: 0.92; }
    .dyc-send-btn:disabled { background: #e7e2dc; color: #a8a29e; cursor: not-allowed; }

    @media (max-width: 640px) {
        .dyc-msg { max-width: 98%; }
        .dyc-form { padding: 10px 12px; }
        .dyc-send-btn span { display: none; }
    }
</style>

<section id="dyAgentChatBox" class="dyc-card" aria-label="Kolom Chat Dimsy Agent">
    <div class="dyc-head">
        <div class="dyc-head-left">
            <div class="dyc-avatar">
                <img src="/img/dimsy_mascot.png" alt="Dimsy">
            </div>
            <div style="min-width:0;">
                <h3 id="dycTitle" class="dyc-title">Tanya Dimsy</h3>
                <div id="dycSub" class="dyc-sub">Khusus membahas hasil form di halaman agent ini</div>
            </div>
        </div>
        <span id="dycStatusPill" class="dyc-status-pill is-locked">
            <i class="bi bi-lock-fill"></i>
            <span>Isi form dulu</span>
        </span>
    </div>

    <div id="dycLockBanner" class="dyc-lock-banner">
        <div class="dyc-lock-ico"><i class="bi bi-ui-checks-grid"></i></div>
        <div id="dycLockText">
            Silakan isi dan jalankan form terlebih dahulu sesuai fungsi agent ini agar Dimsy bisa langsung membantu menjawab pertanyaanmu.
        </div>
    </div>

    <div id="dycCtxBar" class="dyc-ctx-bar" hidden>
        <i class="bi bi-check-circle-fill"></i>
        <span id="dycCtxText"></span>
    </div>

    <div id="dycMessages" class="dyc-messages"></div>
    <div id="dycSaranWrap" class="dyc-saran-wrap"></div>

    <form id="dycForm" class="dyc-form" onsubmit="return false;">
        <input id="dycInput" type="text" class="dyc-input"
               placeholder="Isi form di atas terlebih dahulu untuk mulai bertanya ke Dimsy…" disabled autocomplete="off">
        <button id="dycSendBtn" type="submit" class="dyc-send-btn" disabled>
            <i class="bi bi-send-fill"></i>
            <span>Kirim</span>
        </button>
    </form>
</section>

<!-- Modal Perbesar Tabel Chat -->
<div id="dycTableModal" class="dyc-tbl-modal-backdrop" hidden>
    <div class="dyc-tbl-modal-panel" role="dialog" aria-modal="true" aria-label="Tampilan Tabel Penuh">
        <div class="dyc-tbl-modal-head">
            <div class="dyc-tbl-modal-title"><i class="bi bi-table me-1" style="color:#ea580c;"></i> Tampilan Tabel Penuh</div>
            <button type="button" id="dycTableModalClose" class="dyc-tbl-modal-close" title="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div id="dycTableModalBody" class="dyc-tbl-modal-body"></div>
    </div>
</div>

<script>
(() => {
    const store = {
        agentKey: "",
        activeMode: "default",
        modes: {},
    };

    const el = (id) => document.getElementById(id);
    const escHtml = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
    const normQ = (s) => String(s || "").toLowerCase().replace(/[?!.,\"']+/g, "").replace(/\s+/g, " ").trim();

    function shuffleCopy(arr) {
        const out = [...(arr || [])];
        for (let i = out.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [out[i], out[j]] = [out[j], out[i]];
        }
        return out;
    }

    function createModeSession(key, cfg) {
        return {
            key,
            featureKey: cfg.featureKey || "",
            agentName: cfg.agentName || "Agent",
            subtitle: cfg.subtitle || `Khusus diskusi hasil form di ${cfg.agentName || "Agent"}`,
            lockMessage: cfg.lockMessage || `Isi dan jalankan form dulu ya supaya Dimsy bisa menjawab di <strong>${escHtml(cfg.agentName || "Agent")}</strong>.`,
            placeholder: cfg.placeholder || `Tanyakan hasil ${cfg.agentName || "Agent"} di sini…`,
            welcomeMessage: cfg.welcomeMessage || `Halo Owner! Dimsy sudah terima hasil form di ${cfg.agentName || "Agent"}. Ada yang mau kamu tanyakan atau dalami?`,
            defaultPrompts: [...(cfg.prompts || [])],
            unlocked: false,
            busy: false,
            contextSummary: "",
            riwayat: [],
            messages: [],
            currentSaran: [],
            askedSet: new Set(),
        };
    }

    function currentMode() {
        return store.modes[store.activeMode] || null;
    }

    // Pindahkan modal tabel ke body agar tidak terpengaruh posisi sticky sidebar
    const tblModal = el("dycTableModal");
    if (tblModal && tblModal.parentElement !== document.body) {
        document.body.appendChild(tblModal);
    }

    function tutupModalTabel() {
        if (tblModal) tblModal.hidden = true;
    }
    if (tblModal) {
        tblModal.addEventListener("click", (e) => {
            if (e.target === tblModal) tutupModalTabel();
        });
    }
    const closeBtn = el("dycTableModalClose");
    if (closeBtn) closeBtn.addEventListener("click", tutupModalTabel);

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && tblModal && !tblModal.hidden) tutupModalTabel();
    });

    window._dycBukaModalTabel = function (btn) {
        const box = btn.closest(".dyc-tbl-box");
        const tbl = box ? box.querySelector("table") : null;
        if (!tbl || !tblModal) return;
        el("dycTableModalBody").innerHTML = tbl.outerHTML;
        tblModal.hidden = false;
    };

    function parseBlocks(teks) {
        const lines = String(teks || "").split("\n");
        const blocks = [];
        let tableRows = [];

        const flushTable = () => {
            if (!tableRows.length) return;
            const head = tableRows[0];
            const body = tableRows.slice(1);
            const fmtCell = (c) => escHtml(c).replace(/&lt;br\s*\/?&gt;/gi, "<br>");
            const html = `
                <div class="dyc-tbl-box">
                    <div class="dyc-tbl-bar">
                        <span class="dyc-tbl-hint"><i class="bi bi-table"></i> Geser atau perbesar tabel</span>
                        <button type="button" class="dyc-tbl-expand-btn" onclick="window._dycBukaModalTabel(this)">
                            <i class="bi bi-arrows-fullscreen"></i>
                            <span>Perbesar</span>
                        </button>
                    </div>
                    <div class="dyc-tbl-wrap">
                        <table class="dyc-tbl">
                            <thead><tr>${head.map((c) => `<th>${escHtml(c)}</th>`).join("")}</tr></thead>
                            <tbody>${body.map((r) => `<tr>${r.map((c) => `<td>${fmtCell(c)}</td>`).join("")}</tr>`).join("")}</tbody>
                        </table>
                    </div>
                </div>
            `;
            blocks.push({ type: "table", html });
            tableRows = [];
        };

        for (const raw of lines) {
            const s = raw.trim();
            if (s.startsWith("|") && s.endsWith("|") && s.split("|").length >= 4) {
                if (/^\|[\s:\-|]+\|$/.test(s)) continue;
                const cells = s.slice(1, -1).split("|").map((c) => c.trim());
                tableRows.push(cells);
            } else {
                flushTable();
                if (s !== "") blocks.push({ type: "p", text: s });
            }
        }
        flushTable();
        return blocks.length ? blocks : [{ type: "p", text: String(teks || "") }];
    }

    function scrollSmoothToEl(targetEl) {
        const box = el("dycMessages");
        if (!box || !targetEl) return;
        const targetTop = Math.max(0, targetEl.offsetTop - 10);
        box.scrollTo({ top: targetTop, behavior: "smooth" });
    }

    function buildMsgNode(role, teks) {
        const div = document.createElement("div");
        div.className = "dyc-msg " + (role === "user" ? "is-user" : "is-bot");
        if (role === "user") {
            div.innerHTML = `<div class="dyc-bubble">${escHtml(teks)}</div>`;
        } else {
            const blocks = parseBlocks(teks);
            const bodyHtml = blocks.map((b) => (b.type === "table" ? b.html : `<p>${escHtml(b.text)}</p>`)).join("");
            div.innerHTML = `
                <div class="dyc-bot-mini"><img src="/img/dimsy_mascot.png" alt="Dimsy"></div>
                <div class="dyc-bubble">${bodyHtml}</div>
            `;
        }
        return div;
    }

    function buildLoadingNode() {
        const div = document.createElement("div");
        div.id = "dycLoadingNode";
        div.className = "dyc-msg is-bot";
        div.innerHTML = `
            <div class="dyc-loading-bubble" role="status" aria-live="polite">
                <div class="dyc-tuing-stage">
                    <img src="/img/dimsy_mascot.png" alt="Dimsy" class="dyc-tuing-img">
                    <span class="dyc-tuing-shadow"></span>
                </div>
                <span class="dyc-loading-text">Sebentar ya, Dimsy cek dulu…</span>
            </div>
        `;
        return div;
    }

    function filterUnaskedSaran(modeObj, list) {
        const unik = [];
        const seen = new Set();
        for (const q of list || []) {
            const n = normQ(q);
            if (!n || modeObj.askedSet.has(n) || seen.has(n)) continue;
            seen.add(n);
            unik.push(q);
            if (unik.length >= 3) break;
        }
        return unik;
    }

    function renderSaranForActive() {
        const m = currentMode();
        const wrap = el("dycSaranWrap");
        if (!m || !m.unlocked || m.busy || !m.currentSaran.length) {
            wrap.innerHTML = "";
            return;
        }
        wrap.innerHTML = m.currentSaran.slice(0, 3).map((q) =>
            `<button type="button" class="dyc-saran-chip" data-q="${escHtml(q)}">${escHtml(q)}</button>`
        ).join("");
    }

    function renderActiveModeView() {
        const m = currentMode();
        if (!m) return;

        el("dycTitle").textContent = `Tanya Dimsy — ${m.agentName}`;
        el("dycSub").textContent = m.subtitle;
        el("dycLockText").innerHTML = m.lockMessage;

        const pill = el("dycStatusPill");
        const input = el("dycInput");
        const sendBtn = el("dycSendBtn");

        if (m.unlocked) {
            pill.className = "dyc-status-pill is-ready";
            pill.innerHTML = '<i class="bi bi-check-circle-fill"></i><span>Siap ditanya</span>';
            el("dycLockBanner").hidden = true;
            if (m.contextSummary) {
                el("dycCtxBar").hidden = false;
                el("dycCtxText").innerHTML = `<strong>Konteks aktif:</strong> ${escHtml(m.contextSummary)}`;
            } else {
                el("dycCtxBar").hidden = true;
            }
            input.disabled = m.busy;
            input.placeholder = m.placeholder;
            sendBtn.disabled = m.busy;
        } else {
            pill.className = "dyc-status-pill is-locked";
            pill.innerHTML = '<i class="bi bi-lock-fill"></i><span>Isi form dulu</span>';
            el("dycLockBanner").hidden = false;
            el("dycCtxBar").hidden = true;
            input.disabled = true;
            input.placeholder = "Isi form terlebih dahulu untuk mulai bertanya ke Dimsy…";
            sendBtn.disabled = true;
        }

        const box = el("dycMessages");
        box.innerHTML = "";
        m.messages.forEach((msg) => box.appendChild(buildMsgNode(msg.role, msg.text)));
        if (m.busy) {
            box.appendChild(buildLoadingNode());
        }
        box.scrollTop = box.scrollHeight;

        renderSaranForActive();
    }

    function appendBotSmooth(teks, targetModeKey) {
        return new Promise((resolve) => {
            if (store.activeMode !== targetModeKey) {
                resolve();
                return;
            }
            const box = el("dycMessages");
            const div = document.createElement("div");
            div.className = "dyc-msg is-bot";
            div.innerHTML = `
                <div class="dyc-bot-mini"><img src="/img/dimsy_mascot.png" alt="Dimsy"></div>
                <div class="dyc-bubble"></div>
            `;
            const bubble = div.querySelector(".dyc-bubble");
            box.appendChild(div);
            scrollSmoothToEl(div);

            const blocks = parseBlocks(teks);
            let bIdx = 0;

            function nextBlock() {
                if (store.activeMode !== targetModeKey || bIdx >= blocks.length) {
                    resolve();
                    return;
                }
                const blk = blocks[bIdx++];
                if (blk.type === "table") {
                    const tmp = document.createElement("div");
                    tmp.innerHTML = blk.html;
                    bubble.appendChild(tmp.firstElementChild);
                    setTimeout(nextBlock, 60);
                    return;
                }

                const pEl = document.createElement("p");
                bubble.appendChild(pEl);
                const words = blk.text.split(/\s+/);
                const chunkSize = Math.max(2, Math.ceil(words.length / 26));
                let wIdx = 0;

                function stepWord() {
                    if (store.activeMode !== targetModeKey) {
                        resolve();
                        return;
                    }
                    wIdx = Math.min(words.length, wIdx + chunkSize);
                    pEl.textContent = words.slice(0, wIdx).join(" ");
                    if (wIdx < words.length) {
                        setTimeout(stepWord, 22);
                    } else {
                        setTimeout(nextBlock, 35);
                    }
                }
                stepWord();
            }

            nextBlock();
        });
    }

    async function kirimPesan(teksOverride = null) {
        const m = currentMode();
        if (!m || !m.unlocked || m.busy) return;

        const targetModeKey = m.key;
        const input = el("dycInput");
        const pesan = (teksOverride !== null ? teksOverride : input.value).trim();
        if (!pesan) return;

        m.askedSet.add(normQ(pesan));
        m.messages.push({ role: "user", text: pesan });
        m.busy = true;
        m.currentSaran = [];

        input.value = "";
        input.disabled = true;
        el("dycSendBtn").disabled = true;
        renderSaranForActive();

        const box = el("dycMessages");
        box.appendChild(buildMsgNode("user", pesan));
        box.appendChild(buildLoadingNode());
        box.scrollTo({ top: box.scrollHeight, behavior: "smooth" });

        try {
            const res = await fetch("/api/chat", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    pesan: pesan,
                    riwayat: m.riwayat.slice(-12),
                    agent_lock: store.agentKey,
                    feature_lock: m.featureKey || null,
                    konteks_form: m.contextSummary,
                }),
            });

            const rawText = await res.text();
            let json = {};
            try {
                json = JSON.parse(rawText);
            } catch (_) {
                throw new Error(`HTTP ${res.status}`);
            }

            if (store.activeMode === targetModeKey) {
                const loadNode = el("dycLoadingNode");
                if (loadNode) loadNode.remove();
            }

            const jawaban =
                json.jawaban ||
                (json.data && json.data.jawaban) ||
                json.reply ||
                json.response ||
                "";

            if (!res.ok || !jawaban) {
                const errMsg = "Mohon maaf ya Owner, Dimsy belum bisa memproses jawaban saat ini.";
                m.messages.push({ role: "bot", text: errMsg });
                await appendBotSmooth(errMsg, targetModeKey);
                return;
            }

            m.messages.push({ role: "bot", text: jawaban });
            await appendBotSmooth(jawaban, targetModeKey);

            const saranServer = json.saran_lanjutan || (json.data && json.data.saran_lanjutan) || [];
            m.riwayat.push({
                pertanyaan: pesan,
                jawaban: jawaban.slice(0, 420),
                agent_label: json.agent_label || (json.data && json.data.agent_label) || m.agentName,
                saran_lanjutan: saranServer,
            });

            const kandidat = [...saranServer, ...shuffleCopy(m.defaultPrompts)];
            m.currentSaran = filterUnaskedSaran(m, kandidat);
        } catch (err) {
            if (store.activeMode === targetModeKey) {
                const loadNode = el("dycLoadingNode");
                if (loadNode) loadNode.remove();
            }
            const netErr = "Mohon maaf ya Owner, koneksi ke server Dimsy AI lagi terputus. Coba cek server lalu kirim ulang ya.";
            m.messages.push({ role: "bot", text: netErr });
            await appendBotSmooth(netErr, targetModeKey);
        } finally {
            m.busy = false;
            if (store.activeMode === targetModeKey) {
                if (m.unlocked) {
                    input.disabled = false;
                    el("dycSendBtn").disabled = false;
                    input.focus();
                }
                renderSaranForActive();
            }
        }
    }

    el("dycForm").addEventListener("submit", (e) => {
        e.preventDefault();
        kirimPesan();
    });

    // Arahkan scroll mouse di area kotak chat langsung ke daftar pesan (tidak ikut scroll halaman)
    const chatCardEl = el("dyAgentChatBox");
    if (chatCardEl) {
        chatCardEl.addEventListener("wheel", (e) => {
            // Biarkan scroll horizontal pada tabel tetap normal
            if (e.target.closest(".dyc-tbl-wrap") && Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
            const msgBox = el("dycMessages");
            if (!msgBox || msgBox.scrollHeight <= msgBox.clientHeight) return;
            e.preventDefault();
            msgBox.scrollTop += e.deltaY;
        }, { passive: false });
    }

    el("dycSaranWrap").addEventListener("click", (e) => {
        const btn = e.target.closest("[data-q]");
        if (btn) kirimPesan(btn.dataset.q);
    });

    window.DimsyAgentChat = {
        init(cfg) {
            store.agentKey = cfg.agentKey || "";
            store.modes = { default: createModeSession("default", cfg) };
            store.activeMode = "default";
            renderActiveModeView();
        },

        initModes(cfg) {
            store.agentKey = cfg.agentKey || "";
            store.modes = {};
            const entries = Object.entries(cfg.modes || {});
            entries.forEach(([k, mCfg]) => {
                store.modes[k] = createModeSession(k, mCfg);
            });
            store.activeMode = cfg.defaultMode || (entries[0] ? entries[0][0] : "default");
            renderActiveModeView();
        },

        switchMode(modeKey) {
            if (!store.modes[modeKey] || store.activeMode === modeKey) return;
            store.activeMode = modeKey;
            renderActiveModeView();
        },

        unlock(contextSummary, modeKey = null) {
            const key = modeKey || store.activeMode;
            const m = store.modes[key];
            if (!m) return;

            const firstTime = !m.unlocked;
            m.unlocked = true;
            m.contextSummary = String(contextSummary || "").trim();

            if (firstTime) {
                m.messages.push({ role: "bot", text: m.welcomeMessage });
                m.currentSaran = filterUnaskedSaran(m, shuffleCopy(m.defaultPrompts));
            }

            if (store.activeMode === key) {
                renderActiveModeView();
            }
        },
    };
})();
</script>