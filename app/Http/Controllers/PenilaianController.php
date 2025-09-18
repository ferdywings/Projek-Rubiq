<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PenilaianController extends Controller
{
    public function getReviews(Request $request)
    {
        try {
            $selectedApp = $request->get('app');
            $category = $request->get('category', 'technology');

            if (!$selectedApp) {
                return response()->json([
                    'error' => 'Aplikasi tidak dipilih'
                ], 400);
            }

            // Tentukan file dataset berdasarkan kategori dan aplikasi
            $datasetFile = $this->getDatasetFile($category, $selectedApp);

            if (!$datasetFile || !file_exists(storage_path("app/dataset/{$datasetFile}"))) {
                return response()->json([
                    'error' => 'Dataset tidak ditemukan untuk aplikasi: ' . $selectedApp . ' di kategori: ' . $category
                ], 404);
            }

            // Gunakan streaming approach untuk file besar
            $filePath = storage_path("app/dataset/{$datasetFile}");
            $fileSize = file_exists($filePath) ? filesize($filePath) : 0;
            $isLargeFile = $fileSize > 20 * 1024 * 1024; // 20MB

            if ($isLargeFile) {
                // Untuk file besar, gunakan streaming
                $reviews = $this->filterReviewsByAppStreaming($datasetFile, $selectedApp);
            } else {
                // Untuk file kecil, gunakan approach biasa
                $csvData = $this->readCsvFile($datasetFile);
                $reviews = $this->filterReviewsByApp($csvData, $selectedApp);
            }

            return response()->json([
                'reviews' => $reviews,
                'app' => $selectedApp,
                'category' => $category,
                'total' => count($reviews)
            ]);

        } catch (\Exception $e) {
            \Log::error("Error in getReviews: " . $e->getMessage());
            return response()->json([
                'error' => 'Terjadi kesalahan saat memuat review: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getDatasetFile($category, $app)
    {
        // Mapping untuk menentukan file dataset berdasarkan kategori dan aplikasi
        $categoryMap = [
            'technology' => 'ai_apps_reviews.csv',
            'education' => "education/{$app}.csv",
            'ekonomi' => "ekonomi/{$app}.csv"
        ];

        return $categoryMap[$category] ?? null;
    }

    private function readCsvFile($filename)
    {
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

    private function filterReviewsByApp($csvData, $selectedApp)
    {
        $reviews = [];

        foreach ($csvData as $row) {
            // Normalisasi nama aplikasi untuk perbandingan
            $appName = $row['app_name'] ?? '';

            if (strtolower(trim($appName)) === strtolower(trim($selectedApp))) {
                // Format data sesuai dengan struktur yang diharapkan frontend
                $review = [
                    'app_name' => $appName,
                    'user_name' => $row['user_name'] ?? $row['userName'] ?? 'Pengguna Anonim',
                    'rating' => $this->extractRating($row),
                    'review' => $this->extractReview($row),
                    'date' => $this->extractDate($row)
                ];

                $reviews[] = $review;
            }
        }

        return $reviews;
    }

    private function filterReviewsByAppStreaming($filename, $selectedApp)
    {
        $path = storage_path("app/dataset/{$filename}");
        $reviews = [];

        if (!file_exists($path)) {
            return $reviews;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return $reviews;
        }

        try {
            $header = fgetcsv($handle);

            // Bersihkan BOM dari header
            if (!empty($header)) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) === count($header)) {
                    $rowData = array_combine($header, $row);
                    $appName = $rowData['app_name'] ?? '';

                    if (strtolower(trim($appName)) === strtolower(trim($selectedApp))) {
                        $review = [
                            'app_name' => $appName,
                            'user_name' => $rowData['user_name'] ?? $rowData['userName'] ?? 'Pengguna Anonim',
                            'rating' => $this->extractRating($rowData),
                            'review' => $this->extractReview($rowData),
                            'date' => $this->extractDate($rowData)
                        ];

                        $reviews[] = $review;
                    }
                }
            }
        } finally {
            fclose($handle);
        }

        return $reviews;
    }

    private function extractRating($row)
    {
        // Coba berbagai kemungkinan field rating
        if (isset($row['rating']) && is_numeric($row['rating'])) {
            return (float)$row['rating'];
        }
        if (isset($row['score']) && is_numeric($row['score'])) {
            return (float)$row['score'];
        }
        return 0;
    }

    private function extractReview($row)
    {
        // Coba berbagai kemungkinan field review
        if (isset($row['review']) && !empty($row['review'])) {
            return $row['review'];
        }
        if (isset($row['content']) && !empty($row['content'])) {
            return $row['content'];
        }
        if (isset($row['review_text']) && !empty($row['review_text'])) {
            return $row['review_text'];
        }
        return 'Tidak ada review';
    }

    private function extractDate($row)
    {
        // Coba berbagai kemungkinan field date
        if (isset($row['date']) && !empty($row['date'])) {
            return $row['date'];
        }
        if (isset($row['at']) && !empty($row['at'])) {
            return $row['at'];
        }
        return date('Y-m-d H:i:s');
    }
}
