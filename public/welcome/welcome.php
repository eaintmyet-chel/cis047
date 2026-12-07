<?php
// 1. Read the form data from the URL.
$name    = trim($_GET['name'] ?? '');
$class   = trim($_GET['class'] ?? '');
$teacher = trim($_GET['teacher'] ?? '');
$school  = trim($_GET['school'] ?? '');
$hobby   = trim($_GET['hobby'] ?? '');
$bg      = $_GET['background'] ?? '#ffffff';
$text    = $_GET['text'] ?? '#1a1a1a';

// 2. Validate the colors.
$validColor = '/^#[0-9a-fA-F]{6}$/';
if (!preg_match($validColor, $bg) || !preg_match($validColor, $text)) {
    $bg   = '#ffffff';
    $text = '#1a1a1a';
}

if ($name === '') {
    $name = 'Guest';
}

// Font choice: only fonts on this list are allowed.
$fonts = [
    'sans'  => 'Arial, Helvetica, sans-serif',
    'serif' => 'Georgia, "Times New Roman", serif',
    'mono'  => '"Courier New", Courier, monospace',
];
$font = $fonts[$_GET['font'] ?? ''] ?? $fonts['sans'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hello, <?= htmlspecialchars($name) ?>!</title>
    <style>
        body {
            margin: 0;
            padding: clamp(1rem, 5vw, 3rem);
            font-family: <?= $font ?>;
            line-height: 1.6;
            background-color: <?= $bg ?>;
            color: <?= $text ?>;
        }

        main {
            max-width: 40rem;
            margin: 0 auto;
        }

        h1 {
            font-size: clamp(1.75rem, 6vw, 2.75rem);
            line-height: 1.2;
            margin-bottom: 1rem;
        }

        p {
            font-size: 1.125rem;
            margin: 0 0 1rem;
        }

        a {
            color: inherit;
        }

        a:focus-visible {
            outline: 3px solid currentColor;
            outline-offset: 3px;
        }
    </style>
</head>
<body>
    <main>
        <!-- 3. Escape everything the visitor typed -->
        <h1>Hello, and welcome to <?= htmlspecialchars($name) ?>'s corner of the web!</h1>
        <p>
            This semester I'm studying <strong><?= htmlspecialchars($class) ?></strong>,
            taught by <strong><?= htmlspecialchars($teacher) ?></strong>,
            at <strong><?= htmlspecialchars($school) ?></strong>.
        </p>
        <?php if ($hobby !== '') { ?>
            <p>When I'm not studying, I love <strong><?= htmlspecialchars($hobby) ?></strong>.</p>
        <?php } ?>
        <p><a href="welcome.html">Pick different colors</a></p>
    </main>
</body>
</html>