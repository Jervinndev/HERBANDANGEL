<?php
declare(strict_types=1);

// Loads versioned shared and page-specific CSS/JavaScript assets.
function render_page_assets(string $page, string $type): void
{
    if (!in_array($type, ['css', 'js'], true)) {
        throw new InvalidArgumentException('Unsupported page asset type.');
    }
    if (!preg_match('/\A[a-z0-9_-]+\z/', $page)) {
        throw new InvalidArgumentException('Invalid page asset name.');
    }

    $files = $type === 'css'
        ? [
            'assets/css/base.css',
            'assets/css/layout.css',
            'assets/css/components/sidebar.css',
            'assets/css/components/topbar.css',
            'assets/css/components/flash.css',
            'assets/css/print.css'
        ]
        : ['assets/js/app.js'];
    if ($type === 'css') {
        $themeScript = 'assets/js/theme-init.js';
        $themeScriptPath = BASE_PATH . '/' . $themeScript;
        if (!is_file($themeScriptPath)) {
            throw new RuntimeException('Required page asset is missing: ' . $themeScript);
        }
        $themeScriptVersion = filemtime($themeScriptPath);
        if ($themeScriptVersion === false) {
            throw new RuntimeException('Unable to read page asset timestamp: ' . $themeScript);
        }
        echo '<script src="' . e(BASE_URL . '/' . $themeScript . '?v=' . $themeScriptVersion) . '"></script>' . PHP_EOL;
    }
    $modulePage = $page;
    if (in_array($page, ['sales', 'pos-history'], true)) {
        $modulePage = $type === 'css' ? 'pos-history' : 'pos';
    }
    $modulePages = [$modulePage];
    if ($type === 'css' && $page === 'customers') {
        $modulePages[] = 'credits';
    }
    foreach (array_unique($modulePages) as $modulePageName) {
        $moduleFile = 'assets/' . $type . '/modules/' . $modulePageName . '.' . $type;
        if (is_file(BASE_PATH . '/' . $moduleFile)) {
            $files[] = $moduleFile;
        }
    }

    foreach ($files as $file) {
        $path = BASE_PATH . '/' . $file;
        if (!is_file($path)) {
            throw new RuntimeException('Required page asset is missing: ' . $file);
        }
        $modifiedAt = filemtime($path);
        if ($modifiedAt === false) {
            throw new RuntimeException('Unable to read page asset timestamp: ' . $file);
        }

        $url = e(BASE_URL . '/' . $file . '?v=' . $modifiedAt);
        if ($type === 'css') {
            echo '<link rel="stylesheet" href="' . $url . '">' . PHP_EOL;
        } else {
            echo '<script src="' . $url . '"></script>' . PHP_EOL;
        }
    }
}
