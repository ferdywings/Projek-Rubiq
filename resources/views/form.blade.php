@extends('layouts.app')

@section('title', 'RUBIQ - Form Input')

@section('content')
<div class="form-page">
    <div class="form-card">
        <form class="form-input" id="inputForm">
            <!-- Personal Information -->
            <div class="form-row">
                <div class="form-group">
                    <label for="nama">Masukan Nama Kamu</label>
                    <input type="text" id="nama" name="nama" placeholder="nama saya.." required>
                </div>

                <div class="form-group">
                    <label for="pekerjaan">Jenis Pekerjaan</label>
                    <input type="text" id="pekerjaan" name="pekerjaan" placeholder="Pekerjaan saya adalah.." required>
                </div>
            </div>

            <!-- Impact Level -->
            <div class="form-group">
                <label for="tingkatan-dampak">Tingkatan dampak</label>
                <div class="select-wrapper">
                    <select id="tingkatan-dampak" name="tingkatan-dampak" required>
                        <option value="">Pilih tingkat dampak</option>
                        <option value="rendah">Rendah</option>
                        <option value="sedang">Sedang</option>
                        <option value="tinggi">Tinggi</option>
                    </select>
                    <div class="select-arrow">▼</div>
                </div>
            </div>

            <!-- Problem Description -->
            <div class="form-group">
                <label for="dampak-masalah">
                    Tuliskan dampak yang terkait dengan permasalahan yang sedang kamu hadapi sekarang.
                    <span class="info-icon" title="Mohon jelaskan dampak yang dirasakan dari masalah yang dihadapi">ⓘ</span>
                </label>
                <textarea id="dampak-masalah" name="dampak-masalah" placeholder="Ceritakan masalah mu disini." required></textarea>
            </div>

            <div class="form-group">
                <label for="alasan-resolusi">
                    Berikan alasan kamu mengapa ingin menyelesaikan permasalahan pada sistem yang berjalan pada saat ini?
                    <span class="info-icon" title="Jelaskan motivasi dan alasan mengapa masalah ini perlu diselesaikan">ⓘ</span>
                </label>
                <textarea id="alasan-resolusi" name="alasan-resolusi" placeholder="Ceritakan masalah mu disini." required></textarea>
            </div>

            <!-- Continue Button -->
            <div class="continue-section">
                <button type="button" class="btn-continue" id="continueBtn" onclick="submitForm()">
                    Lanjutkan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Smooth scrolling */
    html {
        scroll-behavior: smooth;
    }

    /* Smooth transitions for all elements */
    * {
        transition: all 0.3s ease;
    }

    .form-page {
        min-height: 100vh;
        background: #f8f9fa;
        padding: 40px 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        opacity: 0;
        animation: fadeIn 0.6s ease forwards;
    }

    .form-card {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        padding: 40px;
        width: 100%;
        max-width: 1120px;
        margin-bottom: 40px;
        opacity: 0;
        transform: translateY(30px);
        animation: fadeInUp 0.6s ease 0.2s forwards;
    }

    .form-row {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group {
        flex: 1;
        position: relative;
        margin-bottom: 20px;
        opacity: 0;
        transform: translateY(20px);
        animation: fadeInUp 0.5s ease forwards;
    }

    .form-group:nth-child(1) { animation-delay: 0.3s; }
    .form-group:nth-child(2) { animation-delay: 0.4s; }
    .form-group:nth-child(3) { animation-delay: 0.5s; }
    .form-group:nth-child(4) { animation-delay: 0.6s; }
    .form-group:nth-child(5) { animation-delay: 0.7s; }

    .form-group label {
        display: block;
        font-size: 14px;
        margin-bottom: 6px;
        color: #222;
        font-weight: 500;
    }

    .info-icon {
        position: absolute;
        right: 10px;
        top: 38px;
        font-size: 18px;
        color: #666;
    }

    .form-group input {
        width: 100%;
        padding: 8px 12px;
        border: 1.5px solid #a9a9a9;
        border-radius: 6px;
        background: white;
        font-size: 14px;
        color: #a9a9a9;
        transition: all 0.3s ease;
        box-sizing: border-box;
        font-family: inherit;
    }

    .form-group textarea {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ccc;
        border-radius: 8px;
        font-size: 14px;
        color: #666;
        transition: border-color 0.3s ease;
        box-sizing: border-box;
        font-family: inherit;
    }

    .form-group input:focus {
        outline: none;
        border-color: #a9a9a9;
        box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2);
    }

    .form-group textarea:focus {
        outline: none;
        border-color: #a9a9a9;
        box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2);
    }

    .form-group textarea {
        height: 90px;
        resize: vertical;
    }

    .form-group input::placeholder {
        color: #a9a9a9;
        opacity: 0.7;
    }

    .form-group textarea::placeholder {
        color: #c0c0c0;
    }

    .select-wrapper {
        position: relative;
    }

    .select-wrapper select {
        width: 100%;
        padding: 8px 12px;
        border: 1.5px solid #a9a9a9;
        border-radius: 6px;
        background: white;
        font-size: 14px;
        color: #a9a9a9;
        cursor: pointer;
        transition: all 0.3s ease;
        font-family: inherit;
        appearance: none;
    }

    .select-wrapper select:focus {
        outline: none;
        border-color: #a9a9a9;
        box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2);
    }

    .select-arrow {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #a9a9a9;
        pointer-events: none;
        font-size: 10px;
    }

    .continue-section {
        display: flex;
        justify-content: flex-end;
        margin-top: 30px;
        padding: 20px 0;
    }

    .btn-continue {
        background: #4f46e5;
        color: #fff;
        border: none;
        padding: 10px 22px;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 14px;
        box-shadow: 0 2px 8px rgba(79, 70, 229, 0.3);
        opacity: 0;
        transform: translateY(20px);
        animation: fadeInUp 0.5s ease 0.8s forwards;
    }

    .btn-continue:hover:enabled {
        background: #4338ca;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.4);
    }

    .btn-continue:disabled {
        background: #9ca3af;
        cursor: not-allowed;
        opacity: 0.6;
        transform: none;
        box-shadow: none;
    }

    /* Keyframes */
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

    /* Responsive */
    @media (max-width: 1200px) {
        .form-card {
            max-width: 100%;
            margin: 0 20px 40px 20px;
        }
    }

    @media (max-width: 768px) {
        .form-page {
            padding: 20px 15px;
        }

        .form-card {
            padding: 20px;
            margin: 0 10px 40px 10px;
        }

        .form-row {
            flex-direction: column;
            gap: 0;
        }
    }
</style>
@endpush

@push('scripts')
<script>
function submitForm() {
    const form = document.getElementById('inputForm');
    const continueBtn = document.getElementById('continueBtn');

    // Get form data
    const formData = {
        nama: document.getElementById('nama').value,
        pekerjaan: document.getElementById('pekerjaan').value,
        tingkatan_dampak: document.getElementById('tingkatan-dampak').value,
        dampak_masalah: document.getElementById('dampak-masalah').value,
        alasan_resolusi: document.getElementById('alasan-resolusi').value
    };

    // Validate form
    if (!formData.nama.trim() || !formData.pekerjaan.trim() || !formData.tingkatan_dampak ||
        !formData.dampak_masalah.trim() || !formData.alasan_resolusi.trim()) {
        alert('Mohon lengkapi semua field yang diperlukan');
        return;
    }

    // Disable button and show loading
    continueBtn.disabled = true;
    continueBtn.textContent = 'Memproses...';

    // Simulate form processing
    setTimeout(() => {
        // Store form data in localStorage
        localStorage.setItem('formData', JSON.stringify(formData));

        // Show success message
        alert('Form berhasil disubmit! Data telah disimpan.');

        // Reset form
        form.reset();
        continueBtn.disabled = false;
        continueBtn.textContent = 'Lanjutkan';

        // Redirect to next page (optional)
        // window.location.href = '/next-page';
    }, 2000);
}
</script>
@endpush
