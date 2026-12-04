<?php

// Real WordPress hooks, HTTP API, cache and ZIP verifier; simulated GitHub responses.
// No public GitHub release or installed plugin replacement is performed here.
use Chapclick\Update\ReleaseMetadata;
use Chapclick\Update\PackageVerifier;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

function cc_update_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$plugin = 'chapclick-framework/chapclick-framework.php';
$entry = WP_PLUGIN_DIR . '/' . $plugin;
$data = get_plugin_data($entry, false, false);
cc_update_assert($data['UpdateURI'] === ReleaseMetadata::URI, 'External update URI missing.');
cc_update_assert(has_filter('update_plugins_github.com') !== false, 'Native update hook missing.');
$preview = getenv('CHAPCLICK_UPDATE_MODE') === 'preview';
// Preview exercises automatic channel selection from the installed alpha header.
if (! $preview) {
    define('CHAPCLICK_UPDATE_PRERELEASE', false);
}
$version = $preview ? '0.2.0-alpha.' . ((int) substr($data['Version'], strrpos($data['Version'], '.') + 1) + 1) : '0.2.0';
$tag = 'v' . $version;
$commit = str_repeat('a', 40);
$sourcePath = getenv('CHAPCLICK_UPDATE_FIXTURE');
$source = new ZipArchive();
cc_update_assert(is_string($sourcePath) && $source->open($sourcePath, ZipArchive::RDONLY) === true, 'Missing built fixture.');
$path = wp_tempnam('chapclick-test-release.zip');
cc_update_assert(is_string($path), 'Temp file failed.');
$zip = new ZipArchive();
$hashes = [];
$root = 'chapclick-framework/';
try {
    cc_update_assert($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 'Cannot construct fixture.');
    for ($i = 0; $i < $source->numFiles; ++$i) {
        $name = $source->getNameIndex($i);
        $bytes = $source->getFromIndex($i);
        cc_update_assert(is_string($name) && is_string($bytes), 'Broken source ZIP.');
        $relative = substr($name, strlen($root));
        if ($relative === 'MANIFEST.sha256') {
            continue;
        }
        if ($relative === 'chapclick-framework.php') {
            $bytes = str_replace('Version: ' . $data['Version'], 'Version: ' . $version, $bytes);
        } elseif ($relative === 'BUILD-INFO.json') {
            $build = json_decode($bytes, true, 16, JSON_THROW_ON_ERROR);
            $build['version'] = $version;
            $build['commit'] = $commit;
            $bytes = wp_json_encode($build);
        }
        $hashes[$relative] = hash('sha256', $bytes);
        $zip->addFromString($name, $bytes);
        $zip->setExternalAttributesName($name, ZipArchive::OPSYS_UNIX, 0100644 << 16);
    }
    ksort($hashes, SORT_STRING);
    $manifest = '';
    foreach ($hashes as $name => $hash) {
        $manifest .= $hash . '  ' . $name . "\n";
    }
    $zip->addFromString($root . 'MANIFEST.sha256', $manifest);
    $zip->setExternalAttributesName($root . 'MANIFEST.sha256', ZipArchive::OPSYS_UNIX, 0100644 << 16);
    $zip->close();
    $source->close();
    $bytes = file_get_contents($path);
    cc_update_assert(is_string($bytes), 'Cannot read package.');
    $assetName = 'chapclick-framework-' . $version . '.zip';
    $metadata = [
        'format' => 1, 'slug' => 'chapclick-framework', 'tag' => $tag, 'version' => $version,
        'channel' => $preview ? 'prerelease' : 'stable', 'commit' => $commit,
        'requiresPhp' => '8.3', 'requiresWordPress' => '6.9',
        'asset' => ['name' => $assetName, 'size' => strlen($bytes), 'sha256' => hash('sha256', $bytes)],
    ];
    $verified = ReleaseMetadata::parse($metadata, $version, $preview);
    cc_update_assert($verified !== null && (new PackageVerifier())->verify($path, $verified), 'Real archive verification failed.');
    // Matching outer digests are not sufficient: inspect archive structure and manifest.
    foreach (['traversal', 'symlink', 'missing_manifest', 'wrong_header'] as $invalid) {
        $badPath = wp_tempnam('chapclick-test-bad.zip');
        cc_update_assert(is_string($badPath), 'Bad fixture temp file failed.');
        try {
            copy($path, $badPath);
            $bad = new ZipArchive();
            cc_update_assert($bad->open($badPath) === true, 'Cannot open bad fixture.');
            if ($invalid === 'traversal') {
                $bad->addFromString($root . '../escape.php', '<?php');
                $bad->setExternalAttributesName($root . '../escape.php', ZipArchive::OPSYS_UNIX, 0100644 << 16);
            } elseif ($invalid === 'symlink') {
                $bad->setExternalAttributesName($root . 'vendor/autoload.php', ZipArchive::OPSYS_UNIX, 0120777 << 16);
            } elseif ($invalid === 'missing_manifest') {
                $bad->deleteName($root . 'MANIFEST.sha256');
            } else {
                $header = $bad->getFromName($root . 'chapclick-framework.php');
                $bad->addFromString($root . 'chapclick-framework.php', str_replace('Version: ' . $version, 'Version: 9.0.0', $header));
                $bad->setExternalAttributesName($root . 'chapclick-framework.php', ZipArchive::OPSYS_UNIX, 0100644 << 16);
            }
            $bad->close();
            $badMetadata = $metadata;
            $badMetadata['asset']['size'] = filesize($badPath);
            $badMetadata['asset']['sha256'] = hash_file('sha256', $badPath);
            $badRelease = ReleaseMetadata::parse($badMetadata, $version, $preview);
            cc_update_assert($badRelease !== null && ! (new PackageVerifier())->verify($badPath, $badRelease), 'Unsafe package accepted: ' . $invalid);
        } finally {
            wp_delete_file($badPath);
        }
    }
    $api = 'https://api.github.com/repos/' . ReleaseMetadata::REPOSITORY . '/releases' . ($preview ? '?per_page=20' : '/latest');
    $metaUrl = ReleaseMetadata::assetUrl($version, 'update.json');
    $packageUrl = ReleaseMetadata::assetUrl($version, $assetName);
    $redirect = 'https://release-assets.githubusercontent.com/fixture';
    $calls = 0;
    $mode = 'valid';
    $mock = static function ($pre, $args, $url) use (&$calls, &$mode, &$metadata, $preview, $version, $tag, $assetName, $api, $metaUrl, $packageUrl, $redirect, $bytes) {
        ++$calls;
        cc_update_assert($args['redirection'] === 0 && $args['sslverify'] === true && $args['reject_unsafe_urls'] === true, 'HTTP policy weakened.');
        $response = static fn (int $code, string $body = '', array $headers = []): array => [
            'headers' => $headers, 'body' => $body, 'response' => ['code' => $code, 'message' => 'fixture'], 'cookies' => [],
        ];
        if ($mode === 'offline') {
            return new WP_Error('fixture_offline', 'Simulated network failure');
        }
        $json = wp_json_encode($metadata);
        if ($url === $api) {
            $assets = [];
            foreach (['update.json' => [strlen($json), hash('sha256', $json)], $assetName => [$metadata['asset']['size'], $metadata['asset']['sha256']]] as $name => [$size, $hash]) {
                $assets[] = ['name' => $name, 'size' => $size, 'digest' => 'sha256:' . $hash, 'state' => 'uploaded',
                    'browser_download_url' => ReleaseMetadata::assetUrl($version, $name)];
            }
            $release = ['draft' => false, 'prerelease' => $preview, 'tag_name' => $tag, 'assets' => $assets];
            return $response(200, wp_json_encode($preview ? [$release] : $release));
        }
        if ($url === $metaUrl) {
            return $response(200, $json);
        }
        if ($url === $packageUrl) {
            return $response(302, '', ['location' => $mode === 'redirect' ? 'https://example.invalid/blocked' : $redirect]);
        }
        if ($url === $redirect) {
            return $response(200, $mode === 'tamper' ? str_repeat('x', strlen($bytes)) : $bytes);
        }
        throw new RuntimeException('Unexpected network request: ' . $url);
    };
    add_filter('pre_http_request', $mock, 10, 3);
    $key = 'chapclick_release_v1_' . ($preview ? 'preview' : 'stable');
    delete_site_transient($key);
    try {
        $update = apply_filters('update_plugins_github.com', false, $data, $plugin, []);
        cc_update_assert(is_array($update) && $update['version'] === $version && $update['package'] === $packageUrl, 'Discovery failed.');
        $count = $calls;
        cc_update_assert(apply_filters('update_plugins_github.com', false, $data, $plugin, []) === $update && $calls === $count, 'Cache not used.');
        cc_update_assert(apply_filters('update_plugins_github.com', 'other', $data, 'other/main.php', []) === 'other', 'Other plugin changed.');
        $newer = $data;
        // Keep the synthetic newer installation on the channel under test.
        $newer['Version'] = $preview ? '9.0.0-alpha.1' : '9.0.0';
        cc_update_assert(apply_filters('update_plugins_github.com', false, $newer, $plugin, []) === false, 'Downgrade offered.');
        $details = apply_filters('plugins_api', false, 'plugin_information', (object) ['slug' => 'chapclick-framework']);
        cc_update_assert(is_object($details) && $details->version === $version && ! isset($details->download_link), 'Details invalid.');
        $extra = ['plugin' => $plugin];
        $download = apply_filters('upgrader_pre_download', false, $packageUrl, null, $extra);
        cc_update_assert(is_string($download) && hash_file('sha256', $download) === $metadata['asset']['sha256'], 'Verified download failed.');
        wp_delete_file($download);
        cc_update_assert(apply_filters('upgrader_pre_download', false, 'https://other.invalid/file.zip', null, ['plugin' => 'other/main.php']) === false, 'Other plugin download changed.');
        foreach (['tamper', 'redirect', 'offline'] as $mode) {
            cc_update_assert(is_wp_error(apply_filters('upgrader_pre_download', false, $packageUrl, null, $extra)), 'Invalid download accepted: ' . $mode);
        }
        $mode = 'valid';
        cc_update_assert(is_wp_error(apply_filters('upgrader_pre_download', '/unverified.zip', $packageUrl, null, $extra)), 'Unverified filter override accepted.');
        cc_update_assert(is_wp_error(apply_filters('upgrader_pre_download', false, $packageUrl . '?other=1', null, $extra)), 'Unexpected URL accepted.');
        delete_site_transient($key);
        $metadata['requiresPhp'] = '99.0';
        cc_update_assert(apply_filters('update_plugins_github.com', false, $data, $plugin, []) === false, 'Incompatible PHP offered.');
        $metadata['requiresPhp'] = '8.3';
        $metadata['requiresWordPress'] = '99.0';
        delete_site_transient($key);
        cc_update_assert(apply_filters('update_plugins_github.com', false, $data, $plugin, []) === false, 'Incompatible WP offered.');
        delete_site_transient($key);
        $mode = 'offline';
        cc_update_assert(apply_filters('update_plugins_github.com', false, $data, $plugin, []) === false, 'Offline discovery failed.');
        $count = $calls;
        cc_update_assert(apply_filters('update_plugins_github.com', false, $data, $plugin, []) === false && $calls === $count, 'Failure cooldown not used.');
        echo "Native update discovery, verified download, compatibility, redirects, cache and failure guards passed (" . ($preview ? 'preview' : 'stable') . ").\n";
    } finally {
        remove_filter('pre_http_request', $mock, 10);
        delete_site_transient($key);
    }
} finally {
    wp_delete_file($path);
}
