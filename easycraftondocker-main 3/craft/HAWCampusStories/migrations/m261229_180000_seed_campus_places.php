<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Entry;
use RuntimeException;

class m261229_180000_seed_campus_places extends Migration
{
    public function safeUp(): bool
    {
        $entries = Craft::$app->getEntries();
        $section = $entries->getSectionByHandle('campusPlaces');
        $type = $entries->getEntryTypeByHandle('campusPlace');
        $mapPage = Entry::find()->section('campusMapPage')->status(null)->one();

        if ($section === null || $type === null || $mapPage === null) {
            throw new RuntimeException('Craft-Konfiguration für die Campus-Karte fehlt.');
        }

        $places = [
            'faehranleger' => [
                'Fähranleger Dietrichsdorf', 1, 34, 84,
                'Anleger der Schwentinefähre am Campus-Ufer.',
            ],
            'sokratesplatz' => [
                'Sokratesplatz', 2, 52, 33,
                'Zentraler Platz zwischen Audimax und großem Hörsaalgebäude.',
            ],
            'lerndock23' => [
                'Lerndock23', 3, 50, 14.5,
                'Bibliothek und Lernplätze im Gebäude C23.',
            ],
            'schwentine-mensa' => [
                'Schwentine-Mensa', 4, 69, 76.5,
                'Die Mensa am Wasser im Gebäude C15.',
            ],
            'audimax' => [
                'Audimax', 5, 65, 26,
                'Der große Veranstaltungsraum im Gebäude C18 am Sokratesplatz.',
            ],
            'bunker-d' => [
                'Bunker-D', 6, 32, 41.5,
                'Kulturort und Treffpunkt an der Schwentinestraße.',
            ],
        ];
        $placeIds = [];

        foreach ($places as $slug => [$name, $number, $x, $y, $description]) {
            $place = Entry::find()->sectionId($section->id)->slug($slug)->status(null)->one();
            if ($place === null) {
                $place = new Entry([
                    'sectionId' => $section->id,
                    'typeId' => $type->id,
                    'title' => $name,
                    'slug' => $slug,
                    'enabled' => true,
                ]);
                $place->setFieldValues([
                    'campusPlaceNumber' => $number,
                    'campusPlaceX' => $x,
                    'campusPlaceY' => $y,
                    'campusPlaceDescription' => $description,
                ]);
                $this->saveEntry($place);
            }
            $placeIds[$slug] = $place->id;
        }

        if (!$mapPage->campusMapIntro) {
            $mapPage->setFieldValue(
                'campusMapIntro',
                'Entdecke Orte auf dem Campus Dietrichsdorf. Wähle eine Nummer auf der Karte und finde passende Campus Stories.'
            );
            $this->saveEntry($mapPage);
        }

        $storyPlaces = [
            '19-kiel-post' => 'faehranleger',
            '19-sokratesplatz-post' => 'sokratesplatz',
            '19-studitipps-post' => 'lerndock23',
        ];
        foreach ($storyPlaces as $storySlug => $placeSlug) {
            $story = Entry::find()->section('campusStories')->slug($storySlug)->status(null)->one();
            if ($story === null || $story->storyPlace->status(null)->exists()) {
                continue;
            }
            $story->setFieldValue('storyPlace', [$placeIds[$placeSlug]]);
            $this->saveEntry($story);
        }

        return true;
    }

    private function saveEntry(Entry $entry): void
    {
        if (!Craft::$app->getElements()->saveElement($entry)) {
            throw new RuntimeException($entry->title . ': ' . implode(' · ', $entry->getErrorSummary(true)));
        }
    }

    public function safeDown(): bool
    {
        // Die angelegten Orte und Zuordnungen sind redaktionell bearbeitbare Inhalte.
        return false;
    }
}
