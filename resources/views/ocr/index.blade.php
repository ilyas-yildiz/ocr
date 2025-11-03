<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OCR Projesi - DeepSeek OCR</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-12">
                <h1 class="text-4xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-file-alt text-blue-500 mr-3"></i>
                    DeepSeek OCR
                </h1>
                <p class="text-gray-600 text-lg">Görsellerinizdeki metinleri kolayca çıkarın</p>
            </div>

            <!-- Upload Card -->
            <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
                <form id="ocrForm" enctype="multipart/form-data">
                    @csrf
                    
                    <!-- File Upload -->
                    <div class="mb-6">
                        <label class="block text-gray-700 text-sm font-bold mb-3">
                            <i class="fas fa-image mr-2 text-blue-500"></i>
                            Belge Yükle
                        </label>
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center transition-colors hover:border-blue-400"
                             id="dropZone">
                            <input type="file" id="document" name="document" 
                                   class="hidden" accept=".jpg,.jpeg,.png,.gif,.webp">
                            <div id="uploadContent">
                                <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                                <p class="text-gray-500 mb-2">Dosyayı sürükleyip bırakın veya tıklayın</p>
                                <p class="text-sm text-gray-400">JPEG, PNG, GIF, WebP (Max 10MB)</p>
                            </div>
                            <div id="fileInfo" class="hidden">
                                <i class="fas fa-file text-3xl text-green-500 mb-2"></i>
                                <p class="text-gray-700 font-medium" id="fileName"></p>
                                <button type="button" onclick="clearFile()" 
                                        class="text-red-500 hover:text-red-700 text-sm mt-2">
                                    <i class="fas fa-times mr-1"></i>Kaldır
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Custom Prompt -->
                    <div class="mb-6">
                        <label for="prompt" class="block text-gray-700 text-sm font-bold mb-2">
                            <i class="fas fa-comment-dots mr-2 text-blue-500"></i>
                            Özel İstek (Opsiyonel)
                        </label>
                        <textarea id="prompt" name="prompt" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                  placeholder="Örn: Bu belgedeki tabloları ve tarihleri çıkar..."></textarea>
                    </div>

                    <!-- Process Button -->
                    <button type="submit" 
                            class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center"
                            id="processBtn">
                        <i class="fas fa-cog mr-2"></i>
                        Metni Çıkar
                    </button>
                </form>
            </div>

            <!-- Results -->
            <div id="results" class="hidden bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-file-text mr-3 text-green-500"></i>
                    Çıkarılan Metin
                </h2>
                
                <div class="mb-4 flex justify-between items-center">
                    <span class="text-sm text-gray-500" id="resultInfo"></span>
                    <button onclick="copyToClipboard()" 
                            class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1 rounded text-sm flex items-center">
                        <i class="fas fa-copy mr-1"></i> Kopyala
                    </button>
                </div>
                
                <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                    <pre id="outputText" class="whitespace-pre-wrap text-gray-800"></pre>
                </div>
            </div>

            <!-- Loading -->
            <div id="loading" class="hidden text-center py-8">
                <div class="inline-flex items-center">
                    <i class="fas fa-spinner fa-spin text-3xl text-blue-500 mr-3"></i>
                    <span class="text-gray-700 text-lg">Metin çıkarılıyor, lütfen bekleyin...</span>
                </div>
            </div>

            <!-- Error -->
            <div id="error" class="hidden bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>
                    <div>
                        <h3 class="font-bold text-red-800">Hata!</h3>
                        <p id="errorMessage" class="text-red-600"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // File upload handling
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('document');
        const uploadContent = document.getElementById('uploadContent');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');

        dropZone.addEventListener('click', () => fileInput.click());
        
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-blue-400', 'bg-blue-50');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('border-blue-400', 'bg-blue-50');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-blue-400', 'bg-blue-50');
            const files = e.dataTransfer.files;
            if (files.length) {
                handleFile(files[0]);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length) {
                handleFile(e.target.files[0]);
            }
        });

        function handleFile(file) {
            if (file) {
                fileName.textContent = file.name;
                uploadContent.classList.add('hidden');
                fileInfo.classList.remove('hidden');
                
                // Create a FileList-like object for the form
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                fileInput.files = dataTransfer.files;
            }
        }

        function clearFile() {
            fileInput.value = '';
            uploadContent.classList.remove('hidden');
            fileInfo.classList.add('hidden');
        }

        // Form submission
        document.getElementById('ocrForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const processBtn = document.getElementById('processBtn');
            const loading = document.getElementById('loading');
            const results = document.getElementById('results');
            const error = document.getElementById('error');

            // Reset states
            results.classList.add('hidden');
            error.classList.add('hidden');
            loading.classList.remove('hidden');
            processBtn.disabled = true;

            try {
                const response = await fetch('/ocr/process', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    document.getElementById('outputText').textContent = data.text;
                    document.getElementById('resultInfo').textContent = 
                        `Dosya: ${data.filename} • ${new Date().toLocaleString('tr-TR')}`;
                    results.classList.remove('hidden');
                } else {
                    throw new Error(data.error || data.errors?.document?.[0] || 'Bilinmeyen hata');
                }
            } catch (err) {
                document.getElementById('errorMessage').textContent = err.message;
                error.classList.remove('hidden');
            } finally {
                loading.classList.add('hidden');
                processBtn.disabled = false;
            }
        });

        function copyToClipboard() {
            const text = document.getElementById('outputText').textContent;
            navigator.clipboard.writeText(text).then(() => {
                alert('Metin panoya kopyalandı!');
            });
        }
    </script>
</body>
</html>