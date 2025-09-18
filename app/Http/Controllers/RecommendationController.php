<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RecommendationController extends Controller
{
    public function getRecommendations($category)
    {
        try {
            // Tentukan file dataset berdasarkan kategori
            $datasetFile = $this->getDatasetFile($category);            if (!$datasetFile) {
                return response()->json([
                    'error' => 'Dataset tidak ditemukan untuk kategori: ' . $category
                ], 404);
            }

            // Untuk folder ekonomi, tidak perlu cek file_exists
            if ($datasetFile !== 'ekonomi' && !file_exists(storage_path("app/dataset/{$datasetFile}"))) {
                return response()->json([
                    'error' => 'Dataset tidak ditemukan untuk kategori: ' . $category . ' (File: ' . $datasetFile . ')'
                ], 404);
            }

            // Baca file CSV
            $csvData = $this->readCsvFile($datasetFile);

            // Ekstrak aplikasi unik dari dataset
            $recommendations = $this->extractRecommendations($csvData, $category);

            return response()->json([
                'recommendations' => $recommendations,
                'category' => $category,
                'total' => count($recommendations)
            ]);

        } catch (\Exception $e) {
            \Log::error("Error in getRecommendations for category {$category}: " . $e->getMessage());
            \Log::error("Stack trace: " . $e->getTraceAsString());
            return response()->json([
                'error' => 'Terjadi kesalahan saat memuat rekomendasi: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getDatasetFile($category)
    {
        $categoryMap = [
            'technology' => 'ai_apps_reviews.csv',
            'education' => 'education', // Folder untuk education
            'ekonomi' => 'ekonomi' // Folder untuk ekonomi
        ];

        return $categoryMap[$category] ?? null;
    }

    private function readCsvFile($filename)
    {
        // Jika filename adalah folder (untuk ekonomi atau education)
        if ($filename === 'ekonomi') {
            return $this->readEconomiFolder();
        }

        if ($filename === 'education') {
            return $this->readEducationFolder();
        }

        $path = storage_path("app/dataset/{$filename}");

        if (!file_exists($path)) {
            throw new \Exception("File dataset tidak ditemukan: {$filename}");
        }

        $data = [];
        $handle = fopen($path, 'r');

        if ($handle !== false) {
            $header = fgetcsv($handle); // Baca header

            // Bersihkan BOM dari header
            if (!empty($header)) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }

            while (($row = fgetcsv($handle)) !== false) {
                // Pastikan jumlah kolom sama dengan header
                if (count($row) === count($header)) {
                    $data[] = array_combine($header, $row);
                } else {
                    // Skip row dengan jumlah kolom tidak sesuai
                }
            }

            fclose($handle);
        }

        return $data;
    }

    private function readEconomiFolder()
    {
        $folderPath = storage_path("app/dataset/ekonomi");
        $csvData = [];

        if (!is_dir($folderPath)) {
            throw new \Exception("Folder ekonomi tidak ditemukan");
        }

        $files = glob($folderPath . '/*.csv');

        if (empty($files)) {
            throw new \Exception("Tidak ada file CSV di folder ekonomi");
        }

        foreach ($files as $file) {
            $handle = fopen($file, 'r');

            if ($handle === false) {
                continue; // Skip file yang tidak bisa dibuka
            }

            try {
                $header = fgetcsv($handle);

                // Bersihkan BOM dari header
                if (!empty($header)) {
                    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
                }

                $rowCount = 0;
                while (($row = fgetcsv($handle)) !== false && $rowCount < 10000) {
                    if (count($row) === count($header)) {
                        $csvData[] = array_combine($header, $row);
                        $rowCount++;
                    }
                }
            } finally {
                fclose($handle);
            }
        }

        return $csvData;
    }

    private function readEducationFolder()
    {
        $folderPath = storage_path("app/dataset/education");
        $csvData = [];

        if (!is_dir($folderPath)) {
            throw new \Exception("Folder education tidak ditemukan");
        }

        $files = glob($folderPath . '/*.csv');

        if (empty($files)) {
            throw new \Exception("Tidak ada file CSV di folder education");
        }

        foreach ($files as $file) {
            $handle = fopen($file, 'r');

            if ($handle === false) {
                continue; // Skip file yang tidak bisa dibuka
            }

            try {
                $header = fgetcsv($handle);

                // Bersihkan BOM dari header
                if (!empty($header)) {
                    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
                }

                while (($row = fgetcsv($handle)) !== false) {
                    if (count($row) === count($header)) {
                        $csvData[] = array_combine($header, $row);

                        // Batasi jumlah data untuk menghindari memory issue
                        if (count($csvData) >= 10000) {
                            break;
                        }
                    }
                }
            } finally {
                fclose($handle);
            }
        }

        return $csvData;
    }

    private function extractRecommendations($csvData, $category)
    {
        $apps = [];
        $appCounts = [];

        foreach ($csvData as $row) {
            $appName = $row['app_name'] ?? null;

            if ($appName) {
                if (!isset($appCounts[$appName])) {
                    $appCounts[$appName] = 0;
                    $apps[$appName] = [
                        'name' => $appName,
                        'description' => $this->getAppDescription($appName, $category),
                        'rating' => 0,
                        'review_count' => 0
                    ];
                }

                $appCounts[$appName]++;

                // Hitung rating rata-rata - cek berbagai kemungkinan field rating
                $rating = null;
                if (isset($row['rating']) && is_numeric($row['rating'])) {
                    $rating = (float)$row['rating'];
                } elseif (isset($row['score']) && is_numeric($row['score'])) {
                    $rating = (float)$row['score'];
                }

                if ($rating !== null) {
                    $apps[$appName]['rating'] = ($apps[$appName]['rating'] * ($appCounts[$appName] - 1) + $rating) / $appCounts[$appName];
                }
            }
        }

        // Hitung review count yang akurat untuk setiap aplikasi
        foreach ($apps as $appName => &$app) {
            $app['review_count'] = $this->getActualReviewCount($appName, $category);
        }

        // Urutkan berdasarkan rating dan jumlah review
        uasort($apps, function($a, $b) {
            if ($a['rating'] == $b['rating']) {
                return $b['review_count'] - $a['review_count'];
            }
            return $b['rating'] - $a['rating'];
        });

        return array_values($apps);
    }

    private function getActualReviewCount($appName, $category)
    {
        $count = 0;

        if ($category === 'ekonomi') {
            $filePath = storage_path("app/dataset/ekonomi/{$appName}.csv");
        } elseif ($category === 'education') {
            $filePath = storage_path("app/dataset/education/{$appName}.csv");
        } elseif ($category === 'technology') {
            $filePath = storage_path("app/dataset/ai_apps_reviews.csv");
        } else {
            return 0;
        }

        if (file_exists($filePath)) {
            $handle = fopen($filePath, 'r');
            if ($handle !== false) {
                // Skip header
                fgetcsv($handle);

                // Count rows for specific app
                while (($row = fgetcsv($handle)) !== false) {
                    if ($category === 'technology') {
                        // For technology, check if app_name matches
                        if (isset($row[0]) && strtolower(trim($row[0])) === strtolower(trim($appName))) {
                            $count++;
                        }
                    } else {
                        // For ekonomi and education, count all rows
                        $count++;
                    }
                }
                fclose($handle);
            }
        }

        return $count;
    }

    private function getAppDescription($appName, $category)
    {
        $descriptions = [
            'technology' => [
                'ChatGPT' => 'ChatGPT adalah asisten AI yang dapat membantu dengan berbagai tugas seperti menulis, coding, analisis, dan percakapan.',
                'Character AI' => 'Character AI adalah platform untuk berinteraksi dengan karakter AI yang dapat disesuaikan untuk berbagai kebutuhan.',
                'Claude AI' => 'Claude AI adalah asisten AI yang dirancang untuk membantu dengan tugas-tugas kompleks dan analisis mendalam.',
                'Gemini' => 'Gemini adalah model AI multimodal Google yang dapat memahami dan menghasilkan teks, gambar, dan kode.',
                'DeepL Translate' => 'DeepL Translate adalah layanan terjemahan AI yang sangat akurat untuk berbagai bahasa.',
                'Notion AI' => 'Notion AI adalah fitur kecerdasan buatan terintegrasi dalam platform Notion untuk produktivitas.',
                'Replika' => 'Replika adalah AI companion yang dapat menjadi teman bicara dan pendengar yang baik.'
            ],
            'education' => [
                'Duolingo' => 'Duolingo adalah aplikasi pembelajaran bahasa yang menyenangkan dan efektif dengan sistem gamifikasi.',
                'Edmodo' => 'Edmodo adalah platform pembelajaran online yang menghubungkan guru, siswa, dan orang tua dalam lingkungan belajar digital.',
                'Quizizz' => 'Quizizz adalah platform pembelajaran interaktif yang memungkinkan guru membuat kuis dan permainan edukatif.',
                'Udemy' => 'Udemy adalah platform pembelajaran online dengan ribuan kursus dalam berbagai bidang dari instruktur profesional.'
            ],
            'ekonomi' => [
                'Stockbit' => 'Stockbit adalah platform investasi saham yang memudahkan trading dan investasi di pasar modal Indonesia.',
                'Dana' => 'Dana adalah aplikasi dompet digital yang memudahkan transaksi keuangan dan pembayaran online.',
                'OVO' => 'OVO adalah platform pembayaran digital yang menyediakan berbagai layanan keuangan dan lifestyle.',
                'GoPay' => 'GoPay adalah dompet digital dari Gojek yang memudahkan pembayaran dan transaksi keuangan.',
                'Flip' => 'Flip adalah platform transfer uang dan pembayaran digital yang memudahkan transaksi keuangan.'
            ]
        ];

        return $descriptions[$category][$appName] ?? "Aplikasi {$appName} yang berguna untuk kategori {$category}.";
    }
}
