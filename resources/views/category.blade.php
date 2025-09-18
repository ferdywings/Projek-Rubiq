@extends('layouts.app')
@section('content')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RUBIQ - Kategori</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/category.css') }}">
    
</head>
<body>

        <!-- CONTENT -->
        <main class="content">
            <h2 class="title">Pilih salah satu dari kategori topik masalah</h2>

            <!-- CATEGORY CARDS -->
            <div class="cards">
                <label class="card selected" data-cat="technology">
                    <input type="radio" name="cat" checked>
                    <div class="thumb"></div>
                    <div class="card-title">Technology</div>
                    <div class="card-desc">Buat study case atau temukan permasalahan terkait teknologi.</div>
                </label>
                <label class="card" data-cat="ekonomi">
                    <input type="radio" name="cat">
                    <div class="thumb"></div>
                    <div class="card-title">Ekonomi</div>
                    <div class="card-desc">Buat study case atau temukan permasalahan terkait Ekonomi.</div>
                </label>
                <label class="card" data-cat="edukasi">
                    <input type="radio" name="cat">
                    <div class="thumb"></div>
                    <div class="card-title">Edukasi</div>
                    <div class="card-desc">Buat study case atau temukan permasalahan terkait Edukasi.</div>
                </label>
                <label class="card coming-soon" data-cat="politik">
                    <input type="radio" name="cat" disabled>
                    <div class="thumb"></div>
                    <div class="ribbon">Coming Soon</div>
                    <div class="card-title">Politik</div>
                    <div class="card-desc">Buat study case atau temukan permasalahan terkait Politik.</div>
                </label>
                <label class="card coming-soon" data-cat="lawfirm">
                    <input type="radio" name="cat" disabled>
                    <div class="thumb"></div>
                    <div class="ribbon">Coming Soon</div>
                    <div class="card-title">Lawfirm</div>
                    <div class="card-desc">Buat study case atau temukan permasalahan terkait teknologi.</div>
                </label>
            </div>

            <!-- CHIPS -->
            <div class="chips-wrap">
                <div class="chips-header">
                    <span>Menampilkan saran hasil berikut :</span>
                    <span class="muted">Menampilkan 10 hasil</span>
                </div>
                <div class="chips" id="chips-container"></div>
                <div class="error-message" id="chips-error"></div>
            </div>

            <!-- FORM -->
            <section class="form-case">
                <h3>Buat Study Case kamu disini</h3>
                <div class="form-grid">
                    <div class="field">
                        <label for="judul">Judul/Tema Masalah <span class="required">*</span></label>
                        <input type="text" id="judul" placeholder="Tuliskan judul masalah kamu disini." required>
                        <div class="error-message" id="judul-error"></div>
                    </div>
                    <div class="field">
                        <label for="tingkat">Seberapa parah tingkat permasalahan yang kamu hadapi ? <span class="required">*</span></label>
                        <select id="tingkat" required>
                            <option value="">Pilih tingkat permasalahan</option>
                            <option value="rendah">Rendah</option>
                            <option value="sedang">Sedang</option>
                            <option value="tinggi">Tinggi</option>
                        </select>
                        <div class="error-message" id="tingkat-error"></div>
                    </div>
                </div>

                <div class="field">
                    <label for="deskripsi">Ceritakan masalah yang kamu hadapi sesuai kategori yang kamu pilih. <span class="required">*</span></label>
                    <textarea id="deskripsi" placeholder="Ceritakan masalahmu disini." required></textarea>
                    <div class="error-message" id="deskripsi-error"></div>
                </div>

                <div class="actions">
                    <button class="btn btn-primary" id="lanjutkan-btn" onclick="goToRecommendations()" disabled>Lanjutkan</button>
                </div>
            </section>
        </main>
    </div>

    <!-- SCRIPT -->
    <script>
    (function() {
        const cards = document.querySelectorAll('.cards .card');
        const chipsContainer = document.querySelector('#chips-container');
        const headerCount = document.querySelector('.chips-header .muted');
        const lanjutkanBtn = document.getElementById('lanjutkan-btn');

        // Form elements
        const judulInput = document.getElementById('judul');
        const tingkatSelect = document.getElementById('tingkat');
        const deskripsiTextarea = document.getElementById('deskripsi');

        // Error elements
        const judulError = document.getElementById('judul-error');
        const tingkatError = document.getElementById('tingkat-error');
        const deskripsiError = document.getElementById('deskripsi-error');
        const chipsError = document.getElementById('chips-error');

        const suggestions = {
            technology: ['Artificial Intelligence','Deep Learning','Natural Language Processing','Computer Vision','Robotics','Blockchain','Internet of Things'],
            ekonomi: ['Perbankan','Investasi','Akuntansi','Manajemen Risiko','UMKM','Perpajakan','Ekonomi Makro'],
            edukasi: ['Kurikulum','E-Learning','Penilaian','STEM','Bahasa','Pendidikan Khusus','EdTech'],
            politik: [],
            lawfirm: []
        };

        function renderChips(cat) {
            const list = suggestions[cat] || [];
            if (!chipsContainer) return;

            // Add transition class for smooth animation
            chipsContainer.classList.add('chips-container-transition', 'chips-container-fade-out');

            setTimeout(() => {
                // Cek apakah kategori Coming Soon
                if (cat === 'politik' || cat === 'lawfirm') {
                    chipsContainer.innerHTML = '<span class="muted">Coming soon</span>';
                    if (headerCount) headerCount.textContent = 'Menampilkan 0 hasil';
                    // Sembunyikan form case untuk kategori Coming Soon
                    hideFormCase();
                } else if (list.length === 0) {
                    chipsContainer.innerHTML = '<span class="muted">Coming soon</span>';
                    if (headerCount) headerCount.textContent = 'Menampilkan 0 hasil';
                } else {
                    chipsContainer.innerHTML = list.map(t => `<label class="chip"><input type="checkbox"> ${t}</label>`).join('');
                    if (headerCount) headerCount.textContent = `Menampilkan ${list.length} hasil`;
                    // Tampilkan form case untuk kategori yang tersedia
                    showFormCase();

                    // Add event listeners to new chips
                    const chipInputs = chipsContainer.querySelectorAll('input[type="checkbox"]');
                    chipInputs.forEach(input => {
                        input.addEventListener('change', validateForm);
                    });
                }

                // Fade in with new content
                chipsContainer.classList.remove('chips-container-fade-out');
                chipsContainer.classList.add('chips-container-fade-in');

                validateForm();
            }, 200);
        }

        function hideFormCase() {
            const formCase = document.querySelector('.form-case');
            if (formCase) {
                formCase.classList.add('hidden');
                formCase.classList.remove('visible');
                setTimeout(() => {
                    formCase.style.display = 'none';
                }, 400);
            }
        }

        function showFormCase() {
            const formCase = document.querySelector('.form-case');
            if (formCase) {
                formCase.style.display = 'block';
                // Force reflow
                formCase.offsetHeight;
                formCase.classList.remove('hidden');
                formCase.classList.add('visible');
            }
        }

        function validateForm() {
            let isValid = true;

            if (!judulInput.value.trim()) {
                showError(judulError, 'Judul masalah harus diisi');
                isValid = false;
            } else {
                hideError(judulError);
            }

            if (!tingkatSelect.value) {
                showError(tingkatError, 'Tingkat permasalahan harus dipilih');
                isValid = false;
            } else {
                hideError(tingkatError);
            }

            if (!deskripsiTextarea.value.trim()) {
                showError(deskripsiError, 'Deskripsi masalah harus diisi');
                isValid = false;
            } else {
                hideError(deskripsiError);
            }

            const selectedChips = chipsContainer.querySelectorAll('input[type="checkbox"]:checked');
            if (selectedChips.length === 0) {
                showError(chipsError, 'Pilih minimal satu saran hasil');
                isValid = false;
            } else {
                hideError(chipsError);
            }

            lanjutkanBtn.disabled = !isValid;
            console.log('validateForm result:', {
                isValid: isValid,
                buttonDisabled: lanjutkanBtn.disabled,
                buttonText: lanjutkanBtn.textContent
            });
            return isValid;
        }

        function showError(errorElement, message) {
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.style.display = 'block';
                errorElement.classList.add('show');
                setTimeout(() => {
                    errorElement.classList.remove('show');
                }, 500);
            }
        }

        function hideError(errorElement) {
            if (errorElement) {
                errorElement.style.display = 'none';
                errorElement.classList.remove('show');
            }
        }

        judulInput.addEventListener('input', validateForm);
        tingkatSelect.addEventListener('change', validateForm);
        deskripsiTextarea.addEventListener('input', validateForm);

        cards.forEach(card => {
            card.addEventListener('click', function() {
                const cat = this.getAttribute('data-cat') || 'technology';

                // Cek apakah kategori Coming Soon
                if (cat === 'politik' || cat === 'lawfirm') {
                    // Jangan lakukan apa-apa untuk kategori Coming Soon
                    return;
                }

                // Add smooth transition for card selection
                cards.forEach(c => {
                    c.classList.remove('selected');
                    c.style.transform = '';
                });

                this.classList.add('selected');
                const input = this.querySelector('input[type="radio"]');
                if (input) input.checked = true;

                // Add a subtle bounce effect
                this.style.transform = 'scale(1.05)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 200);

                renderChips(cat);
            });
        });

        // Clear form data when page loads
        function clearFormData() {
            console.log('=== CLEARING FORM DATA ===');

            // Clear all form inputs with multiple methods
            if (judulInput) {
                judulInput.value = '';
                judulInput.setAttribute('value', '');
            }
            if (tingkatSelect) {
                tingkatSelect.value = '';
                tingkatSelect.selectedIndex = 0;
            }
            if (deskripsiTextarea) {
                deskripsiTextarea.value = '';
                deskripsiTextarea.innerHTML = '';
            }
            console.log('Form inputs cleared');

            // Reset to default category (Technology)
            cards.forEach(c => c.classList.remove('selected'));
            const defaultCard = document.querySelector('[data-cat="technology"]');
            if (defaultCard) {
                defaultCard.classList.add('selected');
                const input = defaultCard.querySelector('input[type="radio"]');
                if (input) input.checked = true;
            }
            console.log('Category reset to Technology');

            // Clear any saved form data from localStorage
            localStorage.removeItem('categoryFormData');
            console.log('localStorage cleared');

            // Render chips for default category
            renderChips('technology');
            console.log('Chips rendered for Technology');

            // Ensure all chips are unchecked with multiple attempts
            setTimeout(() => {
                const chipInputs = chipsContainer.querySelectorAll('input[type="checkbox"]');
                chipInputs.forEach(input => {
                    input.checked = false;
                    input.removeAttribute('checked');
                });
                console.log('All chips unchecked');
            }, 100);

            setTimeout(() => {
                const chipInputs = chipsContainer.querySelectorAll('input[type="checkbox"]');
                chipInputs.forEach(input => {
                    input.checked = false;
                    input.removeAttribute('checked');
                });
                console.log('All chips unchecked (second attempt)');
            }, 300);

            // Validate form (should be invalid since all fields are empty)
            validateForm();

            // Ensure button is properly disabled after clearing
            const lanjutkanBtn = document.getElementById('lanjutkan-btn');
            if (lanjutkanBtn) {
                lanjutkanBtn.disabled = true;
                lanjutkanBtn.textContent = 'Lanjutkan';
                lanjutkanBtn.classList.remove('loading');
                console.log('Button state:', {
                    disabled: lanjutkanBtn.disabled,
                    text: lanjutkanBtn.textContent,
                    hasLoading: lanjutkanBtn.classList.contains('loading')
                });
            }

            console.log('Form validated');
            console.log('========================');
        }

        // Clear form data immediately when script loads
        clearFormData();

        // Also clear when page loads
        window.onload = function() {
            clearFormData();
        };

        // Clear when page becomes visible (for back/forward navigation)
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                clearFormData();
            }
        });

        // Clear when page focus (for tab switching)
        window.addEventListener('focus', function() {
            clearFormData();
        });

        // Clear when page is shown (for back/forward navigation)
        window.addEventListener('pageshow', function(event) {
            clearFormData();
        });

        // Clear when page is loaded via navigation
        window.addEventListener('popstate', function(event) {
            clearFormData();
        });

        window.goToRecommendations = function() {
            if (validateForm()) {
                const lanjutkanBtn = document.getElementById('lanjutkan-btn');

                // Add loading state
                lanjutkanBtn.classList.add('loading');
                lanjutkanBtn.disabled = true;
                lanjutkanBtn.textContent = 'Memproses...';

                // Simulate processing time for better UX
                setTimeout(() => {
                    const selectedCard = document.querySelector('.card.selected');
                    const category = selectedCard ? selectedCard.getAttribute('data-cat') : 'technology';
                    const formData = {
                        judul: judulInput.value.trim(),
                        tingkat: tingkatSelect.value,
                        deskripsi: deskripsiTextarea.value.trim(),
                        kategori: category,
                        chips: Array.from(chipsContainer.querySelectorAll('input[type="checkbox"]:checked')).map(c => c.parentElement.textContent.trim())
                    };
                    localStorage.setItem('categoryFormData', JSON.stringify(formData));

                    // Clear form before navigating
                    clearFormData();

                    window.location.href = `/rekomendasi?category=${category}`;
                }, 800);
            }
        };
    })();
    </script>
</body>
</html>
@endsection
