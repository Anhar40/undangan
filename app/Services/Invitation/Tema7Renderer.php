<?php

namespace App\Services\Invitation;

use App\Data\InvitationViewData;

class Tema7Renderer extends AbstractTemplateRenderer
{
    protected function key(): string
    {
        return 'tema7';
    }

    protected function apply(string $html, InvitationViewData $data): string
    {
        $label = $data->coupleLabel();
        foreach (['5662f776', '50b91502'] as $id) {
            $html = $this->heading($html, $id, $label);
        }
        [$firstPerson, $secondPerson] = $data->orderedPeople();
        $html = $this->heading($html, '5ad3cc9b', $this->initial($firstPerson));
        $html = $this->heading($html, '382fa9be', $this->initial($secondPerson));
        $html = $this->rewriter->setAnimatedHeadline($html, '29936b99', '_ '.$label.' _');

        // This theme has no dedicated guest-name widget. The "SPECIAL
        // INVITATION :" line of the gate cover is the only native slot, so a
        // personalised invitation appends the guest name there to keep ?to=
        // working. Without a real guest name the original line is kept so the
        // demo keeps the source template's exact design.
        $guest = trim($data->guestName);

        if ($guest !== '' && $guest !== 'Nama Tamu') {
            $html = $this->richHeading($html, '5ffe9b83', 'SPECIAL INVITATION :<br>'.$this->e($guest));
        }

        $date = $this->formattedDate($data->saveTheDate);
        $html = $this->rewriter->setDividerText($html, '508350cd', $date);
        $html = $this->rewriter->setDividerText($html, '8b78c5a', $date);

        $html = $this->rewriter->setTextWidget($html, '36328d08', $data->quote);
        $html = $this->rewriter->setTextWidget($html, '4d7b249c', $data->quoteSource);

        $html = $this->applyCouple($html, $data, [
            'bride_names' => ['4ea61b90'],
            'groom_names' => ['1cf44fc0'],
            'bride_parents' => ['3c57b804'],
            'groom_parents' => ['68b4fb0d'],
            'bride_instagram' => ['28fc00cc'],
            'groom_instagram' => ['4d4c1a87'],
        ], false);
        $html = $this->rewriter->setTextWidget($html, '3c57b804', $this->parentsLine($data->firstPerson(), false));
        $html = $this->rewriter->setTextWidget($html, '68b4fb0d', $this->parentsLine($data->secondPerson(), false));

        if (! $data->sample) {
            [$first, $second] = $data->orderedPeople();
            $firstRole = $data->coupleOrder()->isMaleFirst() ? 'groom' : 'bride';
            $secondRole = $firstRole === 'groom' ? 'bride' : 'groom';
            $html = $this->rewriter->setImageSource($html, '78d222cb', $first->photo, $data->photoPosition($firstRole), $firstRole, null);
            $html = $this->rewriter->setImageSource($html, '2db166eb', $second->photo, $data->photoPosition($secondRole), $secondRole, null);
        }

        $html = $this->applyTema7Events($html, $data);

        $html = $this->applyStories($html, $data, [
            ['title' => '45e2f4af', 'description' => '553c571f'],
            ['title' => '16a45579', 'description' => '2ec8375c'],
            ['title' => '27f7cb01', 'description' => '1b5679e4'],
        ]);
        // story titles in tema7 are year/label headings, descriptions text-editor; keep divider labels as template text
        $html = $this->applyTema7Stories($html, $data);

        $html = $this->applyGallery($html, $data, '35c639f3');
        $html = $this->applyTema7Gifts($html, $data);
        $html = $this->applyTema7LiveStream($html, $data);

        $html = $this->rewriter->setTextWidget($html, '3006a155', $data->invitationMessage);
        $html = $this->heading($html, '65fc2086', 'See You on Our Big Day');
        $html = $this->heading($html, '709ba826', $label);

        return $this->applyCountdown($html, $data, '~(elementor-countdown-wrapper" data-date=")[^"]*(")~i');
    }

    private function applyTema7Events(string $html, InvitationViewData $data): string
    {
        $primary = $data->events[0] ?? null;
        if ($primary) {
            $html = $this->rewriter->setCounter($html, '1d0a9ac2', (int) $primary->day);
            $html = $this->heading($html, '72ed7958', $primary->month.' '.$primary->year);
        }

        $slots = [
            ['title' => '77ac3040', 'datetime' => '6af5ebe', 'location_name' => '7f13dc3e', 'location' => '52d61d76', 'map' => '3f971868'],
            ['title' => '4f12768a', 'datetime' => '3c48e8c6', 'location_name' => '7525ccc2', 'location' => '6c7b4ac6', 'map' => '3ddf7e43'],
        ];

        foreach ($slots as $index => $slot) {
            $event = $data->events[$index] ?? null;
            if (! $event) {
                continue;
            }

            $html = $this->heading($html, $slot['title'], $event->title);
            $html = $this->rewriter->setTextWidgetLines($html, $slot['datetime'], [$this->longDate($event), $this->clockTime($event->timeLabel)]);
            $html = $this->heading($html, $slot['location_name'], $this->locationName($event) !== '' ? $this->locationName($event) : 'LOKASI ACARA');
            $location = trim((string) $event->address) !== '' ? $event->address : $event->locationLabel;
            if (trim((string) $event->description) !== '') {
                $location .= "\n\n".$event->description;
            }
            if (trim((string) $event->dressCode) !== '') {
                $location .= "\n\nDress code: ".$event->dressCode;
            }
            $html = $this->rewriter->setTextWidget($html, $slot['location'], $location);
            $html = $this->rewriter->setLinkHref($html, $slot['map'], $event->mapsUrl);
        }

        return $html;
    }

    private function applyTema7Stories(string $html, InvitationViewData $data): string
    {
        $slots = [
            ['title' => '45e2f4af', 'description' => '553c571f', 'divider' => '6aad79ce'],
            ['title' => '16a45579', 'description' => '2ec8375c', 'divider' => '304feaf8'],
            ['title' => '27f7cb01', 'description' => '1b5679e4', 'divider' => '6de213d8'],
        ];

        foreach ($slots as $index => $slot) {
            $story = $data->stories[$index] ?? null;
            if (! $story) {
                continue;
            }

            $label = trim($story->storyDate) !== '' ? $story->storyDate : $story->title;
            $html = $this->heading($html, $slot['title'], $label !== '' ? $label : $story->title);
            $html = $this->rewriter->setTextWidget($html, $slot['description'], $story->description);
            $html = $this->rewriter->setDividerText($html, $slot['divider'], $story->title);
        }

        return $html;
    }

    private function applyTema7Gifts(string $html, InvitationViewData $data): string
    {
        $address = trim((string) $data->giftAddress);
        $html = $this->rewriter->setTextWidget($html, '14ff5698', $address !== '' ? 'Alamat Pengiriman Kado: '.$address : '');

        $options = [];
        foreach ($data->giftAccounts as $account) {
            if (trim($account->accountNumber) === '') {
                continue;
            }
            if (count($options) >= 4) {
                break;
            }
            $label = trim($account->label.' A/n '.$account->accountName.' ( '.$account->accountNumber.' )');
            $options[] = ['label' => $label, 'value' => $account->accountNumber];
        }
        $html = $this->rewriter->setBankSelect($html, '64cd07f4', $options);

        return $html;
    }

    private function applyTema7LiveStream(string $html, InvitationViewData $data): string
    {
        $url = $data->primaryEvent()?->liveStreamUrl;
        if ($url) {
            $html = $this->rewriter->setLinkHref($html, '6c6ba883', $url);
        }

        return $html;
    }

    protected function featureHiddenIds(): array
    {
        return [
            'story' => ['7f26c902'],
            'gallery' => ['747d21b9'],
            'gift' => ['4dfdcca7'],
            'rsvp' => ['d63aa8e'],
            'countdown' => ['5b39b1a3'],
            'quote' => ['7a1a529f'],
            'live_stream' => ['3388d4e4', '6c6ba883'],
        ];
    }

    protected function backgroundIds(): array
    {
        return [];
    }

    /**
     * Cover, countdown, gift and closing photos live in the generated
     * Elementor stylesheet, not in data-settings.
     */
    protected function cssBackgroundIds(): array
    {
        return [
            'cover' => '7b53a9da',
            'cover_inner' => '524bf537',
            'countdown' => '5b39b1a3',
            'gift' => '4dfdcca7',
            'closing' => '77d74f89',
        ];
    }

    protected function giftWidgetIds(): array
    {
        return ['button' => '64cd07f4', 'panel' => '64cd07f4'];
    }

    protected function removedWidgetIds(InvitationViewData $data): array
    {
        return ['6f91e171', '276bc69e', '2a9f5a81', 'b98f83f'];
    }

    protected function emptyWidgetIds(InvitationViewData $data): array
    {
        $ids = [];
        [$first, $second] = $data->orderedPeople();

        foreach (['5662f776', '50b91502', '709ba826'] as $id) {
            if ($data->coupleLabel() === '') {
                $ids[] = $id;
            }
        }
        if (trim($data->quote) === '') {
            $ids[] = '36328d08';
        }
        if (trim($data->quoteSource) === '') {
            $ids[] = '4d7b249c';
        }
        if (trim($data->invitationMessage) === '') {
            $ids[] = '3006a155';
        }
        if (! $data->musicUrl || ! ($data->features['music'] ?? false)) {
            $ids[] = '5ca921b4';
        }
        if (trim($first->fullName) === '') {
            $ids[] = '4ea61b90';
        }
        if (trim($second->fullName) === '') {
            $ids[] = '1cf44fc0';
        }
        if ($this->personParentsEmpty($first)) {
            $ids[] = '3c57b804';
        }
        if ($this->personParentsEmpty($second)) {
            $ids[] = '68b4fb0d';
        }
        if (trim((string) $first->instagram) === '') {
            $ids[] = '28fc00cc';
        }
        if (trim((string) $second->instagram) === '') {
            $ids[] = '4d4c1a87';
        }
        if (! $first->photo) {
            $ids[] = '78d222cb';
        }
        if (! $second->photo) {
            $ids[] = '2db166eb';
        }

        $eventSlots = [
            ['title' => '77ac3040', 'datetime' => '6af5ebe', 'location_name' => '7f13dc3e', 'location' => '52d61d76', 'map' => '3f971868'],
            ['title' => '4f12768a', 'datetime' => '3c48e8c6', 'location_name' => '7525ccc2', 'location' => '6c7b4ac6', 'map' => '3ddf7e43'],
        ];
        foreach ($eventSlots as $index => $slot) {
            $event = $data->events[$index] ?? null;
            if (! $event) {
                $ids = array_merge($ids, array_values($slot));

                continue;
            }
            if (! $event->mapsUrl) {
                $ids[] = $slot['map'];
            }
        }

        $storySlots = [
            ['title' => '45e2f4af', 'description' => '553c571f', 'divider' => '6aad79ce'],
            ['title' => '16a45579', 'description' => '2ec8375c', 'divider' => '304feaf8'],
            ['title' => '27f7cb01', 'description' => '1b5679e4', 'divider' => '6de213d8'],
        ];
        foreach ($storySlots as $index => $slot) {
            $story = $data->stories[$index] ?? null;
            if (! $story) {
                $ids = array_merge($ids, array_values($slot));

                continue;
            }
            if (trim($story->title) === '' && trim((string) $story->storyDate) === '') {
                $ids[] = $slot['title'];
                $ids[] = $slot['divider'];
            }
            if (trim($story->description) === '') {
                $ids[] = $slot['description'];
            }
        }

        if ($data->giftAccounts === []) {
            $ids[] = '64cd07f4';
        }
        if (trim((string) $data->giftAddress) === '') {
            $ids[] = '14ff5698';
        }

        if (! $data->primaryEvent()?->liveStreamUrl) {
            $ids[] = '3388d4e4';
            $ids[] = '6c6ba883';
        }

        return array_values(array_unique($ids));
    }
}
