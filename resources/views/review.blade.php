@extends('layouts.app')
@section('content')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>RUBIQ - Feedback</title>
    <link rel="stylesheet" href="{{ asset('css/review.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>
<body>


    <main class="container">
        <form class="form-feedback" id="feedbackForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="tingkat-permasalahan">Seberapa parah tingkat permasalahan yang kamu hadapi ?</label>
                    <select id="tingkat-permasalahan" name="tingkat-permasalahan" class="select-green" required>
                        <option value="">Pilih tingkat permasalahan</option>
                        <option value="rendah">Rendah</option>
                        <option value="menengah">Menengah</option>
                        <option value="tinggi">Tinggi</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jenis-permasalahan">Jenis Permasalahan</label>
                    <select id="jenis-permasalahan" name="jenis-permasalahan" class="select-green" required>
                        <option value="">Pilih jenis permasalahan</option>
                        <option value="tidak-dapat-dihindari">Tidak dapat dihindari</option>
                        <option value="urgent">Urgent</option>
                        <option value="kurang-terlayani">Kurang Terlayani</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="cerita-masalah">Ceritakan masalah yang kamu hadapi saat ini sesuai dengan kategori yang kamu pilih.</label>
                <textarea id="cerita-masalah" name="cerita-masalah" placeholder="Ceritakan masalah mu disini ." required></textarea>
                <span class="info-icon" title="Mohon jelaskan secara rinci masalah yang kamu hadapi.">&#9432;</span>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">Simpan</button>
        </form>

        <section class="section-feedback" id="feedbackSection" style="display: none;">
            <div class="feedback-header">
                <p><strong>Berikut adalah tingkat kepuasan masyarakat terhadap sistem yang digunakan saat ini.</strong></p>

              </div>

              <div class="tabs">
                <button class="tab active" data-filter="all">Semua</button>
                <button class="tab" data-filter="rendah">Rendah</button>
                <button class="tab" data-filter="menengah">Menengah</button>
                <button class="tab" data-filter="tinggi">Tinggi</button>
              </div>

            <div class="cards" id="feedbackCards"></div>
            <div id="pagination" class="pagination"></div>

            <!-- Continue Button -->
            <div class="continue-section">
                <button class="btn-continue" id="continueBtn" onclick="goToForm()">
                    Lanjutkan
                </button>
            </div>
        </section>
    </main>

    <!-- Edit Confirmation Popup -->
    <div id="editConfirmPopup" class="popup-modal">
        <div class="popup-content">
            <div class="popup-header">
                <h3>✏️ Konfirmasi Edit</h3>
                <span class="popup-close" onclick="closeEditConfirmPopup()">&times;</span>
            </div>
            <div class="popup-body">
                <p>Apakah Anda yakin ingin mengedit feedback ini?</p>
                <div class="popup-actions">
                    <button class="btn-popup btn-cancel" onclick="closeEditConfirmPopup()">Batal</button>
                    <button class="btn-popup btn-confirm" onclick="confirmEdit()">Ya, Edit</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Save Confirmation Popup -->
    <div id="saveConfirmPopup" class="popup-modal">
        <div class="popup-content">
            <div class="popup-header">
                <h3>💾 Konfirmasi Simpan</h3>
                <span class="popup-close" onclick="closeSaveConfirmPopup()">&times;</span>
            </div>
            <div class="popup-body">
                <p>Apakah Anda yakin ingin menyimpan feedback ini?</p>
                <div class="popup-actions">
                    <button class="btn-popup btn-cancel" onclick="closeSaveConfirmPopup()">Batal</button>
                    <button class="btn-popup btn-confirm" onclick="confirmSave()">Ya, Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Popup -->
    <div id="deleteConfirmPopup" class="popup-modal">
        <div class="popup-content">
            <div class="popup-header">
                <h3>🗑️ Konfirmasi Hapus</h3>
                <span class="popup-close" onclick="closeDeleteConfirmPopup()">&times;</span>
            </div>
            <div class="popup-body">
                <p>Apakah Anda yakin ingin menghapus feedback ini?</p>
                <p class="warning-text">⚠️ Tindakan ini tidak dapat dibatalkan!</p>
                <div class="popup-actions">
                    <button class="btn-popup btn-cancel" onclick="closeDeleteConfirmPopup()">Batal</button>
                    <button class="btn-popup btn-delete" onclick="confirmDelete()">Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let feedbackData = [];
        let currentFilter = 'all';
        let editId = null;
        let currentPage = 1;
        const cardsPerPage = 8; // 4x2 per halaman


        // Submit form (Tambah / Update)
        document.getElementById('feedbackForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const tingkatPermasalahan = document.getElementById('tingkat-permasalahan').value;
            const jenisPermasalahan = document.getElementById('jenis-permasalahan').value;
            const ceritaMasalah = document.getElementById('cerita-masalah').value;

            if (!tingkatPermasalahan || !jenisPermasalahan || !ceritaMasalah.trim()) {
                alert('Mohon lengkapi semua field yang diperlukan');
                return;
            }

            // Show confirmation popup
            showSaveConfirmPopup();
        });

        // Save feedback function
        function saveFeedback() {
            const tingkatPermasalahan = document.getElementById('tingkat-permasalahan').value;
            const jenisPermasalahan = document.getElementById('jenis-permasalahan').value;
            const ceritaMasalah = document.getElementById('cerita-masalah').value;

            if (editId) {
                // mode update
                feedbackData = feedbackData.map(f => {
                    if (f.id === editId) {
                        return {
                            ...f,
                            tingkat: tingkatPermasalahan,
                            jenis: jenisPermasalahan,
                            cerita: ceritaMasalah,
                            date: new Date().toLocaleDateString('id-ID', {
                                year: 'numeric',
                                month: 'short',
                                day: 'numeric'
                            })
                        };
                    }
                    return f;
                });
                editId = null;
                document.getElementById('submitBtn').textContent = "Simpan";
            } else {
                // mode tambah baru
                const feedback = {
                    id: Date.now(),
                    tingkat: tingkatPermasalahan,
                    jenis: jenisPermasalahan,
                    cerita: ceritaMasalah,
                    date: new Date().toLocaleDateString('id-ID', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    })
                };
                feedbackData.push(feedback);
            }

            localStorage.setItem('mandalaFeedback', JSON.stringify(feedbackData));
            document.getElementById('feedbackSection').style.display = 'block';
            displayFeedback();
            document.getElementById('feedbackForm').reset();
        }

        // Edit feedback
        function editFeedback(id) {
            const feedback = feedbackData.find(f => f.id === id);
            if (!feedback) return;

            document.getElementById('tingkat-permasalahan').value = feedback.tingkat;
            document.getElementById('jenis-permasalahan').value = feedback.jenis;
            document.getElementById('cerita-masalah').value = feedback.cerita;

            document.getElementById('feedbackForm').scrollIntoView({ behavior: 'smooth' });
            editId = id;

            const submitBtn = document.getElementById('submitBtn');
            submitBtn.textContent = "Update";
            submitBtn.classList.add("enabled");
            submitBtn.style.opacity = "1";
            submitBtn.style.pointerEvents = "auto";
        }

        // Hapus feedback
        function deleteFeedback(id) {
            feedbackData = feedbackData.filter(f => f.id !== id);
            localStorage.setItem('mandalaFeedback', JSON.stringify(feedbackData));
            displayFeedback();
        }

        // Tabs filter
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                currentFilter = this.getAttribute('data-filter');
                displayFeedback();
            });
        });


        // Render feedback cards
        function displayFeedback() {
            const cardsContainer = document.getElementById('feedbackCards');
            cardsContainer.innerHTML = '';

            let filteredFeedback = feedbackData;
            if (currentFilter !== 'all') {
                filteredFeedback = feedbackData.filter(f => f.tingkat === currentFilter);
            }

            const totalCards = filteredFeedback.length;
            const totalPages = Math.ceil(totalCards / cardsPerPage);

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            const startIndex = (currentPage - 1) * cardsPerPage;
            const endIndex = startIndex + cardsPerPage;
            const feedbackToShow = filteredFeedback.slice(startIndex, endIndex);

            if (feedbackToShow.length === 0) {
                cardsContainer.innerHTML = '<p class="no-feedback">Belum ada feedback untuk kategori ini.</p>';
                document.getElementById('pagination').innerHTML = '';
                return;
            }

            feedbackToShow.forEach(feedback => {
                const card = document.createElement('div');
                card.className = 'card';

                let badgeClass = 'green';
                if (feedback.jenis === 'urgent') badgeClass = 'orange';
                else if (feedback.jenis === 'kurang-terlayani') badgeClass = 'red';

                let tingkatClass = 'blue';
                if (feedback.tingkat === 'tinggi') tingkatClass = 'red';
                else if (feedback.tingkat === 'menengah') tingkatClass = 'orange';
                else if (feedback.tingkat === 'rendah') tingkatClass = 'green';

                card.innerHTML = `
                    <div class="badge-wrapper">
                        <span class="badge ${badgeClass}">${getJenisLabel(feedback.jenis)}</span>
                        <span class="badge ${tingkatClass}">${feedback.tingkat}</span>
                    </div>
                    <p>"${feedback.cerita}"</p>
                    <div class="card-footer">
                        <span class="feedback-date">${feedback.date}</span>
                        <div class="actions">
                            <button class="btn-edit" onclick="showEditConfirmPopup(${feedback.id})">Edit</button>
                            <button class="btn-hapus" onclick="showDeleteConfirmPopup(${feedback.id})">Hapus</button>
                        </div>
                    </div>
                `;
                cardsContainer.appendChild(card);
            });

            // Pagination Prev / Next + nomor halaman
            const paginationContainer = document.getElementById('pagination');
            paginationContainer.innerHTML = '';

            if (totalPages > 1) {
                // Tombol Prev
                const prevBtn = document.createElement('button');
                prevBtn.textContent = 'Prev';
                prevBtn.className = 'page-btn';
                prevBtn.disabled = currentPage === 1;
                prevBtn.addEventListener('click', () => {
                    currentPage--;
                    displayFeedback();
                });
                paginationContainer.appendChild(prevBtn);

                // Nomor halaman
                for (let i = 1; i <= totalPages; i++) {
                    const pageBtn = document.createElement('button');
                    pageBtn.textContent = i;
                    pageBtn.className = i === currentPage ? 'page-btn active' : 'page-btn';
                    pageBtn.addEventListener('click', () => {
                        currentPage = i;
                        displayFeedback();
                    });
                    paginationContainer.appendChild(pageBtn);
                }

                // Tombol Next
                const nextBtn = document.createElement('button');
                nextBtn.textContent = 'Next';
                nextBtn.className = 'page-btn';
                nextBtn.disabled = currentPage === totalPages;
                nextBtn.addEventListener('click', () => {
                    currentPage++;
                    displayFeedback();
                });
                paginationContainer.appendChild(nextBtn);
            }
        }


        // Mapping label jenis
        function getJenisLabel(jenis) {
            const labels = {
                'tidak-dapat-dihindari': 'Tidak dapat dihindari',
                'urgent': 'Urgent',
                'kurang-terlayani': 'Kurang Terlayani'
            };
            return labels[jenis] || jenis;
        }

        // Load dari localStorage
        window.addEventListener('load', function() {
            const savedFeedback = localStorage.getItem('mandalaFeedback');
            if (savedFeedback) {
                feedbackData = JSON.parse(savedFeedback);
                if (feedbackData.length > 0) {
                    document.getElementById('feedbackSection').style.display = 'block';
                    displayFeedback();
                }
            }

        });

        // Enable/disable submit button
        function checkFormCompletion() {
            const tingkat = document.getElementById('tingkat-permasalahan').value;
            const jenis = document.getElementById('jenis-permasalahan').value;
            const cerita = document.getElementById('cerita-masalah').value;
            const submitBtn = document.getElementById('submitBtn');

            if (tingkat && jenis && cerita.trim()) {
                submitBtn.classList.add('enabled');
                submitBtn.style.opacity = '1';
                submitBtn.style.pointerEvents = 'auto';
            } else {
                submitBtn.classList.remove('enabled');
                submitBtn.style.opacity = '0.6';
                submitBtn.style.pointerEvents = 'none';
            }
        }

        document.getElementById('tingkat-permasalahan').addEventListener('change', checkFormCompletion);
        document.getElementById('jenis-permasalahan').addEventListener('change', checkFormCompletion);
        document.getElementById('cerita-masalah').addEventListener('input', checkFormCompletion);

        // Function to navigate to form page
        function goToForm() {
            window.location.href = '/form';
        }

        // Edit confirmation popup functionality
        let pendingEditId = null;

        function showEditConfirmPopup(id) {
            pendingEditId = id;
            document.getElementById('editConfirmPopup').style.display = 'block';
        }

        function closeEditConfirmPopup() {
            document.getElementById('editConfirmPopup').style.display = 'none';
            pendingEditId = null;
        }

        function confirmEdit() {
            if (pendingEditId !== null) {
                editFeedback(pendingEditId);
                closeEditConfirmPopup();
            }
        }

        // Save confirmation popup functionality
        function showSaveConfirmPopup() {
            document.getElementById('saveConfirmPopup').style.display = 'block';
        }

        function closeSaveConfirmPopup() {
            document.getElementById('saveConfirmPopup').style.display = 'none';
        }

        function confirmSave() {
            // Call the original save function
            saveFeedback();
            closeSaveConfirmPopup();
        }

        // Delete confirmation popup functionality
        let pendingDeleteId = null;

        function showDeleteConfirmPopup(id) {
            pendingDeleteId = id;
            document.getElementById('deleteConfirmPopup').style.display = 'block';
        }

        function closeDeleteConfirmPopup() {
            document.getElementById('deleteConfirmPopup').style.display = 'none';
            pendingDeleteId = null;
        }

        function confirmDelete() {
            if (pendingDeleteId !== null) {
                deleteFeedback(pendingDeleteId);
                closeDeleteConfirmPopup();
            }
        }

        // Close popup when clicking outside
        window.onclick = function(event) {
            const editPopup = document.getElementById('editConfirmPopup');
            const savePopup = document.getElementById('saveConfirmPopup');
            const deletePopup = document.getElementById('deleteConfirmPopup');

            if (event.target === editPopup) {
                closeEditConfirmPopup();
            }
            if (event.target === savePopup) {
                closeSaveConfirmPopup();
            }
            if (event.target === deletePopup) {
                closeDeleteConfirmPopup();
            }
        }
    </script>

</body>
</html>
@endsection
