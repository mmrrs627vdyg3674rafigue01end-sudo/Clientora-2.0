<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

function stream_output($handle) {
    while (!feof($handle)) {
        $line = fgets($handle);
        if ($line) {
            echo "<pre style='margin:0;'>" . htmlspecialchars($line) . "</pre>";
            ob_flush();
            flush();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['url'])) {
    set_time_limit(300); // Allow longer time for video download + conversion

    $url = escapeshellarg($_POST['url']);
    $output = 'downloads/%(title)s.%(ext)s';
    $cmd = "yt-dlp -x --audio-format mp3 -o \"$output\" $url";

    echo "<h3>🎯 Running command:</h3><pre>" . htmlspecialchars($cmd) . "</pre>";
    @ob_end_flush();
    @ob_implicit_flush(true);

    $descriptors = [
        1 => ['pipe', 'w'], // stdout
        2 => ['pipe', 'w']  // stderr
    ];

    $process = proc_open($cmd, $descriptors, $pipes);

    if (is_resource($process)) {
        echo "<h3>📦 yt-dlp Output:</h3>";
        stream_output($pipes[1]);

        echo "<h3 style='color:red;'>⚠️ yt-dlp Errors:</h3>";
        stream_output($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        echo "<h3>🔁 Exit Code: $exitCode</h3>";

        echo "<a href='downloads/'>📁 View Downloads Folder</a>";
    } else {
        echo "<p>❌ Failed to start yt-dlp process.</p>";
    }

    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>YouTube to MP3 Converter</title>
</head>
<body>
    <h1>YouTube to MP3 Converter</h1>
    <form method="post">
        <input type="text" name="url" style="width:400px;" placeholder="Paste YouTube URL here..." required>
        <button type="submit">Convert</button>
    </form>
</body>
</html>
