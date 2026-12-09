<?php

namespace App\Rules;

use App\Support\Uploads;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Karışık türlü yükleme alanlarında her dosyayı kendi türünün sınırıyla denetler
 * (ör. 120 MB video geçer, 120 MB fotoğraf geçmez). Sınırlar: App\Support\Uploads.
 */
class FileSizeByType implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $mime = (string) ($value->getMimeType() ?: $value->getClientMimeType());
        $limit = Uploads::limitFor($mime);

        if ($value->getSize() > $limit * 1024) {
            $fail(Uploads::kindLabel($mime).' en fazla '.Uploads::mb($limit).' olabilir; “'.$value->getClientOriginalName().'” daha büyük.');
        }
    }
}
