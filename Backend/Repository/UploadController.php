<?php
// ============================================================
// File: backend/controllers/UploadController.php
// Purpose: Handle image uploads for foods and user avatars
// ============================================================

class UploadController
{
    // POST /api/upload/image  [admin]
    public function image(): void
    {
        AuthMiddleware::handle();

        if (empty($_FILES['image'])) {
            Response::error('Nenhum ficheiro enviado.', 400);
        }

        $file     = $_FILES['image'];
        $maxSize  = MAX_UPLOAD;
        $allowed  = ALLOWED_IMAGE_TYPES;

        if ($file['error'] !== UPLOAD_ERR_OK) {
            Response::error('Erro no upload do ficheiro.', 400);
        }

        if ($file['size'] > $maxSize) {
            Response::error('Ficheiro muito grande. Máximo: 5MB.', 400);
        }

        // Validate real mime type
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowed, true)) {
            Response::error('Tipo de ficheiro não permitido. Use JPG, PNG ou WebP.', 400);
        }

        $ext      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mimeType];
        $filename = uniqid('img_', true) . '.' . $ext;
        $dest     = UPLOAD_DIR . $filename;

        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Response::serverError('Erro ao salvar o ficheiro.');
        }

        Response::success([
            'filename' => $filename,
            'url'      => UPLOAD_URL . $filename,
        ], 'Imagem carregada com sucesso.');
    }
}