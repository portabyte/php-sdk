<?php

declare(strict_types=1);

namespace Portabyte;

/** The upload is safe but still being published. Call files->confirm($assetId) again later. */
final class UploadProcessingException extends PortabyteException
{
    public function __construct(public readonly string $assetId)
    {
        parent::__construct(
            "Upload $assetId is still processing. Call files->confirm() again to keep waiting.",
            202,
            'upload_processing',
        );
    }
}
