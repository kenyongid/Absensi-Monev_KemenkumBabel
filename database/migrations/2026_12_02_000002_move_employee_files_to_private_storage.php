<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('employee-files');

        foreach (['users-image', 'attendance_checkin', 'attendance_checkout', 'monev_activity_photos', 'leave_attachments'] as $directory) {
            foreach ($public->files($directory) as $path) {
                if (!$private->exists($path)) {
                    $stream = $public->readStream($path);
                    if (!is_resource($stream)) {
                        throw new RuntimeException("Could not read employee file $path");
                    }
                    try {
                        if (!$private->put($path, $stream)) {
                            throw new RuntimeException("Could not copy employee file $path");
                        }
                    } finally {
                        fclose($stream);
                    }
                }

                if (hash_file('sha256', $public->path($path)) !== hash_file('sha256', $private->path($path)) || !$public->delete($path)) {
                    throw new RuntimeException("Could not move employee file $path safely");
                }
            }
        }
    }
};
