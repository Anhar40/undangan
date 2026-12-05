<?php

namespace App\Services\Invitation;

use App\Data\GalleryViewData;
use App\Data\InvitationViewData;

class Tema8Renderer extends AbstractTemplateRenderer
{
    protected function key(): string
    {
        return 'tema8';
    }

    protected function apply(string $html, InvitationViewData $data): string
    {
        $label = $data->coupleLabel();
        $html = $this->heading($html, '6d17177a', $this->formattedDate($data->saveTheDate));
        $html = $this->heading($html, '5fb1b86d', $label);
        $html = $this->heading($html, '7d1b16c', 'WEDDING');
        $html = $this->heading($html, '52484fa9', 'Dear :');
        $html = $this->heading($html, '38459180', $data->guestName);
        $html = $this->rewriter->setButtonLabel($html, '4e7fda2c', 'BUKA UNDANGAN');

        $html = $this->heading($html, '19e9f880', 'THE WEDDING OF');
        $html = $this->heading($html, '6b16bde6', $label);
        $primary = $data->primaryEvent();
        $heroDate = $primary ? strtoupper($this->locationName($primary) !== '' ? $this->locationName($primary) : 'KARAWANG').' | '.$primary->day.' '.$primary->month.' '.$primary->year : $data->saveTheDate;
        $html = $this->heading($html, '60166791', $heroDate);

        $html = $this->rewriter->setTextWidget($html, '4130a92c', $data->quote);
        $html = $this->heading($html, '5f605573', $data->quoteSource);

        $html = $this->applyCouple($html, $data, [
            'bride_names' => ['7ee9343', '37f04e94'],
            'groom_names' => ['7dabd598', '62f74c79'],
            'bride_parents' => ['3ec72f1f'],
            'groom_parents' => ['5cc39ff'],
            'bride_instagram' => ['c0e3c94'],
            'groom_instagram' => ['15174ed'],
        ], false);
        $html = $this->rewriter->setTextWidget($html, '37f04e94', $data->firstPerson()->fullName);
        $html = $this->rewriter->setTextWidget($html, '62f74c79', $data->secondPerson()->fullName);
        $html = $this->rewriter->setTextWidget($html, '3ec72f1f', $this->parentsLine($data->firstPerson(), false));
        $html = $this->rewriter->setTextWidget($html, '5cc39ff', $this->parentsLine($data->secondPerson(), false));

        if (! $data->sample) {
            [$first, $second] = $data->orderedPeople();
            $firstRole = $data->coupleOrder()->isMaleFirst() ? 'groom' : 'bride';
            $secondRole = $firstRole === 'groom' ? 'bride' : 'groom';
            $html = $this->rewriter->setImageSource($html, '316ff95c', $first->photo, $data->photoPosition($firstRole), $firstRole, null);
            $html = $this->rewriter->setImageSource($html, '61aa173d', $second->photo, $data->photoPosition($secondRole), $secondRole, null);
        }

        $html = $this->applyTema8Events($html, $data);
        $html = $this->applyTema8Stories($html, $data);
        $html = $this->applyTema8GalleryPhotos($html, $data);

        $html = $this->rewriter->setTextWidget($html, '14942852', $this->giftAddress($data) !== '' ? 'Alamat Pengiriman Kado: '.$data->giftAddress : '');

        $options = [];
        foreach ($data->giftAccounts as $account) {
            if (trim($account->accountNumber) === '') {
                continue;
            }
            if (count($options) >= 4) {
                break;
            }
            $labelOpt = trim($account->label.' A/n '.$account->accountName.' ( '.$account->accountNumber.' )');
            $options[] = ['label' => $labelOpt, 'value' => $account->accountNumber];
        }
        $html = $this->rewriter->setBankSelect($html, '1dbca8ef', $options);

        $html = $this->rewriter->setTextWidget($html, '39dfd2f', $data->invitationMessage);
        $html = $this->heading($html, '28c7b960', $label);
        $html = $this->heading($html, '25da6fc', $label);
        $html = $this->heading($html, '4481d6d', 'See You on Our Big Day');
        $html = $this->heading($html, '554faa94', $label);

        return $this->applyCountdown($html, $data, '~(wpkoi-elements-countdown-items" data-date=")[^"]*(")~i');
    }

    /**
     * The gallery section holds one decorative photo and a carousel. Both must
     * show customer photos: supporting photos first, then the gallery grid.
     */
    private function applyTema8GalleryPhotos(string $html, InvitationViewData $data): string
    {
        if ($data->sample) {
            return $html;
        }

        $galleries = array_values(array_filter(array_map(
            static fn (GalleryViewData $photo): string => trim($photo->url),
            $data->galleries,
        )));
        $supporting = array_values(array_filter(array_map(
            static fn ($path): string => is_string($path) ? trim($path) : '',
            $data->supportingPhotos,
        )));

        $carousel = $supporting !== [] ? $supporting : $galleries;

        if ($carousel !== []) {
            $positions = [];
            foreach ($carousel as $index => $_url) {
                $pos = $data->photoPosition($supporting !== [] ? 'supporting' : 'galleries', $index);

                if ($pos !== null) {
                    $positions[$index] = $pos;
                }
            }
            $html = $this->rewriter->setCarouselImages(
                $html,
                '3e320206',
                array_slice($carousel, 0, 6),
                $positions,
                $supporting !== [] ? 'supporting' : 'galleries',
            );
        }

        $decorative = $galleries[0] ?? ($supporting[0] ?? null);

        if ($decorative !== null) {
            $html = $this->rewriter->setImageSource($html, '41d97771', $decorative, $data->photoPosition('galleries', 0), 'galleries', 0);
        }

        return $html;
    }

    private function applyTema8Events(string $html, InvitationViewData $data): string
    {
        $slots = [
            ['title' => '76f1e7f7', 'subtitle' => '34f1185e', 'day' => '202d9a61', 'counter' => '32db369e', 'time' => '18121219', 'location_name' => '16051924', 'location' => '4ddcb05e', 'map' => '7d948564'],
            ['title' => '674a21b3', 'subtitle' => '47b49946', 'day' => '307c20a0', 'counter' => '3afd59', 'time' => '56cba7cf', 'location_name' => '60eb71f9', 'location' => '668990e', 'map' => '5cdb3cee'],
        ];

        foreach ($slots as $index => $slot) {
            $event = $data->events[$index] ?? null;
            if (! $event) {
                continue;
            }

            $html = $this->heading($html, $slot['title'], $event->title);
            $html = $this->heading($html, $slot['subtitle'], '- '.$event->title.' -');
            $html = $this->rewriter->setTextWidget($html, $slot['day'], strtoupper($event->dayName).',');
            $html = $this->rewriter->setCounter($html, $slot['counter'], (int) $event->day, strtoupper($event->month.' '.$event->year));
            $html = $this->rewriter->setTextWidget($html, $slot['time'], $event->timeLabel);
            // No "LOKASI ACARA" placeholder: an event without a venue must stay
            // blank instead of advertising a location the customer never set.
            $html = $this->heading($html, $slot['location_name'], $this->locationName($event));
            $location = trim((string) $event->address) !== '' ? $event->address : '';
            $html = $this->rewriter->setTextWidget($html, $slot['location'], $location);
            $html = $this->rewriter->setLinkHref($html, $slot['map'], $event->mapsUrl);
        }

        return $html;
    }

    private function applyTema8Stories(string $html, InvitationViewData $data): string
    {
        $slots = [
            ['year' => '372c54a3', 'description' => '19d952c4', 'label' => '6fd885cb'],
            ['year' => '3cbaca27', 'description' => 'fd05b83', 'label' => '63e3cf52'],
            ['year' => '2d2047bc', 'description' => '5e3f579d', 'label' => '507d6477'],
        ];

        foreach ($slots as $index => $slot) {
            $story = $data->stories[$index] ?? null;
            if (! $story) {
                continue;
            }
            $year = trim((string) $story->storyDate) !== '' ? $story->storyDate : $story->title;
            $html = $this->heading($html, $slot['year'], $year);
            $html = $this->rewriter->setTextWidget($html, $slot['description'], $story->description);
            $html = $this->rewriter->setDividerText($html, $slot['label'], $story->title);
        }

        return $html;
    }

    protected function featureHiddenIds(): array
    {
        return [
            'story' => ['3b69774d'],
            'gallery' => ['75f40b36'],
            'gift' => ['19e48680'],
            'rsvp' => ['5d90cb9b'],
            'countdown' => ['1da2fa3a'],
            'quote' => ['2e0277da'],
        ];
    }

    /**
     * The gift column and the guestbook share the top section 19e48680: gift is
     * the left column (182d8c45) and the wedding wishes the right one
     * (a59b7c1). Hiding that section for one of them would delete the other,
     * so the section is kept whenever either column still has something to
     * show and emptyWidgetIds() removes just the empty column.
     *
     * The gallery carousel also renders Foto Pendukung, so the section must
     * survive when only supporting photos were uploaded.
     */
    protected function hiddenIds(InvitationViewData $data): array
    {
        $ids = parent::hiddenIds($data);

        if (in_array('75f40b36', $ids, true)
            && $data->galleries === []
            && $data->supportingPhotos !== []) {
            $ids = array_values(array_diff($ids, ['75f40b36']));
        }

        if (in_array('19e48680', $ids, true)
            && (! $this->giftColumnHidden($data) || ! $this->rsvpColumnHidden($data))) {
            $ids = array_values(array_diff($ids, ['19e48680']));
        }

        // The quote section holds nothing but the verse and its source, so an
        // empty quote hides the section instead of leaving an empty band.
        if (trim((string) $data->quote) === '' && trim((string) $data->quoteSource) === '') {
            $ids[] = '2e0277da';
        }

        return array_values(array_unique($ids));
    }

    /** Gift is empty when the customer supplied neither an account nor an address. */
    private function giftColumnHidden(InvitationViewData $data): bool
    {
        return ! ($data->features['gift'] ?? false)
            || ($data->giftAccounts === [] && trim((string) $data->giftAddress) === '');
    }

    /**
     * The guestbook form must stay reachable so guests can send wishes, so this
     * only follows the feature flag and never the greeting count.
     */
    private function rsvpColumnHidden(InvitationViewData $data): bool
    {
        return ! ($data->features['rsvp'] ?? false);
    }

    protected function backgroundIds(): array
    {
        return [
            'cover' => '65aaa244',
        ];
    }

    /**
     * Hero, event and closing photos are CSS-only backgrounds.
     */
    protected function cssBackgroundIds(): array
    {
        return [
            'cover' => 'b7c6fd5',
            'cover_inner' => '557bc3ed',
            'event_1' => '3a37fd5',
            'closing' => '61adbbb3',
        ];
    }

    protected function giftWidgetIds(): array
    {
        return ['button' => '1dbca8ef', 'panel' => '1dbca8ef'];
    }

    protected function removedWidgetIds(InvitationViewData $data): array
    {
        return ['20dbac1d', '1218f53e'];
    }

    protected function emptyWidgetIds(InvitationViewData $data): array
    {
        $ids = [];
        [$first, $second] = $data->orderedPeople();
        if ($data->coupleLabel() === '') {
            $ids = array_merge($ids, ['5fb1b86d', '6b16bde6', '28c7b960', '25da6fc', '554faa94']);
        }
        if ($data->saveTheDate === '') {
            $ids[] = '6d17177a';
        }
        if (trim($data->guestName) === '') {
            $ids[] = '38459180';
        }
        if (trim($data->quote) === '') {
            $ids[] = '4130a92c';
        }
        if (trim($data->quoteSource) === '') {
            $ids[] = '5f605573';
        }
        if (trim($data->invitationMessage) === '') {
            $ids[] = '39dfd2f';
        }
        if (! $data->musicUrl || ! ($data->features['music'] ?? false)) {
            $ids[] = '62700145';
        }
        // Couple and gallery photos only ever show customer uploads.
        if (! $first->photo) {
            $ids[] = '316ff95c';
        }
        if (! $second->photo) {
            $ids[] = '61aa173d';
        }
        if ($data->galleries === [] && $data->supportingPhotos === []) {
            $ids[] = '41d97771';
            $ids[] = '3e320206';
        }
        if (trim($first->fullName) === '') {
            $ids[] = '7ee9343';
            $ids[] = '37f04e94';
        }
        if (trim($second->fullName) === '') {
            $ids[] = '7dabd598';
            $ids[] = '62f74c79';
        }
        if ($this->personParentsEmpty($first)) {
            $ids[] = '3ec72f1f';
        }
        if ($this->personParentsEmpty($second)) {
            $ids[] = '5cc39ff';
        }
        if (trim((string) $first->instagram) === '') {
            $ids[] = 'c0e3c94';
        }
        if (trim((string) $second->instagram) === '') {
            $ids[] = '15174ed';
        }
        if (! $first->photo) {
            $ids[] = '316ff95c';
        }
        if (! $second->photo) {
            $ids[] = '61aa173d';
        }

        $eventSlots = [
            ['title' => '76f1e7f7', 'subtitle' => '34f1185e', 'day' => '202d9a61', 'counter' => '32db369e', 'time' => '18121219', 'location_name' => '16051924', 'location' => '4ddcb05e', 'map' => '7d948564'],
            ['title' => '674a21b3', 'subtitle' => '47b49946', 'day' => '307c20a0', 'counter' => '3afd59', 'time' => '56cba7cf', 'location_name' => '60eb71f9', 'location' => '668990e', 'map' => '5cdb3cee'],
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
            // Blank venue details collapse rather than showing a placeholder.
            if ($this->locationName($event) === '') {
                $ids[] = $slot['location_name'];
            }
            if (trim((string) $event->address) === '') {
                $ids[] = $slot['location'];
            }
        }

        $storySlots = [
            ['year' => '372c54a3', 'description' => '19d952c4', 'label' => '6fd885cb'],
            ['year' => '3cbaca27', 'description' => 'fd05b83', 'label' => '63e3cf52'],
            ['year' => '2d2047bc', 'description' => '5e3f579d', 'label' => '507d6477'],
        ];
        foreach ($storySlots as $index => $slot) {
            $story = $data->stories[$index] ?? null;
            if (! $story) {
                $ids = array_merge($ids, array_values($slot));

                continue;
            }
            if (trim($story->description) === '') {
                $ids[] = $slot['description'];
            }
            if (trim($story->title) === '') {
                $ids[] = $slot['label'];
            }
            if (trim((string) $story->storyDate) === '' && trim($story->title) === '') {
                $ids[] = $slot['year'];
            }
        }

        if ($data->giftAccounts === []) {
            $ids[] = '1dbca8ef';
        }
        if (trim((string) $data->giftAddress) === '') {
            $ids[] = '14942852';
        }

        // Gift and wedding wishes are separate columns of one section, so an
        // empty feature hides its own column instead of the whole section.
        if ($this->giftColumnHidden($data)) {
            $ids[] = '182d8c45';
            $ids[] = '6d8f6ef1';
        }
        if ($this->rsvpColumnHidden($data)) {
            $ids[] = 'a59b7c1';
        }

        return array_values(array_unique($ids));
    }
}
