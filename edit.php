<?php
$dir = __DIR__ . "/";

// Create folder if it doesn't exist
if (!file_exists($dir)) {
    mkdir($dir, 0777, true);
}

$message = "";
$previewMode = false;
$existingFile = "";
$newTempFile = "";
$filename = "";

// Handle download request
if (isset($_POST['download'])) {
    $url = trim($_POST['url']);

    if (empty($url)) {
        $message = "Error: URL is empty.";
    } else {

        // Convert GitHub link to raw
        if (strpos($url, "github.com") !== false && strpos($url, "raw.githubusercontent.com") === false) {
            $url = str_replace("github.com", "raw.githubusercontent.com", $url);
            $url = str_replace("/blob/", "/", $url);
        }

        $filename = basename(parse_url($url, PHP_URL_PATH));

        if (empty($filename)) {
            $message = "Error: Could not detect filename.";
        } else {

            $savePath = $dir . $filename;
            $tempPath = $dir . "temp_" . $filename;

            // Download to temp file first
            $ch = curl_init($url);
            $fp = fopen($tempPath, 'w');

            curl_setopt($ch, CURLOPT_FILE, $fp);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_FAILONERROR, true);

            $success = curl_exec($ch);

            if (!$success) {
                $error = curl_error($ch);
                $message = "Download failed: " . $error;
                fclose($fp);
                unlink($tempPath);
            } else {
                fclose($fp);

                // If file exists → preview mode
                if (file_exists($savePath)) {
                    $previewMode = true;
                    $existingFile =$filename;
                    $newTempFile = "temp_" . $filename;
                } else {
                    rename($tempPath, $savePath);
                    $message = "Downloaded successfully as: " . htmlspecialchars($filename);
                }
            }

            curl_close($ch);
        }
    }
}

// Handle overwrite confirmation
if (isset($_POST['overwrite'])) {
    $filename = basename($_POST['filename']);
    $tempPath = $dir . "temp_" . $filename;
    $savePath = $dir . $filename;

    if (file_exists($tempPath)) {
        unlink($savePath); // remove old
        rename($tempPath, $savePath); // replace
        $message = "File overwritten successfully!";
    } else {
        $message = "Error: Temp file missing.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>GitHub Downloader</title>
    <style>
        body {
            font-family: monospace;
            background: #111;
            color: #0f0;
            text-align: center;
        }

        input, button {
            font-family: monospace;
            background: #000;
            color: #0f0;
            border: 1px solid #0f0;
            padding: 5px;
            width: 300px;
        }

        button {
            width: auto;
        }

        iframe {
            width: 45%;
            height: 400px;
            border: 1px solid #0f0;
        }

        .preview {
            display: flex;
            justify-content: space-around;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<h2>🌐 Download from GitHub</h2>

<form method="POST">
    <input type="text" name="url" placeholder="Paste GitHub file link here" required>
    <br><br>
    <button type="submit" name="download">Download</button>
</form>

<?php if (!empty($message)) echo "<p>$message</p>"; ?>

<?php if ($previewMode): ?>
    <h3>⚠️ File already exists. Overwrite?</h3>

    <div class="preview">
        <div>
            <p>Current File</p>
            <iframe src="<?php echo $existingFile; ?>"></iframe>
        </div>

        <div>
            <p>New File</p>
            <iframe src="<?php echo $newTempFile; ?>"></iframe>
        </div>
    </div>

    <form method="POST">
        <input type="hidden" name="filename" value="<?php echo htmlspecialchars($filename); ?>">
        <br>
        <button type="submit" name="overwrite">Overwrite</button>
    </form>
<?php endif; ?>

</body>
</html>