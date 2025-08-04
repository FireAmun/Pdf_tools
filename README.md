# PDF MasterHub - Complete PDF Toolkit

A comprehensive PDF manipulation web application built with Laravel 11, Tailwind CSS, and Alpine.js.

## Features ✨

- **Merge PDFs** - Combine multiple PDF files into one document
- **Split PDFs** - Extract specific page ranges from PDFs
- **Compress PDFs** - Reduce file size while maintaining quality
- **Images to PDF** - Convert multiple images into a single PDF
- **Secure PDFs** - Add password protection to PDF files
- **Dark Mode** - Toggle between light and dark themes
- **Responsive Design** - Works on desktop, tablet, and mobile
- **Drag & Drop** - Intuitive file upload interface
- **Auto Cleanup** - Files automatically deleted after 15 minutes

## Technology Stack 🔧

### Backend
- **Laravel 11** - PHP framework
- **MySQL** - Database (for optional user history)
- **TCPDF & FPDI** - PDF manipulation libraries

### Frontend
- **Tailwind CSS** - Utility-first CSS framework
- **Alpine.js** - Lightweight JavaScript framework
- **Dropzone.js** - Drag & drop file uploads
- **FontAwesome** - Icons

### Development Environment
- **Laragon** - Local development environment
- **Vite** - Frontend build tool
- **Composer** - PHP dependency manager
- **NPM** - Node.js package manager

## Installation & Setup 🚀

### Prerequisites
- Laragon installed and running
- PHP 8.1+
- MySQL
- Node.js & NPM

### 1. Laragon Configuration
1. Open Laragon
2. Start Apache & MySQL services
3. Navigate to `C:\laragon\www\pdf-masterhub`

### 2. Environment Setup
```bash
# Navigate to project directory
cd C:\laragon\www\pdf-masterhub

# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install

# Build frontend assets
npm run build
```

### 3. Database Configuration
```bash
# Run migrations
php artisan migrate
```

### 4. Environment Variables
The `.env` file is already configured for Laragon:
```env
APP_NAME="PDF MasterHub"
APP_URL=http://pdf-masterhub.test
DB_DATABASE=pdf_masterhub
```

### 5. Laragon Virtual Host
1. In Laragon, right-click on Apache
2. Choose "Add Virtual Host"
3. Name: `pdf-masterhub`
4. Document Root: `C:\laragon\www\pdf-masterhub\public`

### 6. Access the Application
- Open browser and navigate to: `http://pdf-masterhub.test`
- Or use: `http://localhost:8000` if running `php artisan serve`

## Usage Guide 📖

### 1. PDF Merging
- Upload 2 or more PDF files
- Click "Merge PDFs"
- Download the combined file

### 2. PDF Splitting
- Upload a single PDF file
- Enter start and end page numbers
- Click "Split PDF"

### 3. PDF Compression
- Upload a PDF file
- Select compression quality (30%, 60%, 80%)
- Click "Compress PDF"

### 4. Images to PDF
- Upload multiple image files (JPG, PNG)
- Click "Create PDF"
- Download the combined PDF

### 5. PDF Security
- Upload a PDF file
- Enter a password
- Click "Secure PDF"

## Troubleshooting 🔧

### Files Download as HTML
If files download as HTML instead of the actual file:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Verify file permissions in `storage/app/pdfs/`
3. Ensure Laragon is running properly
4. Visit `/test-storage` to debug file system

### Upload Issues
1. Check `php.ini` settings:
   - `upload_max_filesize = 20M`
   - `post_max_size = 20M`
2. Verify directory permissions

### Build Issues
```bash
# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear

# Rebuild assets
npm run build
```

**Happy PDF Processing! 🎉**

