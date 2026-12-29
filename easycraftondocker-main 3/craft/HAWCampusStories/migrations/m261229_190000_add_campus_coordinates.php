<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Entry;
use RuntimeException;

class m261229_190000_add_campus_coordinates extends Migration
{
    public function safeUp(): bool
    {
        // Koordinaten der sechs Campus-Orte aus OpenStreetMap.
        $coordinates = [
            'faehranleger' => [54.329385, 10.178492],
            'sokratesplatz' => [54.333069, 10.180978],
            'lerndock23' => [54.334153, 10.181257],
            'schwentine-mensa' => [54.329770, 10.181023],
            'audimax' => [54.333587, 10.181524],
            'bunker-d' => [54.332726, 10.179248],
        ];

        foreach ($coordinates as $slug => [$latitude, $longitude]) {
            $place = Entry::find()->section('campusPlaces')->slug($slug)->status(null)->one();
            if ($place === null) {
                continue;
            }

            $values = [];
            if ($place->campusPlaceLatitude === null) {
                $values['campusPlaceLatitude'] = $latitude;
            }
            if ($place->campusPlaceLongitude === null) {
                $values['campusPlaceLongitude'] = $longitude;
            }
            if ($values === []) {
                continue;
            }

            $place->setFieldValues($values);
            if (!Craft::$app->getElements()->saveElement($place)) {
                throw new RuntimeException(implode(' · ', $place->getErrorSummary(true)));
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        // Die Koordinaten können in Craft redaktionell bearbeitet werden.
        return false;
    }
}
