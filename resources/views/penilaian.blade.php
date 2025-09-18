@extends('layouts.app')

@section('content')
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>RUBIQ - Penilaian</title>
  <link rel="stylesheet" href="{{ asset('css/penilaian.css') }}">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.4.1/papaparse.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

</head>
<body>
    <div class="page">

  <!-- Statistik -->
  <section class="stats">
    <div class="stat-card orange">
      <h3>Tidak Puas</h3>
      <p class="value" id="statTidakPuas">0%</p>
      <span>total tingkat ketidakpuasan.</span>
    </div>
    <div class="stat-card green">
      <h3>Sangat Puas</h3>
      <p class="value" id="statSangatPuas">0%</p>
      <span>total tingkat kepuasan.</span>
    </div>
    <div class="stat-card yellow">
      <h3>Total tingkat kepuasan</h3>
      <p class="value" id="statTotalKepuasan">0%</p>
      <span>total kepuasan semua pengguna.</span>
    </div>
    <div class="stat-card teal">
      <h3>Akurasi Kelayakan</h3>
      <p class="value" id="statAkurasi">0%</p>
      <span>kemungkinan kelayakan sistem.</span>
    </div>
  </section>

  <!-- Toolbar -->
  <div class="toolbar">
      <h2>
          Berikut adalah tingkat kepuasan masyarakat terhadap aplikasi yang digunakan
      </h2>

      <div class="actions">
        <!-- Dropdown download -->
        <div class="dropdown-download">
          <button class="btn btn-green" id="downloadBtn">📊 Ambil Sampel Data ▾</button>
          <div class="dropdown-content" id="downloadContent">
            <a href="#" id="excelLink">Unduh Excel</a>
            <a href="#" id="pdfLink">Unduh PDF</a>
          </div>
        </div>

        <!-- Dropdown filter -->
        <div class="dropdown-wrapper">
          <select class="dropdown" id="filterSelect">
            <option value="all">Semua Rating</option>
            <option value="5">5 Bintang (Sangat Puas)</option>
            <option value="4">4 Bintang (Puas)</option>
            <option value="3">3 Bintang (Cukup)</option>
            <option value="2">2 Bintang (Kurang Puas)</option>
            <option value="1">1 Bintang (Tidak Puas)</option>
            <option value="tanggal">Urutkan berdasarkan Tanggal</option>
          </select>
        </div>
      </div>
    </div>

  <!-- Judul -->
  <div class="title-section">
    <p id="selectedAppInfo">Review untuk aplikasi yang dipilih</p>
  </div>

  <!-- Reviews Grid -->
  <div class="reviews review-grid" id="reviewGrid">
    <!-- Ulasan akan dimuat di sini -->
  </div>

  <!-- Pagination -->
  <div class="pagination-container">
    <div class="pagination-info" id="paginationInfo"></div>
    <div class="pagination" id="pagination"></div>
  </div>

  <!-- Footer Action -->
  <div class="footer-action">
    <button class="btn btn-primary big" onclick="goToReview()">Lanjutkan</button>
  </div>
</div>

<!-- Library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.4.1/papaparse.min.js"></script>

<script>
let currentPage = 1;
let reviewsPerPage = 8;
let allReviews = [];
let filteredReviews = [];

// Ambil pilihan user dari halaman rekomendasi
let selectedApp = localStorage.getItem('selectedApp') || '';

if (!selectedApp) {
    document.getElementById('selectedAppInfo').textContent = 'Review untuk semua aplikasi';
} else {
    document.getElementById('selectedAppInfo').textContent = `Review untuk aplikasi: ${selectedApp}`;
}

// --- fetch Reviews via API ---
async function loadReviews() {
   try {
       // Ambil kategori dari localStorage
       const category = localStorage.getItem('selectedCategory') || 'technology';

       if (!selectedApp) {
           document.getElementById('selectedAppInfo').textContent = 'Mohon pilih aplikasi di halaman rekomendasi terlebih dahulu';
           document.getElementById('reviewGrid').innerHTML = '<p class="no-reviews">Silakan kembali ke halaman rekomendasi untuk memilih aplikasi.</p>';
           return;
       }

       const url = `/api/reviews?app=${encodeURIComponent(selectedApp)}&category=${encodeURIComponent(category)}`;
       console.log('Loading reviews from:', url);

       const res = await fetch(url);
       if (!res.ok) {
           const errorData = await res.json();
           throw new Error(errorData.error || 'Gagal memuat data ulasan');
       }

       const data = await res.json();
       console.log('Reviews loaded:', data);

       allReviews = data.reviews.map(r => ({
           app_name: r.app_name,
           user_name: r.user_name,
           rating: parseFloat(r.rating),
           review: r.review,
           date: r.date
       }));

       filteredReviews = [...allReviews];

       document.getElementById('selectedAppInfo').textContent = `Review untuk aplikasi: ${selectedApp}`;

       // Update statistics based on ratings
       updateStatistics();

       changePage(1);

   } catch (error) {
       console.error("Error loading reviews:", error);
       document.getElementById('reviewGrid').innerHTML = `<p class="error">Gagal memuat data ulasan: ${error.message}</p>`;
   }
}

// --- tampilkan reviews ---
function displayReviews(page) {
   const reviewGrid = document.getElementById('reviewGrid');
   reviewGrid.innerHTML = '';

   const start = (page - 1) * reviewsPerPage;
   const end = start + reviewsPerPage;
   const pageReviews = filteredReviews.slice(start, end);

   if (pageReviews.length === 0) {
       reviewGrid.innerHTML = '<p class="no-reviews">Tidak ada ulasan untuk aplikasi ini. Coba pilih aplikasi lain di halaman rekomendasi.</p>';
       document.getElementById('pagination').innerHTML = '';
       return;
   }

   // Ensure grid layout
   reviewGrid.style.display = 'grid';
   reviewGrid.style.gridTemplateColumns = 'repeat(auto-fit, minmax(300px, 1fr))';
   reviewGrid.style.gap = '20px';

   pageReviews.forEach(r => {
       const card = document.createElement('div');
       card.className = 'review-card';
       card.innerHTML = `
           <h4>${r.user_name || 'Pengguna Anonim'}</h4>
           <div class="rating">⭐ ${r.rating ? r.rating.toFixed(1) : 'N/A'}</div>
           <p>${r.review || 'Tidak ada ulasan'}</p>
           <span class="date">${r.date ? new Date(r.date).toLocaleDateString('id-ID') : 'Tanggal tidak tersedia'}</span>
       `;
       reviewGrid.appendChild(card);
   });
}

// ---- Statistik ----
function updateStatistics() {
   const total = allReviews.length;
   if (total === 0) {
       setStat('statTidakPuas', 0);
       setStat('statSangatPuas', 0);
       setStat('statTotalKepuasan', 0);
       setStat('statAkurasi', 0);
       return;
   }

   // Tidak Puas: rating 1-2
   const countTidakPuas = allReviews.filter(r => {
       const rating = Number(r.rating);
       return rating >= 1 && rating <= 2;
   }).length;

   // Sangat Puas: rating 3-5
   const countSangatPuas = allReviews.filter(r => {
       const rating = Number(r.rating);
       return rating >= 3 && rating <= 5;
   }).length;

   const persenTidakPuas = Math.round((countTidakPuas / total) * 100);
   const persenSangatPuas = Math.round((countSangatPuas / total) * 100);

   // Total tingkat kepuasan: rata-rata rating keseluruhan (dikonversi ke persentase)
   const totalRating = allReviews.reduce((sum, r) => sum + Number(r.rating), 0);
   const averageRating = totalRating / total;
   const totalKepuasan = Math.round((averageRating / 5) * 100); // konversi ke persentase dari skala 5

   // Akurasi Kelayakan: gunakan total tingkat kepuasan sebagai dasar (bisa disesuaikan)
   const akurasi = totalKepuasan; // sesuai instruksi: dihitung dari total tingkat kepuasan

   // Debug logging
   console.log('=== STATISTIK DEBUG ===');
   console.log('Total reviews:', total);
   console.log('Tidak Puas (1-2):', countTidakPuas, '=', persenTidakPuas + '%');
   console.log('Sangat Puas (3-5):', countSangatPuas, '=', persenSangatPuas + '%');
   console.log('Average Rating:', averageRating.toFixed(2));
   console.log('Total Kepuasan:', totalKepuasan + '%');
   console.log('======================');

   setStat('statTidakPuas', persenTidakPuas);
   setStat('statSangatPuas', persenSangatPuas);
   setStat('statTotalKepuasan', totalKepuasan);
   setStat('statAkurasi', akurasi);
}

function setStat(id, value) {
   const el = document.getElementById(id);
   if (el) el.textContent = `${value}%`;
}

// --- pagination ---
function updatePagination(page) {
   const pagination = document.getElementById('pagination');
   const paginationInfo = document.getElementById('paginationInfo');
   const totalPages = Math.ceil(filteredReviews.length / reviewsPerPage);

   // Update pagination info
   const startItem = (page - 1) * reviewsPerPage + 1;
   const endItem = Math.min(page * reviewsPerPage, filteredReviews.length);
   paginationInfo.textContent = `Menampilkan ${startItem}-${endItem} dari ${filteredReviews.length} ulasan (Halaman ${page} dari ${totalPages})`;

   if (totalPages <= 1) {
       pagination.innerHTML = '';
       return;
   }

   let html = '';

   // Previous button
   if (page > 1) {
       html += `<button class="page-btn prev-btn" onclick="changePage(${page-1})">‹ Prev</button>`;
   }

   // Calculate which page numbers to show
   const maxVisiblePages = 7; // Maximum number of page buttons to show
   let startPage = Math.max(1, page - Math.floor(maxVisiblePages / 2));
   let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

   // Adjust start page if we're near the end
   if (endPage - startPage + 1 < maxVisiblePages) {
       startPage = Math.max(1, endPage - maxVisiblePages + 1);
   }

   // First page and ellipsis
   if (startPage > 1) {
       html += `<button class="page-btn" onclick="changePage(1)">1</button>`;
       if (startPage > 2) {
           html += `<span class="ellipsis">...</span>`;
       }
   }

   // Page numbers
   for (let i = startPage; i <= endPage; i++) {
       html += `<button class="page-btn ${i===page?'active':''}" onclick="changePage(${i})">${i}</button>`;
   }

   // Last page and ellipsis
   if (endPage < totalPages) {
       if (endPage < totalPages - 1) {
           html += `<span class="ellipsis">...</span>`;
       }
       html += `<button class="page-btn" onclick="changePage(${totalPages})">${totalPages}</button>`;
   }

   // Next button
   if (page < totalPages) {
       html += `<button class="page-btn next-btn" onclick="changePage(${page+1})">Next ›</button>`;
   }

   pagination.innerHTML = html;
}

function changePage(page) {
   currentPage = page;
   displayReviews(currentPage);
   updatePagination(currentPage);
}

// --- tombol lanjut ---
function goToReview() { window.location.href = '/review'; }

// --- load page ---
window.onload = function() {
    loadReviews();
    initializeDropdowns();
};

// Initialize dropdown functionality
function initializeDropdowns() {
    // Handle download dropdown
    const downloadBtn = document.getElementById('downloadBtn');
    const downloadContent = document.getElementById('downloadContent');
    const excelLink = document.getElementById('excelLink');
    const pdfLink = document.getElementById('pdfLink');

    if (downloadBtn && downloadContent) {
        // Show dropdown on click
        downloadBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Download button clicked');
            downloadContent.style.display = downloadContent.style.display === 'block' ? 'none' : 'block';
        });

        // Handle Excel link click
        if (excelLink) {
            excelLink.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Excel link clicked');
                downloadContent.style.display = 'none';
                exportToExcel(filteredReviews);
            });
        }

        // Handle PDF link click
        if (pdfLink) {
            pdfLink.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('PDF link clicked');
                downloadContent.style.display = 'none';
                exportToPDF(filteredReviews);
            });
        }

        // Hide dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!downloadBtn.contains(e.target) && !downloadContent.contains(e.target)) {
                downloadContent.style.display = 'none';
            }
        });
    }

    // Handle filter dropdown
    const filterSelect = document.getElementById('filterSelect');
    if (filterSelect) {
        filterSelect.addEventListener('change', handleFilterChange);
    }
}

// Handle filter change
function handleFilterChange() {
    const filter = document.getElementById('filterSelect').value;
    console.log('Filter changed to:', filter);

    if(filter === 'tanggal') {
        // Urutkan berdasarkan tanggal (terbaru dulu)
        filteredReviews = [...allReviews];
        filteredReviews.sort((a,b) => new Date(b.date) - new Date(a.date));
        console.log('Sorted by date, total reviews:', filteredReviews.length);
    } else if(filter === 'all') {
        // Tampilkan semua rating
        filteredReviews = [...allReviews];
        console.log('Showing all reviews, total:', filteredReviews.length);
    } else {
        // Filter berdasarkan rating
        const rating = parseInt(filter);
        filteredReviews = allReviews.filter(r => Math.round(r.rating) === rating);
        console.log(`Filtered by rating ${rating}, total reviews:`, filteredReviews.length);
    }

    changePage(1);

    // Recalculate stats after filtering to reflect current view
    updateStatistics();
}

// Filter dropdown is now handled in initializeDropdowns() function

// Fungsi export Excel
function exportToExcel(reviews) {
    console.log('Exporting to Excel, reviews count:', reviews.length);
    if (reviews.length === 0) {
        alert('Tidak ada data untuk diekspor');
        return;
    }

    try {
        // Siapkan data untuk Excel
        const excelData = reviews.map((review, index) => ({
            'No': index + 1,
            'Nama Aplikasi': review.app_name || 'N/A',
            'Nama Pengguna': review.user_name || 'Anonim',
            'Rating': review.rating || 'N/A',
            'Review': review.review || 'Tidak ada review',
            'Tanggal': review.date ? new Date(review.date).toLocaleDateString('id-ID') : 'N/A'
        }));

        // Buat workbook
        const wb = XLSX.utils.book_new();
        const ws = XLSX.utils.json_to_sheet(excelData);

        // Set column widths
        ws['!cols'] = [
            { wch: 5 },   // No
            { wch: 15 },  // Nama Aplikasi
            { wch: 20 },  // Nama Pengguna
            { wch: 8 },   // Rating
            { wch: 50 },  // Review
            { wch: 15 }   // Tanggal
        ];

        XLSX.utils.book_append_sheet(wb, ws, 'Data Review');

        // Generate filename
        const appName = selectedApp || 'Semua Aplikasi';
        const timestamp = new Date().toISOString().split('T')[0];
        const filename = `Review_${appName.replace(/\s+/g, '_')}_${timestamp}.xlsx`;

        // Download file
        XLSX.writeFile(wb, filename);

        console.log('Excel berhasil diekspor:', filename);
    } catch (error) {
        console.error('Error exporting to Excel:', error);
        alert('Gagal mengekspor ke Excel. Silakan coba lagi.');
    }
}

// Fungsi export PDF
function exportToPDF(reviews) {
    console.log('Exporting to PDF, reviews count:', reviews.length);
    if (reviews.length === 0) {
        alert('Tidak ada data untuk diekspor');
        return;
    }

    try {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        // Header
        doc.setFontSize(16);
        doc.setFont(undefined, 'bold');
        doc.text('Laporan Review Aplikasi', 20, 20);

        // Info aplikasi
        doc.setFontSize(12);
        doc.setFont(undefined, 'normal');
        const appName = selectedApp || 'Semua Aplikasi';
        doc.text(`Aplikasi: ${appName}`, 20, 30);
        doc.text(`Total Review: ${reviews.length}`, 20, 35);
        doc.text(`Tanggal Export: ${new Date().toLocaleDateString('id-ID')}`, 20, 40);

        // Siapkan data untuk tabel
        const tableData = reviews.map((review, index) => [
            index + 1,
            review.app_name || 'N/A',
            review.user_name || 'Anonim',
            review.rating ? review.rating.toFixed(1) : 'N/A',
            review.review ? review.review.substring(0, 50) + (review.review.length > 50 ? '...' : '') : 'Tidak ada review',
            review.date ? new Date(review.date).toLocaleDateString('id-ID') : 'N/A'
        ]);

        // Buat tabel
        doc.autoTable({
            startY: 50,
            head: [['No', 'Aplikasi', 'Pengguna', 'Rating', 'Review', 'Tanggal']],
            body: tableData,
            styles: {
                fontSize: 8,
                cellPadding: 3
            },
            headStyles: {
                fillColor: [41, 128, 185],
                textColor: 255,
                fontStyle: 'bold'
            },
            columnStyles: {
                0: { cellWidth: 10 },  // No
                1: { cellWidth: 25 },  // Aplikasi
                2: { cellWidth: 25 },  // Pengguna
                3: { cellWidth: 15 },  // Rating
                4: { cellWidth: 50 },  // Review
                5: { cellWidth: 20 }   // Tanggal
            },
            margin: { left: 20, right: 20 }
        });

        // Generate filename
        const timestamp = new Date().toISOString().split('T')[0];
        const filename = `Review_${appName.replace(/\s+/g, '_')}_${timestamp}.pdf`;

        // Download file
        doc.save(filename);

        console.log('PDF berhasil diekspor:', filename);
    } catch (error) {
        console.error('Error exporting to PDF:', error);
        alert('Gagal mengekspor ke PDF. Silakan coba lagi.');
    }
}
</script>
@endsection
