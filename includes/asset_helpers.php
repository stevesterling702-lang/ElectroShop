<?php

function resolve_public_asset_url(?string $path, string $relativePrefix = '../'): string
{
    $path = trim((string) $path);

    if ($path === '') {
        return '';
    }

    if (
        preg_match('#^(?:https?:)?//#i', $path) === 1 ||
        str_starts_with($path, 'data:') ||
        str_starts_with($path, '/')
    ) {
        return $path;
    }

    if (str_starts_with($path, '../') || str_starts_with($path, './')) {
        return $path;
    }

    return $relativePrefix . ltrim($path, '/');
}
