<?php

namespace modules;

use Craft;
use craft\elements\Entry;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use yii\web\Response;

class ContactController extends Controller
{
    protected array|bool|int $allowAnonymous = ['senden'];

    public function actionSenden(): ?Response
    {
        $this->requireSiteRequest();
        $this->requirePostRequest();

        $session = Craft::$app->getSession();
        $values = [];
        foreach (['sender', 'email', 'subject', 'message'] as $name) {
            $value = $this->request->getBodyParam($name);
            $values[$name] = is_string($value) ? trim($value) : '';
        }

        $errors = [];
        if (mb_strlen($values['sender']) > 80) {
            $errors[] = 'Bitte kürze deinen Namen auf höchstens 80 Zeichen.';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) {
            $errors[] = 'Bitte gib eine gültige E-Mail-Adresse ein.';
        }
        if ($values['subject'] === '' || mb_strlen($values['subject']) > 100) {
            $errors[] = 'Bitte gib einen Betreff mit maximal 100 Zeichen ein.';
        }
        if ($values['message'] === '' || mb_strlen($values['message']) > 3000) {
            $errors[] = 'Bitte schreib eine Nachricht mit maximal 3000 Zeichen.';
        }

        // Das versteckte Feld bleibt bei normaler Benutzung leer.
        if ($this->request->getBodyParam('website', '') !== '') {
            $errors[] = 'Das Formular konnte nicht gesendet werden.';
        }
        if (time() - $session->get('contactLastSent', 0) < 15) {
            $errors[] = 'Bitte warte einen Moment, bevor du erneut sendest.';
        }
        if ($errors) {
            return $this->asFailure($errors[0], routeParams: ['formErrors' => $errors, 'formValues' => $values]);
        }

        // Die Anfrage ist nur im Backend sichtbar und hat keine öffentliche URL.
        $section = Craft::$app->getEntries()->getSectionByHandle('contactRequests');
        $entry = new Entry();
        $entry->sectionId = $section->id;
        $entry->typeId = $section->getEntryTypes()[0]->id;
        $entry->enabled = false;
        $entry->title = $values['subject'];
        $entry->setFieldValues([
            'contactSender' => $values['sender'],
            'contactEmail' => $values['email'],
            'contactMessage' => $values['message'],
        ]);

        if (!Craft::$app->getElements()->saveElement($entry)) {
            $error = 'Deine Nachricht wurde nicht gespeichert. Bitte versuche es noch einmal.';
            return $this->asFailure($error, routeParams: ['formErrors' => [$error], 'formValues' => $values]);
        }

        $session->set('contactLastSent', time());
        $session->setFlash('contactReceived', true);
        return $this->redirect(UrlHelper::siteUrl('kontakt'));
    }
}
