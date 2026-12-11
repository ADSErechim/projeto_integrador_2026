<?php

namespace App\Http\Controllers\App;

use App\Exceptions\MaintenanceAttachmentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\UploadMaintenanceAttachmentRequest;
use App\Models\Maintenance;
use App\Models\MaintenanceAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceAttachmentController extends  Controller
{
    private const string STORAGE_DISK = 'r2';

    /**
     * @param UploadMaintenanceAttachmentRequest $request
     * @param Maintenance $maintenance
     *
     * @return JsonResponse
     * @throws MaintenanceAttachmentException
     */
    public function store(UploadMaintenanceAttachmentRequest $request, Maintenance $maintenance): JsonResponse
    {
        if ($maintenance->user_id !== $request->user()?->id) {
            throw MaintenanceAttachmentException::unauthorizedUpload();
        }

        $createdAttachments = [];

        foreach ($request->file('files', []) as $file) {
            $path = $file->store("attachments/maintenances/{$maintenance->id}", self::STORAGE_DISK);

            $createdAttachments[] = $maintenance->maintenanceAttachments()->create(
                [
                    'original_name' => $file->getClientOriginalName(),
                    'file_path'     => $path,
                    'mime_type'     => $file->getClientMimeType(),
                    'file_size'     => $file->getSize(),
                ]
            );
        }

        return $this->success(
            $createdAttachments,
            'Comprovantes enviados com sucesso',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param Request $request
     * @param MaintenanceAttachment $attachment
     *
     * @return StreamedResponse
     * @throws MaintenanceAttachmentException
     */
    public function download(Request $request, MaintenanceAttachment $attachment): StreamedResponse
    {
        if ($attachment->maintenance->user_id !== $request->user()?->id) {
            throw MaintenanceAttachmentException::unauthorizedDownload();
        }

        if (!Storage::disk(self::STORAGE_DISK)->exists($attachment->file_path)) {
            throw MaintenanceAttachmentException::fileNotFound();
        }

        return Storage::disk(self::STORAGE_DISK)->download(
            $attachment->file_path,
            $attachment->original_name
        );
    }

    /**
     * @param Request $request
     * @param MaintenanceAttachment $attachment
     *
     * @return JsonResponse
     * @throws MaintenanceAttachmentException
     */
    public function destroy(Request $request, MaintenanceAttachment $attachment): JsonResponse
    {
        if ($attachment->maintenance->user_id !== $request->user()?->id) {
            throw MaintenanceAttachmentException::unauthorizedDelete();
        }

        Storage::disk(self::STORAGE_DISK)->delete($attachment->file_path);
        $attachment->delete();

        return $this->success(
            null,
            'Comprovante removido com sucesso',
            Response::HTTP_OK
        );
    }
}
