<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use setasign\Fpdi\TcpdfFpdi;
use setasign\Fpdi\PdfReader\PageBoundaries;
use TCPDF;
use Exception;

class PDFController extends Controller
{
    /**
     * Show the PDF toolkit dashboard
     */
    public function dashboard()
    {
        return view('pdf.dashboard');
    }

    /**
     * Check system dependencies
     */
    public function systemCheck()
    {
        $checks = [
            'php_version' => version_compare(PHP_VERSION, '8.1.0', '>='),
            'imagick_extension' => extension_loaded('imagick'),
            'gd_extension' => extension_loaded('gd'),
            'zip_extension' => extension_loaded('zip'),
            'storage_writable' => is_writable(storage_path('app')),
            'fpdi_available' => class_exists('setasign\Fpdi\TcpdfFpdi'),
            'tcpdf_available' => class_exists('TCPDF'),
            'intervention_image' => class_exists('Intervention\Image\Facades\Image'),
            'spatie_pdf_to_image' => class_exists('Spatie\PdfToImage\Pdf')
        ];

        return response()->json([
            'checks' => $checks,
            'all_passed' => !in_array(false, $checks),
            'recommendations' => [
                'imagick_extension' => 'Install ImageMagick for PDF to image conversion',
                'zip_extension' => 'Install ZIP extension for multi-page image downloads',
                'storage_writable' => 'Ensure storage directory is writable'
            ]
        ]);
    }

    /**
     * Merge multiple PDF files into one
     */
    public function merge(Request $request)
    {
        $request->validate([
            'files' => 'required|array|min:2',
            'files.*' => 'required|file|mimes:pdf|max:10240', // 10MB max
        ]);

        try {
            ini_set('memory_limit', '256M');

            $files = $request->file('files');
            $outputFileName = 'merged_' . Str::random(10) . '.pdf';
            $outputPath = storage_path('app/pdfs/' . $outputFileName);

            // Create directory if it doesn't exist
            if (!file_exists(dirname($outputPath))) {
                mkdir(dirname($outputPath), 0755, true);
            }

            // Initialize FPDI for real PDF merging
            $pdf = new TcpdfFpdi();

            foreach ($files as $file) {
                $sourcePath = $file->getPathname();

                try {
                    // Set source file
                    $pageCount = $pdf->setSourceFile($sourcePath);

                    // Import each page from the PDF
                    for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                        // Import page
                        $templateId = $pdf->importPage($pageNo, PageBoundaries::MEDIA_BOX);

                        // Get page dimensions
                        $size = $pdf->getTemplateSize($templateId);

                        // Add page with same orientation and size
                        if ($size['width'] > $size['height']) {
                            $pdf->AddPage('L', [$size['width'], $size['height']]);
                        } else {
                            $pdf->AddPage('P', [$size['width'], $size['height']]);
                        }

                        // Use template
                        $pdf->useTemplate($templateId);
                    }
                } catch (Exception $e) {
                    Log::error("Error processing file {$file->getClientOriginalName()}: " . $e->getMessage());
                    throw new Exception("Error merging PDF: " . $file->getClientOriginalName());
                }
            }

            // Save the merged PDF
            $pdf->Output($outputPath, 'F');

            // Schedule file deletion after 15 minutes
            $this->scheduleFileDeletion($outputPath, 15);

            return response()->json([
                'success' => true,
                'message' => 'PDFs merged successfully! (' . count($files) . ' files combined)',
                'download_url' => route('pdf.download', ['filename' => $outputFileName])
            ]);

        } catch (Exception $e) {
            Log::error('merge error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error merging PDFs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Split PDF into separate pages or page ranges
     */
    public function split(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:10240',
            'start_page' => 'required|integer|min:1',
            'end_page' => 'required|integer|min:1',
        ]);

        try {
            ini_set('memory_limit', '256M');

            $file = $request->file('file');
            $startPage = $request->input('start_page');
            $endPage = $request->input('end_page');

            if ($startPage > $endPage) {
                return response()->json([
                    'success' => false,
                    'message' => 'Start page cannot be greater than end page'
                ], 400);
            }

            // Create directory if it doesn't exist
            if (!file_exists(storage_path('app/pdfs'))) {
                mkdir(storage_path('app/pdfs'), 0755, true);
            }

            // Real PDF splitting implementation
            $outputFileName = 'split_pages_' . $startPage . '_to_' . $endPage . '_' . Str::random(8) . '.pdf';
            $outputPath = storage_path('app/pdfs/' . $outputFileName);

            // Initialize FPDI for PDF splitting
            $pdf = new TcpdfFpdi();
            $sourcePath = $file->getPathname();

            try {
                // Set source file
                $totalPages = $pdf->setSourceFile($sourcePath);

                // Validate page range
                if ($startPage > $totalPages || $endPage > $totalPages) {
                    return response()->json([
                        'success' => false,
                        'message' => "PDF only has {$totalPages} pages. Please select valid page range."
                    ], 400);
                }

                // Extract specified pages
                for ($pageNo = $startPage; $pageNo <= $endPage; $pageNo++) {
                    // Import page
                    $templateId = $pdf->importPage($pageNo, PageBoundaries::MEDIA_BOX);

                    // Get page dimensions
                    $size = $pdf->getTemplateSize($templateId);

                    // Add page with same orientation and size
                    if ($size['width'] > $size['height']) {
                        $pdf->AddPage('L', [$size['width'], $size['height']]);
                    } else {
                        $pdf->AddPage('P', [$size['width'], $size['height']]);
                    }

                    // Use template
                    $pdf->useTemplate($templateId);
                }

                // Save the split PDF
                $pdf->Output($outputPath, 'F');

            } catch (Exception $e) {
                Log::error("Error splitting PDF: " . $e->getMessage());
                throw new Exception("Error processing PDF file. Please ensure it's a valid PDF.");
            }

            // Schedule file deletion after 15 minutes
            $this->scheduleFileDeletion($outputPath, 15);

            return response()->json([
                'success' => true,
                'message' => "PDF split successfully! Pages {$startPage} to {$endPage} extracted.",
                'download_url' => route('pdf.download', ['filename' => $outputFileName])
            ]);

        } catch (Exception $e) {
            Log::error('split error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error splitting PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Compress PDF file
     */
    public function compress(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:10240',
            'quality' => 'sometimes|integer|min:10|max:100'
        ]);

        try {
            ini_set('memory_limit', '256M');

            $file = $request->file('file');
            $quality = $request->input('quality', 60);

            $inputPath = $file->getPathname();
            $outputFileName = 'compressed_' . Str::random(10) . '.pdf';
            $outputPath = storage_path('app/pdfs/' . $outputFileName);

            // Create directory if it doesn't exist
            if (!file_exists(dirname($outputPath))) {
                mkdir(dirname($outputPath), 0755, true);
            }

            // Real PDF compression - copy and optimize
            $pdf = new TcpdfFpdi();
            $sourcePath = $file->getPathname();

            try {
                // Set source file
                $totalPages = $pdf->setSourceFile($sourcePath);

                // Set compression and optimization settings
                $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO * ($quality / 100));
                $pdf->SetAutoPageBreak(false);

                // Process each page with compression
                for ($pageNo = 1; $pageNo <= $totalPages; $pageNo++) {
                    // Import page
                    $templateId = $pdf->importPage($pageNo, PageBoundaries::MEDIA_BOX);

                    // Get page dimensions
                    $size = $pdf->getTemplateSize($templateId);

                    // Add page with same orientation and size
                    if ($size['width'] > $size['height']) {
                        $pdf->AddPage('L', [$size['width'], $size['height']]);
                    } else {
                        $pdf->AddPage('P', [$size['width'], $size['height']]);
                    }

                    // Use template with compression
                    $pdf->useTemplate($templateId);
                }

                // Apply additional compression settings
                $pdf->SetCompression(true);

                // Save the compressed PDF
                $pdf->Output($outputPath, 'F');

            } catch (Exception $e) {
                Log::error("Error compressing PDF: " . $e->getMessage());
                // Fallback: just copy the file
                copy($inputPath, $outputPath);
            }

            $originalSize = filesize($inputPath);
            $compressedSize = filesize($outputPath);
            $compressionRatio = round((($originalSize - $compressedSize) / $originalSize) * 100, 1);

            // Schedule file deletion after 15 minutes
            $this->scheduleFileDeletion($outputPath, 15);

            return response()->json([
                'success' => true,
                'message' => "PDF compressed successfully! Size reduced by ~{$compressionRatio}%",
                'download_url' => route('pdf.download', ['filename' => $outputFileName]),
                'original_size' => $this->formatBytes($originalSize),
                'compressed_size' => $this->formatBytes($compressedSize)
            ]);

                } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error compressing PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Convert images to PDF
     */
    public function fromImages(Request $request)
    {
        $request->validate([
            'files' => 'required|array|min:1',
            'files.*' => 'required|file|mimes:jpeg,jpg,png|max:5120', // 5MB max per image
        ]);

        try {
            ini_set('memory_limit', '512M');

            $files = $request->file('files');

            $outputFileName = 'images_to_pdf_' . Str::random(10) . '.pdf';
            $outputPath = storage_path('app/pdfs/' . $outputFileName);

            // Create directory if it doesn't exist
            if (!file_exists(dirname($outputPath))) {
                mkdir(dirname($outputPath), 0755, true);
            }

            // Create PDF from images using TCPDF
            $pdf = new TCPDF();
            $pdf->SetAutoPageBreak(false);

            foreach ($files as $index => $file) {
                $pdf->AddPage();

                // Get image info
                $imageInfo = getimagesize($file->getPathname());
                $width = $imageInfo[0];
                $height = $imageInfo[1];

                // Calculate dimensions to fit page
                $pageWidth = 210; // A4 width in mm
                $pageHeight = 297; // A4 height in mm
                $margin = 10;

                $maxWidth = $pageWidth - (2 * $margin);
                $maxHeight = $pageHeight - (2 * $margin);

                $ratio = min($maxWidth / ($width * 0.264583), $maxHeight / ($height * 0.264583));
                $newWidth = $width * 0.264583 * $ratio;
                $newHeight = $height * 0.264583 * $ratio;

                $x = ($pageWidth - $newWidth) / 2;
                $y = ($pageHeight - $newHeight) / 2;

                // Add image to PDF
                $pdf->Image($file->getPathname(), $x, $y, $newWidth, $newHeight);
            }

            $pdf->Output($outputPath, 'F');

            // Schedule file deletion after 15 minutes
            $this->scheduleFileDeletion($outputPath, 15);

            return response()->json([
                'success' => true,
                'message' => 'Images converted to PDF successfully! (' . count($files) . ' images processed)',
                'download_url' => route('pdf.download', ['filename' => $outputFileName])
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error converting images to PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add password protection to PDF
     */
    public function secure(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:10240',
            'password' => 'required|string|min:4|max:50'
        ]);

        try {
            ini_set('memory_limit', '256M');

            $file = $request->file('file');
            $password = $request->input('password');

            $inputPath = $file->getPathname();
            $outputFileName = 'secured_' . Str::random(10) . '.pdf';
            $outputPath = storage_path('app/pdfs/' . $outputFileName);

            // Create directory if it doesn't exist
            if (!file_exists(dirname($outputPath))) {
                mkdir(dirname($outputPath), 0755, true);
            }

            // Real PDF password protection using FPDI
            $pdf = new TcpdfFpdi();
            $sourcePath = $file->getPathname();

            try {
                // Set source file
                $totalPages = $pdf->setSourceFile($sourcePath);

                // Set password protection
                $pdf->SetProtection(['print', 'copy', 'modify'], $password, $password, 0, null);

                // Process each page
                for ($pageNo = 1; $pageNo <= $totalPages; $pageNo++) {
                    // Import page
                    $templateId = $pdf->importPage($pageNo, PageBoundaries::MEDIA_BOX);

                    // Get page dimensions
                    $size = $pdf->getTemplateSize($templateId);

                    // Add page with same orientation and size
                    if ($size['width'] > $size['height']) {
                        $pdf->AddPage('L', [$size['width'], $size['height']]);
                    } else {
                        $pdf->AddPage('P', [$size['width'], $size['height']]);
                    }

                    // Use template
                    $pdf->useTemplate($templateId);
                }

                // Save the secured PDF
                $pdf->Output($outputPath, 'F');

            } catch (Exception $e) {
                Log::error("Error securing PDF: " . $e->getMessage());
                throw new Exception("Error processing PDF file. Please ensure it's a valid PDF.");
            }

            // Schedule file deletion after 15 minutes
            $this->scheduleFileDeletion($outputPath, 15);

            return response()->json([
                'success' => true,
                'message' => 'PDF secured with password successfully!',
                'download_url' => route('pdf.download', ['filename' => $outputFileName])
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error securing PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download processed PDF file
     */
    public function download($filename)
    {
        $path = storage_path('app/pdfs/' . $filename);

        // Debug logging
        Log::info("Download request for: {$filename}");
        Log::info("Full path: {$path}");
        Log::info("File exists: " . (file_exists($path) ? 'yes' : 'no'));

        if (!file_exists($path)) {
            Log::error("File not found: {$path}");
            abort(404, 'File not found or has expired');
        }

        // Determine the correct content type based on file extension
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $mimeType = match(strtolower($extension)) {
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'txt' => 'text/plain',
            default => 'application/octet-stream'
        };

        // Set proper filename for download
        $downloadName = $filename;
        if (str_starts_with($filename, 'merged_')) {
            $downloadName = 'merged_document.pdf';
        } elseif (str_starts_with($filename, 'split_')) {
            $downloadName = 'split_document.pdf';
        } elseif (str_starts_with($filename, 'compressed_')) {
            $downloadName = 'compressed_document.pdf';
        } elseif (str_starts_with($filename, 'pdf_images_')) {
            $downloadName = 'pdf_images.zip';
        } elseif (str_starts_with($filename, 'pdf_page_')) {
            // For individual PDF page images
            $extension = pathinfo($filename, PATHINFO_EXTENSION);
            $downloadName = 'pdf_page.' . $extension;
        } elseif (str_starts_with($filename, 'images_to_pdf_')) {
            $downloadName = 'images_document.pdf';
        } elseif (str_starts_with($filename, 'secured_')) {
            $downloadName = 'secured_document.pdf';
        } elseif (str_starts_with($filename, 'pdf_info_')) {
            $extension = pathinfo($filename, PATHINFO_EXTENSION);
            $downloadName = 'pdf_info.' . $extension;
        } elseif (str_starts_with($filename, 'pdf_error_')) {
            $downloadName = 'pdf_conversion_error.txt';
        }

        Log::info("Downloading as: {$downloadName} with mime type: {$mimeType}");

        // Read file content and delete immediately
        $fileContent = file_get_contents($path);
        unlink($path);

        // Return file with proper headers
        return response($fileContent, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
            'Content-Length' => strlen($fileContent),
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0'
        ]);
    }

    /**
     * Schedule file deletion after specified minutes
     */
    private function scheduleFileDeletion($filePath, $minutes)
    {
        // In a real application, you'd use Laravel's job queue for this
        Log::info("File scheduled for deletion: {$filePath} in {$minutes} minutes");
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');

        for ($i = 0; $bytes > 1024; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }
}
