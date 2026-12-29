<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/model/model.php';

// Zugangsdaten zur DB
$servername = 'jtrt.your-database.de';
$dbname     = 'haw_kiel';
$username   = 'haw_kiel_r';
$password   = 'n3-RyH?w#sHg';

// PDO-Verbindung aufbauen + Error Catching
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Verbindungsfehler: ' . $e->getMessage());
}

// GET-Parameter aus der URL auslesen (User, Tag oder Suche)
$userFilter = trim($_GET['user'] ?? '');
$tagFilter  = trim($_GET['tag'] ?? '');
$search     = trim($_GET['q'] ?? '');

// Daten über die ausgelagerten Funktionen aus model.php laden
$posts         = loadSocialPosts($pdo, $userFilter, $tagFilter, $search);
$topTags       = loadSocialTagCounts($pdo);
$recentPosters = loadRecentSocialPosters($pdo);
$visibleTags   = [];
foreach ($posts as $post) {
    if (!empty($post['tags'])) {
        $visibleTags = array_merge($visibleTags, explode(',', $post['tags']));
    }
}
$allTags = loadSocialTagCounts($pdo, array_values(array_unique($visibleTags)));

// Template mit den Daten rendern
$loader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twig   = new \Twig\Environment($loader, ['autoescape' => 'html']);

echo $twig->render('social.twig', [
    'feedPath' => '/social-abnahme3.php',
    'posts'         => $posts,
    'allTags'       => $allTags,
    'topTags'       => $topTags,
    'recentPosters' => $recentPosters,
    'activeUser'    => $userFilter,
    'activeTag'     => $tagFilter,
    'search'        => $search,
]);