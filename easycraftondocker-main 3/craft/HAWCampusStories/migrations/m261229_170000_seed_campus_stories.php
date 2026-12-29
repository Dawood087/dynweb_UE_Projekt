<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Entry;
use craft\elements\Tag;
use DateTime;
use RuntimeException;

class m261229_170000_seed_campus_stories extends Migration
{
    public function safeUp(): bool
    {
        $entries = Craft::$app->getEntries();
        $section = $entries->getSectionByHandle('campusStories');
        $type = $entries->getEntryTypeByHandle('campusStory');
        $tagGroup = Craft::$app->getTags()->getTagGroupByHandle('campusStoryTags');

        if ($section === null || $type === null || $tagGroup === null) {
            throw new RuntimeException('Die Craft-Projektkonfiguration für Campus Stories fehlt.');
        }

        require CRAFT_BASE_PATH . '/model/post_data.php';

        $mediaBase = 'http://haw-kiel.florianschatz.de/dywe/assets/videos/';
        $uploadedNames = [
            '19_drechbuchschreiben_post.mp4' => '19_drehbuchschreiben_post.mp4',
            '19_studitipp_post.mp4' => '19_studitipps_post.mp4',
        ];
        $titles = [
            'Spätsommerfest auf dem Campus',
            'Hinter den Kulissen im Schnitt',
            'Drehbuchschreiben in der IDW',
            'Die Mac-Labore',
            'Ein Tag an der HAW Kiel',
            'Pause am Sokratesplatz',
            'Ein Kurzfilm entsteht',
            'Lernen in der Bibliothek',
            'Licht und Schatten im Fotolabor',
            'Auszeit an der Förde',
        ];
        $tagIds = [];
        $postDate = new DateTime('-1 day');

        foreach (array_values($posts) as $index => $post) {
            $username = $post['username'];
            $filename = $uploadedNames[$post['post_video_file']] ?? $post['post_video_file'];
            $slug = str_replace('_', '-', pathinfo($filename, PATHINFO_FILENAME));
            if (Entry::find()->sectionId($section->id)->slug($slug)->status(null)->exists()) {
                continue;
            }

            $profile = Entry::find()->section('campusProfiles')->profileUsername($username)->one();
            if ($profile === null) {
                throw new RuntimeException('Kein veröffentlichtes Campus-Profil für ' . $username);
            }

            $storyTagIds = [];
            foreach ($post['post_tags'] as $label) {
                $key = mb_strtolower($label);
                if (!isset($tagIds[$key])) {
                    $tag = Tag::find()->groupId($tagGroup->id)->title($label)->one();
                    if ($tag === null) {
                        $tag = new Tag(['groupId' => $tagGroup->id, 'title' => $label]);
                        if (!Craft::$app->getElements()->saveElement($tag)) {
                            throw new RuntimeException(implode(' · ', $tag->getErrorSummary(true)));
                        }
                    }
                    $tagIds[$key] = $tag->id;
                }
                $storyTagIds[] = $tagIds[$key];
            }

            $entry = new Entry([
                'sectionId' => $section->id,
                'typeId' => $type->id,
                'title' => $titles[$index] ?? 'Campus Story von ' . $profile->title,
                'slug' => $slug,
                'postDate' => (clone $postDate)->modify("+$index minutes"),
                'enabled' => true,
            ]);
            $entry->setFieldValues([
                'storyAuthor' => [$profile->id],
                'storyBody' => $post['post_text'],
                'storyMedia' => $mediaBase . 'src_auto_generated/' . rawurlencode($filename),
                'storyPoster' => $mediaBase . 'thumb_auto_generated/' . rawurlencode(pathinfo($filename, PATHINFO_FILENAME) . '.jpg'),
                'storyTags' => array_values(array_unique($storyTagIds)),
            ]);

            if (!Craft::$app->getElements()->saveElement($entry)) {
                throw new RuntimeException($entry->title . ': ' . implode(' · ', $entry->getErrorSummary(true)));
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        // Die importierten Beiträge werden nach der Einrichtung redaktionell bearbeitet.
        return false;
    }
}
