<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Entry;
use RuntimeException;

class m261210_120000_seed_campus_profiles extends Migration
{
    public function safeUp(): bool
    {
        $service = Craft::$app->getEntries();
        $section = $service->getSectionByHandle('campusProfiles');
        $type = $service->getEntryTypeByHandle('campusProfile');

        if ($section === null || $type === null) {
            throw new RuntimeException('Die Craft-Projektkonfiguration für Campus-Profile fehlt.');
        }

        require CRAFT_BASE_PATH . '/model/post_data.php';

        $profiles = [];
        foreach ($posts as $post) {
            $username = $post['username'];
            $imageFile = preg_replace('/^19_T_/', '19_', $post['user_image']);
            $profiles[$username] = [
                'name' => $post['user_realname'],
                'role' => $username === 'max_mertens' ? 'dozent' : 'student',
                'imageUrl' => 'http://haw-kiel.florianschatz.de/dywe/assets/images/' . rawurlencode($imageFile),
            ];
        }
        foreach ($profiles as $username => $profile) {
            $exists = Entry::find()
                ->sectionId($section->id)
                ->profileUsername($username)
                ->status(null)
                ->exists();
            if ($exists) {
                continue;
            }

            $entry = new Entry([
                'sectionId' => $section->id,
                'typeId' => $type->id,
                'title' => $profile['name'],
                'slug' => str_replace('_', '-', $username),
                'enabled' => true,
            ]);
            $entry->setFieldValues([
                'profileUsername' => $username,
                'profileRole' => $profile['role'],
                'profileImageUrl' => $profile['imageUrl'],
            ]);
            if (!Craft::$app->getElements()->saveElement($entry)) {
                throw new RuntimeException($username . ': ' . implode(' · ', $entry->getErrorSummary(true)));
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        // Die Beispielprofile sind nach der Einrichtung redaktionell bearbeitbare Inhalte.
        return false;
    }
}
