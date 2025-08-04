<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ darkMode: false }" :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'PDF MasterHub') }} - All-in-One PDF Toolkit</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Tailwind CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Dropzone.js -->
    <link rel="stylesheet" href="https://unpkg.com/dropzone@5/dist/min/dropzone.min.css" type="text/css" />
    <script src="https://unpkg.com/dropzone@5/dist/min/dropzone.min.js"></script>

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease-out;
        }

        .animate-pulse-gentle {
            animation: pulse 2s infinite;
        }

        .dropzone {
            border: 2px dashed #e5e7eb !important;
            border-radius: 12px !important;
            background: #f9fafb !important;
            min-height: 120px !important;
            transition: all 0.3s ease !important;
        }

        .dropzone:hover {
            border-color: #3b82f6 !important;
            background: #eff6ff !important;
        }

        .dark .dropzone {
            border-color: #374151 !important;
            background: #1f2937 !important;
        }

        .dark .dropzone:hover {
            border-color: #3b82f6 !important;
            background: #1e3a8a !important;
        }

        .tool-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .tool-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>

<body class="bg-gray-50 dark:bg-gray-900 transition-colors duration-300">
    <!-- Navigation -->
    <nav class="bg-white dark:bg-gray-800 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <h1 class="text-2xl font-bold text-blue-600 dark:text-blue-400">
                            <i class="fas fa-file-pdf"></i> PDF MasterHub
                        </h1>
                    </div>
                </div>

                <div class="flex items-center space-x-4">
                    <!-- Dark Mode Toggle -->
                    <button
                        @click="darkMode = !darkMode; localStorage.setItem('darkMode', darkMode)"
                        class="p-2 rounded-lg bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                        :aria-label="darkMode ? 'Switch to light mode' : 'Switch to dark mode'"
                    >
                        <i :class="darkMode ? 'fas fa-sun text-yellow-500' : 'fas fa-moon text-gray-600'"></i>
                    </button>

                    <!-- Auth Links -->
                    @auth
                        <a href="{{ route('dashboard') }}" class="text-gray-700 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="text-gray-700 dark:text-gray-300 hover:text-red-600 dark:hover:text-red-400">
                                Logout
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="text-gray-700 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400">
                            Login
                        </a>
                        <a href="{{ route('register') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            Register
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="bg-gradient-to-br from-blue-600 via-purple-600 to-indigo-700 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="text-center animate-fadeInUp">
                <h1 class="text-4xl md:text-6xl font-bold mb-6">
                    PDF Toolkit <span class="text-yellow-300">Hub</span>
                </h1>
                <p class="text-xl md:text-2xl mb-8 text-blue-100">
                    Merge, Split, Compress, Convert & Secure your PDFs - All in one place
                </p>
                <div class="flex justify-center space-x-2 text-sm text-blue-200">
                    <span><i class="fas fa-check text-green-400"></i> No Registration Required</span>
                    <span><i class="fas fa-check text-green-400"></i> 100% Local Processing</span>
                    <span><i class="fas fa-check text-green-400"></i> Files Auto-Deleted</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Tools Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8" x-data="pdfToolkit()">

            <!-- Merge PDF Tool -->
            <div class="tool-card bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 border border-gray-200 dark:border-gray-700">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-object-group text-2xl text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">Merge PDFs</h3>
                    <p class="text-gray-600 dark:text-gray-400">Combine multiple PDF files into one document</p>
                </div>

                <div id="merge-dropzone" class="dropzone mb-4" data-tool="merge">
                    <div class="dz-message">
                        <i class="fas fa-upload text-3xl text-gray-400 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-400">Drop PDF files here or click to upload</p>
                        <p class="text-sm text-gray-500">Multiple files required</p>
                    </div>
                </div>

                <button @click="mergePDFs()" :disabled="mergeFiles.length < 2"
                        class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed transition-colors">
                    <i class="fas fa-magic mr-2"></i>
                    Merge PDFs (<span x-text="mergeFiles.length"></span>)
                </button>
            </div>

            <!-- Split PDF Tool -->
            <div class="tool-card bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 border border-gray-200 dark:border-gray-700">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-green-100 dark:bg-green-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-cut text-2xl text-green-600 dark:text-green-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">Split PDF</h3>
                    <p class="text-gray-600 dark:text-gray-400">Extract specific pages from a PDF</p>
                </div>

                <div id="split-dropzone" class="dropzone mb-4" data-tool="split">
                    <div class="dz-message">
                        <i class="fas fa-upload text-3xl text-gray-400 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-400">Drop a PDF file here or click to upload</p>
                        <p class="text-sm text-gray-500">Single file only</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 mb-4">
                    <input type="number" x-model="splitStartPage" placeholder="Start Page" min="1"
                           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                    <input type="number" x-model="splitEndPage" placeholder="End Page" min="1"
                           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                </div>

                <button @click="splitPDF()" :disabled="!splitFile || !splitStartPage || !splitEndPage"
                        class="w-full bg-green-600 text-white py-3 rounded-lg hover:bg-green-700 disabled:bg-gray-400 disabled:cursor-not-allowed transition-colors">
                    <i class="fas fa-scissors mr-2"></i>
                    Split PDF
                </button>
            </div>

            <!-- Compress PDF Tool -->
            <div class="tool-card bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 border border-gray-200 dark:border-gray-700">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-purple-100 dark:bg-purple-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-compress-alt text-2xl text-purple-600 dark:text-purple-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">Compress PDF</h3>
                    <p class="text-gray-600 dark:text-gray-400">Reduce PDF file size</p>
                </div>

                <div id="compress-dropzone" class="dropzone mb-4" data-tool="compress">
                    <div class="dz-message">
                        <i class="fas fa-upload text-3xl text-gray-400 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-400">Drop a PDF file here or click to upload</p>
                        <p class="text-sm text-gray-500">Single file only</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quality</label>
                    <select x-model="compressQuality" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        <option value="30">High Compression (30%)</option>
                        <option value="60" selected>Medium Compression (60%)</option>
                        <option value="80">Low Compression (80%)</option>
                    </select>
                </div>

                <button @click="compressPDF()" :disabled="!compressFile"
                        class="w-full bg-purple-600 text-white py-3 rounded-lg hover:bg-purple-700 disabled:bg-gray-400 disabled:cursor-not-allowed transition-colors">
                    <i class="fas fa-compress mr-2"></i>
                    Compress PDF
                </button>
            </div>

            <!-- Images to PDF Tool -->
            <div class="tool-card bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 border border-gray-200 dark:border-gray-700">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-red-100 dark:bg-red-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-file-pdf text-2xl text-red-600 dark:text-red-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">Images to PDF</h3>
                    <p class="text-gray-600 dark:text-gray-400">Convert images to a single PDF</p>
                </div>

                <div id="fromImages-dropzone" class="dropzone mb-4" data-tool="fromImages">
                    <div class="dz-message">
                        <i class="fas fa-upload text-3xl text-gray-400 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-400">Drop image files here or click to upload</p>
                        <p class="text-sm text-gray-500">JPG, PNG supported</p>
                    </div>
                </div>

                <button @click="convertFromImages()" :disabled="fromImagesFiles.length === 0"
                        class="w-full bg-red-600 text-white py-3 rounded-lg hover:bg-red-700 disabled:bg-gray-400 disabled:cursor-not-allowed transition-colors">
                    <i class="fas fa-file-pdf mr-2"></i>
                    Create PDF (<span x-text="fromImagesFiles.length"></span>)
                </button>
            </div>

            <!-- Secure PDF Tool -->
            <div class="tool-card bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 border border-gray-200 dark:border-gray-700">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-indigo-100 dark:bg-indigo-900 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-lock text-2xl text-indigo-600 dark:text-indigo-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">Secure PDF</h3>
                    <p class="text-gray-600 dark:text-gray-400">Add password protection to PDF</p>
                </div>

                <div id="secure-dropzone" class="dropzone mb-4" data-tool="secure">
                    <div class="dz-message">
                        <i class="fas fa-upload text-3xl text-gray-400 mb-2"></i>
                        <p class="text-gray-600 dark:text-gray-400">Drop a PDF file here or click to upload</p>
                        <p class="text-sm text-gray-500">Single file only</p>
                    </div>
                </div>

                <div class="mb-4">
                    <input type="password" x-model="securePassword" placeholder="Enter password"
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                </div>

                <button @click="securePDF()" :disabled="!secureFile || !securePassword"
                        class="w-full bg-indigo-600 text-white py-3 rounded-lg hover:bg-indigo-700 disabled:bg-gray-400 disabled:cursor-not-allowed transition-colors">
                    <i class="fas fa-shield-alt mr-2"></i>
                    Secure PDF
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="text-center text-gray-600 dark:text-gray-400">
                <p>&copy; 2025 PDF MasterHub. Built with Laravel & Tailwind CSS.</p>
                <p class="text-sm mt-2">Files are processed locally and automatically deleted after 15 minutes.</p>
            </div>
        </div>
    </footer>

    <script>
        // Initialize dark mode from localStorage
        document.addEventListener('alpine:init', () => {
            Alpine.store('darkMode', localStorage.getItem('darkMode') === 'true');
        });

        function pdfToolkit() {
            return {
                // Data properties for each tool
                mergeFiles: [],
                splitFile: null,
                splitStartPage: '',
                splitEndPage: '',
                compressFile: null,
                compressQuality: 60,
                fromImagesFiles: [],
                secureFile: null,
                securePassword: '',

                init() {
                    this.initializeDropzones();
                },

                initializeDropzones() {
                    // Disable auto discover
                    Dropzone.autoDiscover = false;

                    // Merge PDF Dropzone
                    new Dropzone("#merge-dropzone", {
                        url: "{{ route('pdf.merge') }}",
                        paramName: "files",
                        maxFilesize: 10,
                        acceptedFiles: ".pdf",
                        addRemoveLinks: true,
                        autoProcessQueue: false,
                        uploadMultiple: true,
                        parallelUploads: 10,
                        init: function() {
                            this.on("addedfile", (file) => {
                                window.pdfApp.mergeFiles.push(file);
                            });
                            this.on("removedfile", (file) => {
                                const index = window.pdfApp.mergeFiles.indexOf(file);
                                if (index > -1) window.pdfApp.mergeFiles.splice(index, 1);
                            });
                        }
                    });

                    // Split PDF Dropzone
                    new Dropzone("#split-dropzone", {
                        url: "{{ route('pdf.split') }}",
                        paramName: "file",
                        maxFilesize: 10,
                        acceptedFiles: ".pdf",
                        maxFiles: 1,
                        autoProcessQueue: false,
                        init: function() {
                            this.on("addedfile", (file) => {
                                window.pdfApp.splitFile = file;
                            });
                            this.on("removedfile", () => {
                                window.pdfApp.splitFile = null;
                            });
                        }
                    });

                    // Compress PDF Dropzone
                    new Dropzone("#compress-dropzone", {
                        url: "{{ route('pdf.compress') }}",
                        paramName: "file",
                        maxFilesize: 10,
                        acceptedFiles: ".pdf",
                        maxFiles: 1,
                        autoProcessQueue: false,
                        init: function() {
                            this.on("addedfile", (file) => {
                                window.pdfApp.compressFile = file;
                            });
                            this.on("removedfile", () => {
                                window.pdfApp.compressFile = null;
                            });
                        }
                    });

                    // Images to PDF Dropzone
                    new Dropzone("#fromImages-dropzone", {
                        url: "{{ route('pdf.from-images') }}",
                        paramName: "files",
                        maxFilesize: 5,
                        acceptedFiles: ".jpg,.jpeg,.png",
                        addRemoveLinks: true,
                        autoProcessQueue: false,
                        uploadMultiple: true,
                        parallelUploads: 10,
                        init: function() {
                            this.on("addedfile", (file) => {
                                window.pdfApp.fromImagesFiles.push(file);
                            });
                            this.on("removedfile", (file) => {
                                const index = window.pdfApp.fromImagesFiles.indexOf(file);
                                if (index > -1) window.pdfApp.fromImagesFiles.splice(index, 1);
                            });
                        }
                    });

                    // Secure PDF Dropzone
                    new Dropzone("#secure-dropzone", {
                        url: "{{ route('pdf.secure') }}",
                        paramName: "file",
                        maxFilesize: 10,
                        acceptedFiles: ".pdf",
                        maxFiles: 1,
                        autoProcessQueue: false,
                        init: function() {
                            this.on("addedfile", (file) => {
                                window.pdfApp.secureFile = file;
                            });
                            this.on("removedfile", () => {
                                window.pdfApp.secureFile = null;
                            });
                        }
                    });

                    // Store reference for dropzone callbacks
                    window.pdfApp = this;
                },

                async mergePDFs() {
                    if (this.mergeFiles.length < 2) return;
                    await this.processFiles('{{ route("pdf.merge") }}', { files: this.mergeFiles });
                },

                async splitPDF() {
                    if (!this.splitFile || !this.splitStartPage || !this.splitEndPage) return;
                    await this.processFiles('{{ route("pdf.split") }}', {
                        file: this.splitFile,
                        start_page: this.splitStartPage,
                        end_page: this.splitEndPage
                    });
                },

                async compressPDF() {
                    if (!this.compressFile) return;
                    await this.processFiles('{{ route("pdf.compress") }}', {
                        file: this.compressFile,
                        quality: this.compressQuality
                    });
                },

                async convertFromImages() {
                    if (this.fromImagesFiles.length === 0) return;
                    await this.processFiles('{{ route("pdf.from-images") }}', { files: this.fromImagesFiles });
                },

                async securePDF() {
                    if (!this.secureFile || !this.securePassword) return;
                    await this.processFiles('{{ route("pdf.secure") }}', {
                        file: this.secureFile,
                        password: this.securePassword
                    });
                },

                async processFiles(url, data) {
                    const formData = new FormData();

                    // Add CSRF token
                    formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

                    // Add files and other data
                    Object.keys(data).forEach(key => {
                        if (data[key] instanceof Array) {
                            data[key].forEach(item => {
                                formData.append(`${key}[]`, item);
                            });
                        } else {
                            formData.append(key, data[key]);
                        }
                    });

                    try {
                        this.showToast('Processing...', 'info');

                        const response = await fetch(url, {
                            method: 'POST',
                            body: formData
                        });

                        // Check if response is JSON or HTML
                        const contentType = response.headers.get('content-type');

                        if (contentType && contentType.includes('application/json')) {
                            const result = await response.json();

                            if (result.success) {
                                this.showToast(result.message, 'success');
                                if (result.download_url) {
                                    // Download file using fetch and blob
                                    setTimeout(async () => {
                                        try {
                                            const downloadResponse = await fetch(result.download_url);
                                            if (downloadResponse.ok) {
                                                const blob = await downloadResponse.blob();
                                                const url = window.URL.createObjectURL(blob);
                                                const link = document.createElement('a');
                                                link.href = url;

                                                // Extract filename from Content-Disposition header or URL
                                                const contentDisposition = downloadResponse.headers.get('Content-Disposition');
                                                let filename = 'download';
                                                if (contentDisposition) {
                                                    const matches = contentDisposition.match(/filename="([^"]+)"/);
                                                    if (matches) filename = matches[1];
                                                }

                                                link.download = filename;
                                                document.body.appendChild(link);
                                                link.click();
                                                document.body.removeChild(link);
                                                window.URL.revokeObjectURL(url);
                                            } else {
                                                throw new Error('Download failed');
                                            }
                                        } catch (error) {
                                            console.error('Download error:', error);
                                            this.showToast('Download failed. Please try again.', 'error');
                                        }
                                    }, 1000);
                                }
                            } else {
                                this.showToast(result.message, 'error');
                            }
                        } else {
                            // If not JSON, likely an error page
                            const errorText = await response.text();
                            console.error('Server error:', errorText);
                            this.showToast('Server error occurred. Check browser console for details.', 'error');
                        }
                    } catch (error) {
                        console.error('Network error:', error);
                        this.showToast('Network error: ' + error.message, 'error');
                    }
                },                showToast(message, type = 'info') {
                    const toast = document.createElement('div');
                    const bgColor = {
                        success: 'bg-green-500',
                        error: 'bg-red-500',
                        info: 'bg-blue-500'
                    }[type];

                    toast.className = `${bgColor} text-white px-6 py-3 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full`;
                    toast.innerHTML = `
                        <div class="flex items-center">
                            <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'times' : 'info'} mr-2"></i>
                            <span>${message}</span>
                        </div>
                    `;

                    document.getElementById('toast-container').appendChild(toast);

                    // Animate in
                    setTimeout(() => {
                        toast.classList.remove('translate-x-full');
                    }, 100);

                    // Auto remove after 5 seconds
                    setTimeout(() => {
                        toast.classList.add('translate-x-full');
                        setTimeout(() => {
                            if (toast.parentNode) {
                                toast.parentNode.removeChild(toast);
                            }
                        }, 300);
                    }, 5000);
                }
            }
        }
    </script>
</body>
</html>
