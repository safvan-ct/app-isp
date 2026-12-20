<?php

use Illuminate\Support\Facades\Storage;

function uploadFile($file, $path)
{
    Storage::disk('public')->put($path, file_get_contents($file));
}

function getFile($path, $dummy = 'img/logo.png')
{
    return Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : asset($dummy);
}

function deleteFile($path)
{
    Storage::disk('public')->delete($path);
}

function parseHadithTitle(string $title): array
{
    // $pattern = '/^(.*?)\s*\((.*?)\)\s*:\s*(.*)$/';
    $pattern = '/^(.*?)\s*\((.*?)\)(?:\s*:\s*(.*))?$/';

    if (preg_match($pattern, $title, $matches)) {
        return [
            'title'       => trim($matches[1]),
            'romanized'   => trim($matches[2]),
            'description' => isset($matches[3]) ? trim($matches[3]) : null,
        ];
    }

    return [
        'description' => null,
        'romanized'   => null,
        'title'       => trim($title),
    ];
}
