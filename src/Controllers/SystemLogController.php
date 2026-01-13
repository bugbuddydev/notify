<?php

namespace Ade\BugBell\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;

class SystemLogController
{
    /**
     * Get list of log files
     */
    public function getLogFiles(): JsonResponse
    {
        $logPath = storage_path('logs');
        $files = [];

        if (File::exists($logPath)) {
            $allFiles = File::files($logPath);
            foreach ($allFiles as $file) {
                if ($file->getExtension() === 'log') {
                    $files[] = [
                        'name' => $file->getFilename(),
                        'size' => $this->formatBytes($file->getSize()),
                        'modified' => date('Y-m-d H:i:s', $file->getMTime()),
                    ];
                }
            }
        }

        // Sort by modified date descending
        usort($files, function ($a, $b) {
            return strtotime($b['modified']) - strtotime($a['modified']);
        });

        return Response::json([
            'success' => true,
            'data' => $files,
        ]);
    }

    /**
     * Get content of a specific log file
     */
    public function getLogContent($filename): JsonResponse
    {
        // Security check: ensure traversal attacks are prevented
        if (strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
            return Response::json(['success' => false, 'message' => 'Invalid filename'], 400);
        }

        $path = storage_path('logs/'.$filename);

        if (! File::exists($path)) {
            return Response::json(['success' => false, 'message' => 'File not found'], 404);
        }

        $content = $this->readLastBytes($path, 500 * 1024); // Read last 500KB

        return Response::json([
            'success' => true,
            'data' => [
                'filename' => $filename,
                'content' => $content,
            ],
        ]);
    }

    /**
     * Download log file
     */
    public function downloadLog($filename)
    {
        if (strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
            abort(400, 'Invalid filename');
        }

        $path = storage_path('logs/'.$filename);

        if (! File::exists($path)) {
            abort(404, 'File not found');
        }

        return Response::download($path);
    }

    /**
     * Format bytes to human readable string
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision).' '.$units[$pow];
    }

    /**
     * Read last N bytes from file safely
     */
    private function readLastBytes($filepath, $bytes)
    {
        $f = @fopen($filepath, 'rb');
        if ($f === false) {
            return 'Unable to read file';
        }

        fseek($f, 0, SEEK_END);
        $size = ftell($f);

        if ($size <= 0) {
            fclose($f);

            return '';
        }

        if ($size > $bytes) {
            fseek($f, -$bytes, SEEK_END);
            $content = fread($f, $bytes);
        } else {
            rewind($f);
            $content = fread($f, $size);
        }

        fclose($f);

        return $content;
    }
}
