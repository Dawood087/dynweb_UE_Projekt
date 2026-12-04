<?php

function loadSocialPosts(PDO $pdo, string $user, string $tag, string $search): array
{
    // Nur Posts mit vorhandenen Videos und gültigen User-Bildern anzeigen.
    $sql = "SELECT p.id AS post_id, u.username, u.user_realname, u.user_image,
                   p.post_video_file, p.post_text, p.lowresvideo_exists,
                   GROUP_CONCAT(DISTINCT t.name SEPARATOR ',') AS tags
            FROM post p
            JOIN user u ON p.fk_user = u.id
            LEFT JOIN post_tag pt ON pt.fk_post = p.id
            LEFT JOIN tag t ON pt.fk_tag = t.id
            WHERE p.post_video_file LIKE '19!_%' ESCAPE '!'
              AND p.lowresvideo_exists = 1
              AND u.invalid_file = 0";

    
    $params = [];

    // Filter: Klick auf einen Usernamen
    if ($user !== '') {
        $sql .= " AND u.username = :user";
        $params[':user'] = $user;
    }

    // Filter: Klick auf einen Hashtag 
    if ($tag !== '') {
        $sql .= " AND p.id IN (
                    SELECT pt_sub.fk_post
                    FROM post_tag pt_sub
                    JOIN tag t_sub ON pt_sub.fk_tag = t_sub.id
                    WHERE t_sub.name = :tag
                  )";
        $params[':tag'] = $tag;
    }

    // Filter: Suchfeld (durchsucht Post-Text, Username und Tags)
    if ($search !== '') {
        $searchterm = '%' . ltrim($search, '@#') . '%';
        $sql .= " AND (p.post_text LIKE :search1
                    OR u.username LIKE :search2
                    OR t.name LIKE :search3)";
        $params[':search1'] = $searchterm;
        $params[':search2'] = $searchterm;
        $params[':search3'] = $searchterm;
    }

    // Gruppieren, nach neuesten Posts sortieren und auf 10 Ergebnisse limitieren
    $sql .= " GROUP BY p.id, u.id
              ORDER BY p.id DESC
              LIMIT 10";


    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function loadSocialTagCounts(PDO $pdo, ?array $tags = null): array
{
    if ($tags === []) {
        return [];
    }

    $sql = "SELECT t.name, COUNT(DISTINCT p.id) AS post_count
            FROM tag t
            JOIN post_tag pt ON pt.fk_tag = t.id
            JOIN post p ON p.id = pt.fk_post
            JOIN user u ON p.fk_user = u.id
            WHERE p.post_video_file LIKE '19!_%' ESCAPE '!'
              AND p.lowresvideo_exists = 1
              AND u.invalid_file = 0";
    $params = [];

    if ($tags !== null) {
        $placeholders = [];
        foreach (array_values(array_unique($tags)) as $index => $tag) {
            $placeholder = ':tag_' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $tag;
        }
        $sql .= ' AND t.name IN (' . implode(', ', $placeholders) . ')';
    }

    $sql .= " GROUP BY t.id, t.name
            ORDER BY post_count DESC";

    if ($tags === null) {
        $sql .= ' LIMIT 5';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Die fünf User mit den neuesten passenden Posts für die Sidebar laden.
function loadRecentSocialPosters(PDO $pdo): array
{
    $sql = "SELECT u.username, u.user_realname, u.user_image, MAX(p.post_date) AS latest_post_date
            FROM post p
            JOIN user u ON p.fk_user = u.id
            WHERE p.post_video_file LIKE '19!_%' ESCAPE '!'
              AND p.lowresvideo_exists = 1
              AND u.invalid_file = 0
            GROUP BY u.id, u.username, u.user_realname, u.user_image
            ORDER BY latest_post_date DESC
            LIMIT 5";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

