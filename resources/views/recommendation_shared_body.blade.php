<div class="recommendation-container">
    <div class="back-btn-container">
        <button class="back-btn" onclick="window.location.href='/'">← Kembali ke Menu Utama</button>
    </div>
    <div class="system-input-section">
        <div class="system-input-label">Isikan Sistem yang saat ini sedang berjalan terkait dengan masalah yang ada. (opsional)</div>
        <input type="text" class="system-input-field" id="systemInput" placeholder="">
    </div>
    <div id="featured" class="recommendation-section">
        <!-- Featured cards injected here -->
    </div>
    <div class="recommendation-section">
        <div class="recommendation-label">Pilih aplikasi yang ingin Anda review:</div>
        <div class="recommendation-options" id="appsContainer">
            <div class="loading">Loading aplikasi...</div>
        </div>
    </div>
    <div class="recommendation-action">
        <button id="recommendationLanjutkanBtn" class="recommendation-lanjutkan-btn" onclick="proceedWithRecommendation()" disabled>Lanjutkan</button>
    </div>
</div>
<div id="satisfactionPage" class="satisfaction-container" style="display: none;"></div>
<div id="result" class="result-container"></div>
<script>
// Minimal bootstrap to call existing endpoints using FORCED_CATEGORY
let selectedMainCategory = FORCED_CATEGORY || '';
let selectedRecommendation = '';
let appsList = [];

window.onload = function() { renderFeatured(); loadApps(); };

function renderFeatured() {
    const config = {
        ai: [
            { name: 'Open AI', desc: 'OpenAI adalah perusahaan riset dan pengembangan kecerdasan buatan .', url: 'https://openai.com' },
            { name: 'Google Gemini', desc: 'Buat study case atau temukan permasalahan terkait teknologi.', url: 'https://gemini.google.com' },
            { name: 'Google Veo', desc: 'Buat study case atau temukan permasalahan terkait teknologi.', url: 'https://deepmind.google/technologies/veo/' },
            { name: 'Fathom', desc: 'Buat study case atau temukan permasalahan terkait teknologi.', url: 'https://www.fathom.video' }
        ],
        ekonomi: [
            { name: 'BRI Mobile', desc: 'Layanan perbankan digital untuk transaksi dan finansial.', url: 'https://bri.co.id' },
            { name: 'Bibit', desc: 'Investasi reksa dana mudah dan aman.', url: 'https://bibit.id' },
            { name: 'Ajaib', desc: 'Platform investasi saham dan reksa dana.', url: 'https://ajaib.co.id' },
            { name: 'OVO', desc: 'Dompet digital dan pembayaran cashless.', url: 'https://www.ovo.id' }
        ],
        pendidikan: [
            { name: 'Khan Academy', desc: 'Belajar gratis untuk semua pelajar.', url: 'https://khanacademy.org' },
            { name: 'Duolingo', desc: 'Belajar bahasa menyenangkan.', url: 'https://duolingo.com' },
            { name: 'Coursera', desc: 'Kursus online dari universitas.', url: 'https://coursera.org' },
            { name: 'Sololearn', desc: 'Belajar coding interaktif.', url: 'https://sololearn.com' }
        ],
        politik: [
            { name: 'Pemilu App', desc: 'Informasi pemilu dan kandidat.', url: 'https://pemilu2024.kpu.go.id' },
            { name: 'Policy Watch', desc: 'Pantau kebijakan publik.', url: 'https://www.oecd.org/governance/public-governance-review/' },
            { name: 'Civic Connect', desc: 'Keterlibatan warga dan aspirasi.', url: 'https://www.change.org' },
            { name: 'Gov Data', desc: 'Data pemerintah dan transparansi.', url: 'https://data.go.id' }
        ],
        lawfirm: [
            { name: 'ContractDesk', desc: 'Kelola kontrak dan kepatuhan.', url: 'https://www.docuware.com/document-management/contract-management' },
            { name: 'CaseFlow', desc: 'Manajemen perkara hukum.', url: 'https://www.clio.com' },
            { name: 'IP Guard', desc: 'Perlindungan kekayaan intelektual.', url: 'https://www.wipo.int' },
            { name: 'RegTrack', desc: 'Pelacakan regulasi dan compliance.', url: 'https://www.onetrust.com' }
        ]
    };
    const items = config[selectedMainCategory] || [];
    const featured = document.getElementById('featured');
    if (!featured) return;
    let cards = '';
    items.forEach((it, idx) => {
        const isFirst = idx === 0; // first card has dark style like mock
        cards += `
            <div class="recommendation-option ${isFirst?'option-dark':'dots-bg'}" style="padding:16px; align-items:flex-start;">
                <h3>${it.name}</h3>
                <p style="color:${isFirst?'#cbd5e1':'#6b7280'}; font-size:12px; text-align:left;">${it.desc}</p>
                <a href="${it.url}" target="_blank" rel="noopener" class="source-btn" style="margin-top:8px; text-decoration:none;">Lihat Sumber</a>
            </div>
        `;
    });
    featured.innerHTML = `
        <div class="recommendation-label">Rekomendasi informasi sistem yang berjalan saat ini.</div>
        <div class="recommendation-options featured">${cards}</div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:12px;">
            <select class="system-input-field"><option>Belum Puas</option><option>Cukup Puas</option><option>Sangat Puas</option></select>
            <select class="system-input-field"><option>Biasa saja</option><option>Baik</option><option>Sangat Baik</option></select>
        </div>
        <div style="margin-top:12px;">
            <textarea class="system-input-field" style="height:120px;" placeholder="Ceritakan masalah mu disini ."></textarea>
        </div>
    `;
}

async function loadApps() {
    const response = await fetch('/get_apps_list', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ category: selectedMainCategory })
    });
    const data = await response.json();
    appsList = data.apps || [];
    let html = '';
    appsList.forEach(app => {
        html += `<div class="recommendation-option" onclick="selectRecommendation('${app.app_name}')" data-app-name="${app.app_name}">
                    <h3>${app.app_name}</h3>
                    <div class="app-stats-small"><span class="stat-value-small">⭐ ${app.average_rating}</span><span class="stat-label-small">${app.total_reviews} reviews</span></div>
                </div>`;
    });
    document.getElementById('appsContainer').innerHTML = html || '<div class="error">Tidak ada aplikasi.</div>';
}

function selectRecommendation(appName) {
    document.querySelectorAll('.recommendation-option').forEach(o=>o.classList.remove('selected'));
    event.currentTarget.classList.add('selected');
    selectedRecommendation = appName;
    document.getElementById('recommendationLanjutkanBtn').disabled = false;
}

async function proceedWithRecommendation() {
    if (!selectedRecommendation) return;
    document.querySelector('.recommendation-container').style.display = 'none';
    document.getElementById('satisfactionPage').style.display = 'block';
    const response = await fetch('/get_app_data', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ category: selectedMainCategory, app_name: selectedRecommendation })
    });
    const data = await response.json();
    const list = data.reviews || [];
    let html = '';
    list.slice(0, 5).forEach(item => {
        html += `<div class="satisfaction-card"><div class="satisfaction-info"><p><strong>Nama:</strong> ${item.user_name||'Anon'}</p><p><strong>Review:</strong> ${item.review||'-'}</p><p><strong>Tingkat kepuasan:</strong> ⭐ ${item.rating||'N/A'}</p></div></div>`;
    });
    document.getElementById('satisfactionPage').innerHTML = html || '<div class="error">Tidak ada data.</div>';
}
</script>

