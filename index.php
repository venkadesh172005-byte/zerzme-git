<?php
declare(strict_types=1);

$distIndex = __DIR__ . '/frontend/dist/index.html';

if (!is_file($distIndex)) {
    http_response_code(503);
    echo '<!doctype html><title>OfficeGit setup needed</title>';
    echo '<h1>OfficeGit frontend is not built yet.</h1>';
    echo '<p>Run these commands:</p>';
    echo '<pre>cd frontend' . PHP_EOL . 'npm install' . PHP_EOL . 'npm run build</pre>';
    exit;
}

$html = file_get_contents($distIndex);

// The React app is built inside frontend/dist, while this PHP launcher is at
// the project root. Rewrite Vite's asset paths so index.php can serve the app.
$html = str_replace('src="./assets/', 'src="frontend/dist/assets/', $html);
$html = str_replace('href="./assets/', 'href="frontend/dist/assets/', $html);
$html = str_replace('src="/assets/', 'src="frontend/dist/assets/', $html);
$html = str_replace('href="/assets/', 'href="frontend/dist/assets/', $html);

echo $html;
