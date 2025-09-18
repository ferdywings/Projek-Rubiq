@extends('layouts.app')
@section('content')
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>RUBIQ - Rekomendasi</title>
  <link rel="stylesheet" href="{{ asset('css/rekomendasi.css') }}">
  <style>
    /* Smooth scrolling */
    html {
        scroll-behavior: smooth;
    }

    /* Smooth transitions for all elements */
    * {
        transition: all 0.3s ease;
    }

    .content {
        opacity: 0;
        animation: fadeIn 0.6s ease forwards;
    }

    .title {
        opacity: 0;
        transform: translateY(20px);
        animation: fadeInUp 0.5s ease 0.2s forwards;
    }

    .cards {
        opacity: 0;
        transform: translateY(30px);
        animation: fadeInUp 0.5s ease 0.4s forwards;
    }

    .chips-wrap {
        opacity: 0;
        transform: translateY(20px);
        animation: fadeInUp 0.5s ease 0.6s forwards;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
  </style>
</head>
<body>
    <!-- Main Content -->
    <main class="content">
      <h3 class="title">Rekomendasi informasi sistem yang berjalan saat ini.</h3>

      <!-- Recommendations -->
      <div class="cards" id="recommendations"></div>

      <!-- Feedback Form -->
      <div class="chips-wrap">
        <div class="form-grid">
          <div class="field">
            <label for="satisfaction">
              Apakah kamu sudah puas dengan penerapan sistem saat ini?
              <span class="required">*</span>
            </label>
            <select id="satisfaction" required>
              <option value="">Pilih...</option>
              <option value="sangat-puas">Sangat Puas</option>
              <option value="puas">Puas</option>
              <option value="cukup">Cukup</option>
              <option value="kurang">Kurang Puas</option>
              <option value="tidak-puas">Tidak Puas</option>
            </select>
          </div>
          <div class="field">
            <label for="rating">
              Berikan Penilaian kamu terhadap sistem yang sedang berjalan saat ini.
              <span class="required">*</span>
            </label>
            <select id="rating" required>
              <option value="">Pilih...</option>
              <option value="biasa">😐 Biasa saja</option>
              <option value="bagus">🙂 Bagus</option>
              <option value="sangat-bagus">😃 Sangat Bagus</option>
              <option value="buruk">🙁 Buruk</option>
              <option value="sangat-buruk">😡 Sangat Buruk</option>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="feedback-text">
            Jelaskan tanggapanmu terkait sistem yang berjalan saat ini pada masalah yang kamu pilih.
          </label>
          <textarea id="feedback-text" placeholder="Ceritakan masalahmu di sini..." required></textarea>
        </div>

        <div class="field">
          <label for="suggestion-text">
            Berikan saran untuk pengembangan sistem saat ini dan kedepannya.
          </label>
          <textarea id="suggestion-text" placeholder="Ceritakan saranmu di sini..."></textarea>
        </div>

        <div class="actions">
          <button type="button" onclick="submitFeedback()" class="btn btn-primary">Lanjutkan</button>
        </div>
      </div>
    </main>
  </div>

  <style>
    .card-rating {
      font-size: 14px;
      color: #666;
      margin: 8px 0;
      font-weight: 500;
    }

    .no-data {
      text-align: center;
      padding: 40px 20px;
      color: #666;
      font-size: 16px;
      background: #f8f9fa;
      border-radius: 8px;
      border: 2px dashed #ddd;
    }

    .card.selected {
      border-color: #007bff;
      box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
    }
  </style>

  <script>
    let currentCategory = '';
    let selectedApp = '';
    let allRecommendations = [];

    window.onload = function () {
      const urlParams = new URLSearchParams(window.location.search);
      const categoryParam = urlParams.get('category') || 'technology';

      // Mapping kategori dari bahasa Indonesia ke bahasa Inggris
      const categoryMapping = {
        'edukasi': 'education',
        'ekonomi': 'ekonomi',
        'technology': 'technology'
      };

      currentCategory = categoryMapping[categoryParam] || categoryParam;
      localStorage.setItem('selectedCategory', currentCategory);
      loadRecommendations();
    };

    async function loadRecommendations() {
      try {
        const response = await fetch(`/api/recommendations/${currentCategory}`);
        const data = await response.json();
        allRecommendations = data.recommendations;
        displayRecommendations();
      } catch (error) {
        console.error('Error loading recommendations:', error);
        allRecommendations = getSampleRecommendations();
        displayRecommendations();
      }
    }

    function displayRecommendations() {
      const recommendationsDiv = document.getElementById('recommendations');
      recommendationsDiv.innerHTML = '';

      if (allRecommendations.length === 0) {
        recommendationsDiv.innerHTML = '<div class="no-data">Tidak ada rekomendasi tersedia untuk kategori ini.</div>';
        return;
      }

      allRecommendations.forEach((app, index) => {
        const card = document.createElement('div');
        card.className = 'card';
        card.onclick = () => selectApp(app.name, index);

        const rating = app.rating ? `⭐ ${app.rating.toFixed(1)}` : '⭐ N/A';
        const reviewCount = app.review_count ? `(${app.review_count} review)` : '';

        card.innerHTML = `
          <div class="thumb"></div>
          <div class="card-title">${app.name}</div>
          <div class="card-desc">${app.description}</div>
          <div class="card-rating">${rating} ${reviewCount}</div>
          <button class="btn btn-secondary" onclick="openAppWebsite('${getAppWebsite(app.name)}'); event.stopPropagation();">
            Lihat Sumber
          </button>
        `;

        recommendationsDiv.appendChild(card);
      });
    }

    function selectApp(appName, index) {
      document.querySelectorAll('.card').forEach(card => {
        card.classList.remove('selected');
      });

      // Dapatkan card yang diklik berdasarkan index
      const cards = document.querySelectorAll('.card');
      if (cards[index]) {
        cards[index].classList.add('selected');
      }

      selectedApp = appName;
      localStorage.setItem('selectedApp', selectedApp);
    }

    function getAppWebsite(appName) {
      const websites = {
        'ChatGPT': 'https://chat.openai.com',
        'Character AI': 'https://character.ai',
        'Claude AI': 'https://claude.ai',
        'Gemini': 'https://gemini.google.com',
        'DeepL Translate': 'https://www.deepl.com',
        'Notion AI': 'https://www.notion.so',
        'Replika': 'https://replika.ai',
        'Duolingo': 'https://www.duolingo.com',
        'Edmodo': 'https://www.edmodo.com',
        'Quizizz': 'https://quizizz.com',
        'Udemy': 'https://www.udemy.com',
        'Stockbit': 'https://stockbit.com',
        'Dana': 'https://www.dana.id',
        'OVO': 'https://www.ovo.id',
        'GoPay': 'https://www.gojek.com/gopay',
        'Flip': 'https://flip.id'
      };
      return websites[appName] || `https://www.google.com/search?q=${encodeURIComponent(appName)}`;
    }

    function openAppWebsite(url) {
      window.open(url, '_blank', 'noopener,noreferrer');
    }

    function submitFeedback() {
      const satisfaction = document.getElementById('satisfaction').value;
      const rating = document.getElementById('rating').value;
      const feedbackText = document.getElementById('feedback-text').value;

      if (!satisfaction || !rating || !feedbackText.trim()) {
        showErrorPopup('Mohon lengkapi semua field feedback');
        return;
      }

      if (!selectedApp) {
        showErrorPopup('Mohon pilih salah satu aplikasi rekomendasi terlebih dahulu');
        return;
      }

      localStorage.setItem('userFeedback', JSON.stringify({
        satisfaction,
        rating,
        feedback: feedbackText,
        suggestion: document.getElementById('suggestion-text').value,
        selectedApp
      }));

      window.location.href = '/penilaian';
    }

    function getSampleRecommendations() {
      const sampleData = {
        'technology': [
          { name: 'ChatGPT', description: 'ChatGPT adalah asisten AI yang dapat membantu dengan berbagai tugas seperti menulis, coding, analisis, dan percakapan.', rating: 4.5, review_count: 100 },
          { name: 'Character AI', description: 'Character AI adalah platform untuk berinteraksi dengan karakter AI yang dapat disesuaikan untuk berbagai kebutuhan.', rating: 4.2, review_count: 85 },
          { name: 'Claude AI', description: 'Claude AI adalah asisten AI yang dirancang untuk membantu dengan tugas-tugas kompleks dan analisis mendalam.', rating: 4.3, review_count: 75 },
          { name: 'Gemini', description: 'Gemini adalah model AI multimodal Google yang dapat memahami dan menghasilkan teks, gambar, dan kode.', rating: 4.1, review_count: 70 },
          { name: 'DeepL Translate', description: 'DeepL Translate adalah layanan terjemahan AI yang sangat akurat untuk berbagai bahasa.', rating: 4.4, review_count: 90 },
          { name: 'Notion AI', description: 'Notion AI adalah fitur kecerdasan buatan terintegrasi dalam platform Notion untuk produktivitas.', rating: 4.0, review_count: 60 },
          { name: 'Replika', description: 'Replika adalah AI companion yang dapat menjadi teman bicara dan pendengar yang baik.', rating: 3.8, review_count: 50 }
        ],
        'education': [
          { name: 'Duolingo', description: 'Duolingo adalah aplikasi pembelajaran bahasa yang menyenangkan dan efektif dengan sistem gamifikasi.', rating: 4.4, review_count: 150 },
          { name: 'Edmodo', description: 'Edmodo adalah platform pembelajaran online yang menghubungkan guru, siswa, dan orang tua dalam lingkungan belajar digital.', rating: 4.2, review_count: 120 },
          { name: 'Quizizz', description: 'Quizizz adalah platform pembelajaran interaktif yang memungkinkan guru membuat kuis dan permainan edukatif.', rating: 4.3, review_count: 95 },
          { name: 'Udemy', description: 'Udemy adalah platform pembelajaran online dengan ribuan kursus dalam berbagai bidang dari instruktur profesional.', rating: 4.1, review_count: 80 }
        ],
        'ekonomi': [
          { name: 'Stockbit', description: 'Stockbit adalah platform investasi saham yang memudahkan trading dan investasi di pasar modal Indonesia.', rating: 4.2, review_count: 200 },
          { name: 'Dana', description: 'Dana adalah aplikasi dompet digital yang memudahkan transaksi keuangan dan pembayaran online.', rating: 4.5, review_count: 300 },
          { name: 'OVO', description: 'OVO adalah platform pembayaran digital yang menyediakan berbagai layanan keuangan dan lifestyle.', rating: 4.3, review_count: 250 },
          { name: 'GoPay', description: 'GoPay adalah dompet digital dari Gojek yang memudahkan pembayaran dan transaksi keuangan.', rating: 4.4, review_count: 280 },
          { name: 'Flip', description: 'Flip adalah platform transfer uang dan pembayaran digital yang memudahkan transaksi keuangan.', rating: 4.1, review_count: 180 }
        ]
      };

      return sampleData[currentCategory] || sampleData['technology'];
    }

    // Fungsi untuk menampilkan popup error
function showErrorPopup(message) {
    document.getElementById('error-message').textContent = message;
    document.getElementById('errorPopup').style.display = 'flex';
  }

  // Fungsi untuk menutup popup
  function closeErrorPopup() {
    document.getElementById('errorPopup').style.display = 'none';
  }

  // Klik di luar popup untuk menutup
  window.onclick = function(event) {
    const modal = document.getElementById('errorPopup');
    if (event.target === modal) {
      closeErrorPopup();
    }
  }

  </script>

  <!-- Popup Error Feedback -->
<div id="errorPopup" class="popup-modal">
    <div class="popup-content error-popup">
      <span class="popup-close" onclick="closeErrorPopup()">&times;</span>
      <p id="error-message">Mohon lengkapi semua field feedback</p>
      <button class="btn btn-primary" onclick="closeErrorPopup()">OK</button>
    </div>
  </div>

</body>
</html>
@endsection
