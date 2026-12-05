<?php
$pageTitle = 'Home';
include 'includes/header.php';
?>
    <main>
        <h1>Welcome to my website!</h1>
        <p> Hi, I'm Eaint Myet Chel. This site is my project for my web development class, where I'm learning how PHP can build pages from shared pieces.I will show projects I completed during my time at SJCC.</p>
        <p>It's currently <?= date('l, F j, Y') ?> at <?= date('g:i a T') ?>.</p>
    </main>
<?php include 'includes/footer.php'; ?>