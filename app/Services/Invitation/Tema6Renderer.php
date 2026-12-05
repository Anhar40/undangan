<?php

namespace App\Services\Invitation;

use App\Data\GalleryViewData;
use App\Data\InvitationViewData;

class Tema6Renderer extends AbstractTemplateRenderer
{
    protected function key(): string
    {
        return 'tema6';
    }

    protected function apply(string $html, InvitationViewData $data): string
    {
        $html = $this->heading($html, '6f702b8b', $data->coupleLabel());
        $html = $this->heading($html, '1cbbd487', $data->coupleLabel());
        $html = $this->heading($html, '6c3449d', $this->formattedDate($data->saveTheDate));
        $html = $this->heading($html, '4e3cb117', $data->guestName);
        $html = $this->heading($html, '1dc4621', $data->quote);
        $html = $this->heading($html, '344c8e4d', $data->quoteSource);

        $html = $this->applyCouple($html, $data, [
            'bride_names' => ['5a121112', '7ce82599'],
            'groom_names' => ['3a7adaee', '779aa888'],
            'bride_parents' => ['7796fa10'],
            'groom_parents' => ['641c6510'],
            'bride_instagram' => ['211df572'],
            'groom_instagram' => ['5c311535'],
        ], false);

        $html = $this->applyTema6EventBackgrounds($html, $data);

        $html = $this->applyTema6CouplePhotos($html, $data);

        $html = $this->applyTema6QuoteCarousel($html, $data);

        $html = $this->applyTema6Events($html, $data);

        $html = $this->applyStories($html, $data, [
            ['image' => '76f1be61', 'title' => '3f71eec5', 'description' => '4bb65b34'],
            ['image' => '7c67f3a8', 'title' => '3f68023a', 'description' => '4f552704'],
            ['image' => '4f377411', 'title' => '7dcab86b', 'description' => '26f9666b'],
        ]);

        $html = $this->applyGallery($html, $data, '394aa23e');

        $html = $this->applyTema6Gifts($html, $data);

        $html = $this->heading($html, '54fdaabc', $data->invitationMessage);
        $html = $this->heading($html, '2e46205c', 'KAMI YANG BERBAHAGIA,');
        $html = $this->heading($html, '7c69a6f', $data->coupleLabel());

        return $this->applyCountdown($html, $data, '~(wpkoi-elements-countdown-items" data-date=")[^"]*(")~i');
    }

    /**
     * Each event carries a decorative photo slideshow. When the customer has
     * no dedicated photo for it, borrow Foto Pendukung and then the gallery so
     * the section never renders as an empty grey block. The design itself is
     * untouched: this only fills the background slot the template already has.
     */
    private function applyTema6EventBackgrounds(string $html, InvitationViewData $data): string
    {
        if ($data->sample) {
            return $html;
        }

        $fallback = array_values(array_filter(
            $data->supportingPhotos,
            static fn ($photo): bool => is_string($photo) && trim($photo) !== '',
        ));

        if ($fallback === []) {
            $fallback = array_values(array_filter(array_map(
                static fn (GalleryViewData $photo): string => trim($photo->url),
                $data->galleries,
            )));
        }

        if ($fallback === []) {
            return $html;
        }

        $ids = $this->backgroundIds();

        foreach (['event_1' => 0, 'event_2' => 1] as $slot => $index) {
            if (($data->backgrounds[$slot] ?? []) !== []) {
                continue;
            }

            $id = $ids[$slot] ?? null;

            if ($id === null) {
                continue;
            }

            $url = $fallback[$index] ?? $fallback[0];
            $position = $data->photoPosition('backgrounds', $slot);

            $html = $this->rewriter->setBackgroundGallery($html, $id, [$url], $position, 'backgrounds', $slot);
        }

        return $html;
    }

    /**
     * The couple photos are plain image widgets, so they follow the customer's
     * own uploads instead of the template's sample couple.
     */
    private function applyTema6CouplePhotos(string $html, InvitationViewData $data): string
    {
        if ($data->sample) {
            return $html;
        }

        [$first, $second] = $data->orderedPeople();
        $firstRole = $data->coupleOrder()->isMaleFirst() ? 'groom' : 'bride';
        $secondRole = $firstRole === 'groom' ? 'bride' : 'groom';

        $html = $this->rewriter->setImageSource(
            $html,
            '61fba5f5',
            $first->photo,
            $data->photoPosition($firstRole),
            $firstRole,
            null,
        );

        return $this->rewriter->setImageSource(
            $html,
            '54a3c3a9',
            $second->photo,
            $data->photoPosition($secondRole),
            $secondRole,
            null,
        );
    }

    /**
     * The quote section carries a small photo carousel. It must show the
     * customer's photos, never the template's stock couple.
     */
    private function applyTema6QuoteCarousel(string $html, InvitationViewData $data): string
    {
        if ($data->sample) {
            return $html;
        }

        $photos = array_values(array_filter(array_map(
            static fn (GalleryViewData $photo): string => trim($photo->url),
            $data->galleries,
        )));

        if ($photos === []) {
            $photos = array_values(array_filter(array_map(
                static fn ($path): string => is_string($path) ? trim($path) : '',
                $data->supportingPhotos,
            )));
        }

        if ($photos === []) {
            return $html;
        }

        $positions = [];
        foreach ($photos as $index => $_url) {
            $pos = $data->photoPosition('galleries', $index);

            if ($pos !== null) {
                $positions[$index] = $pos;
            }
        }

        return $this->rewriter->setCarouselImages($html, '3a52ccca', array_slice($photos, 0, 4), $positions, 'galleries');
    }

    private function applyTema6Events(string $html, InvitationViewData $data): string
    {
        $slots = [
            ['title' => '4a55df08', 'date' => '17eedd5a', 'label' => '37dc4ffe', 'location' => '46d3580b', 'map' => '1fb0d89'],
            ['title' => '55b867ae', 'date' => '7f61bb7c', 'label' => '5fc561a4', 'location' => '48ffd8d9', 'map' => '5155ff6c'],
        ];

        foreach ($slots as $index => $slot) {
            $event = $data->events[$index] ?? null;
            if (! $event) {
                continue;
            }

            $html = $this->heading($html, $slot['title'], $event->title);
            $dateText = $this->longDate($event);
            if (trim($event->timeLabel) !== '') {
                $dateText .= "\n".$event->timeLabel;
            }
            $html = $this->rewriter->setTextWidget($html, $slot['date'], $dateText);

            // No placeholder venue: an event without a location stays blank
            // instead of advertising a place the customer never set.
            $location = $this->e($this->locationName($event));
            if (trim((string) $event->address) !== '' && ! str_contains($event->locationLabel, $event->address)) {
                $location = $this->e($this->locationName($event)).'<br>'.$this->e($event->address);
            }
            if (trim((string) $event->description) !== '') {
                $location .= '<br><br>'.$this->lineBreaks($event->description);
            }
            if (trim((string) $event->dressCode) !== '') {
                $location .= '<br><br>Dress code: '.$this->e($event->dressCode);
            }
            $html = $this->richHeading($html, $slot['location'], $location);
            $html = $this->rewriter->setLinkHref($html, $slot['map'], $event->mapsUrl);
        }

        return $html;
    }

    private function applyTema6Gifts(string $html, InvitationViewData $data): string
    {
        $account = $data->giftAccounts[0] ?? null;

        if ($account) {
            $html = $this->heading($html, '505b992a', $account->label);
            $html = $this->heading($html, '9a83dde', $account->accountName);
            $html = $this->heading($html, '218834c9', $account->accountNumber);
            $html = $this->rewriter->setCopyText($html, '46938a09', $account->accountNumber);
        }

        $address = $this->giftAddress($data);
        if ($address !== null && trim($address) !== '') {
            $html = $this->heading($html, '35259ac5', $address);
            $html = $this->rewriter->setCopyText($html, '33a82f4c', $address);
        }

        return $html;
    }

    protected function featureHiddenIds(): array
    {
        return [
            'story' => ['281ee91c'],
            'gallery' => ['77286784'],
            'gift' => ['4fdefee'],
            'rsvp' => [],
            'countdown' => ['338d3de', '4ef64bb5'],
            'quote' => ['4bfdbac5'],
        ];
    }

    protected function backgroundIds(): array
    {
        return [
            'cover' => '81dc904',
            'cover_inner' => '6859c67e',
            'event_1' => '5392566a',
            'event_2' => '29f73c26',
            'closing' => '498a679c',
        ];
    }

    /**
     * Decorative photo columns whose background photo is CSS-only.
     */
    protected function cssBackgroundIds(): array
    {
        return [
            'event_1' => '112e08ab',
            'event_2' => '41465c4e',
            'gallery' => '4befb23e',
            'story' => '72c146a0',
        ];
    }

    protected function giftWidgetIds(): array
    {
        return ['button' => '46938a09', 'panel' => '195aef17'];
    }

    protected function removedWidgetIds(InvitationViewData $data): array
    {
        $ids = ['596292a9']; // sample audio toggle widget wrapper hidden by feature/music handling
        foreach (['76f1be61', '7c67f3a8', '4f377411'] as $index => $id) {
            if (! ($data->stories[$index]?->image ?? null)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    protected function emptyWidgetIds(InvitationViewData $data): array
    {
        $ids = [];
        [$first, $second] = $data->orderedPeople();

        if ($data->coupleLabel() === '') {
            $ids[] = '6f702b8b';
            $ids[] = '1cbbd487';
            $ids[] = '7c69a6f';
        }
        if ($data->saveTheDate === '') {
            $ids[] = '6c3449d';
        }
        if (trim($data->guestName) === '') {
            $ids[] = '4e3cb117';
        }
        if (trim($data->quote) === '' && trim($data->quoteSource) === '') {
            $ids[] = '1dc4621';
            $ids[] = '344c8e4d';
        } elseif (trim($data->quoteSource) === '') {
            $ids[] = '344c8e4d';
        }
        if (trim($data->invitationMessage) === '') {
            $ids[] = '54fdaabc';
        }
        if (! $data->musicUrl || ! ($data->features['music'] ?? false)) {
            $ids[] = '2795629b';
        }

        // Couple photos and the quote carousel only show customer uploads; the
        // template's sample photos must never appear on a real invitation.
        if (! $first->photo) {
            $ids[] = '61fba5f5';
        }
        if (! $second->photo) {
            $ids[] = '54a3c3a9';
        }
        if ($data->galleries === [] && $data->supportingPhotos === []) {
            $ids[] = '3a52ccca';
        }

        foreach (['5a121112', '7ce82599'] as $id) {
            if (trim($first->fullName) === '') {
                $ids[] = $id;
            }
        }
        foreach (['3a7adaee', '779aa888'] as $id) {
            if (trim($second->fullName) === '') {
                $ids[] = $id;
            }
        }
        if ($this->personParentsEmpty($first)) {
            $ids[] = '7796fa10';
        }
        if ($this->personParentsEmpty($second)) {
            $ids[] = '641c6510';
        }
        if (trim((string) $first->instagram) === '') {
            $ids[] = '211df572';
        }
        if (trim((string) $second->instagram) === '') {
            $ids[] = '5c311535';
        }

        $eventSlots = [
            ['title' => '4a55df08', 'date' => '17eedd5a', 'label' => '37dc4ffe', 'location' => '46d3580b', 'map' => '1fb0d89'],
            ['title' => '55b867ae', 'date' => '7f61bb7c', 'label' => '5fc561a4', 'location' => '48ffd8d9', 'map' => '5155ff6c'],
        ];
        foreach ($eventSlots as $index => $slot) {
            $event = $data->events[$index] ?? null;
            if (! $event) {
                $ids = array_merge($ids, array_values($slot));

                continue;
            }
            // The "LOKASI ACARA" caption and the venue itself both collapse
            // when the customer left the location empty.
            if ($this->locationName($event) === '') {
                $ids[] = $slot['label'];
                $ids[] = $slot['location'];
            }
            if (! $event->mapsUrl) {
                $ids[] = $slot['map'];
            }
        }

        $storySlots = [
            ['image' => '76f1be61', 'title' => '3f71eec5', 'description' => '4bb65b34'],
            ['image' => '7c67f3a8', 'title' => '3f68023a', 'description' => '4f552704'],
            ['image' => '4f377411', 'title' => '7dcab86b', 'description' => '26f9666b'],
        ];
        foreach ($storySlots as $index => $slot) {
            $story = $data->stories[$index] ?? null;
            if (! $story) {
                $ids = array_merge($ids, array_values($slot));

                continue;
            }
            if (! $story->image) {
                $ids[] = $slot['image'];
            }
            if (trim($story->title) === '') {
                $ids[] = $slot['title'];
            }
            if (trim($story->description) === '') {
                $ids[] = $slot['description'];
            }
        }

        $account = $data->giftAccounts[0] ?? null;
        if (! $account) {
            $ids[] = '195aef17';
        }
        if ($data->giftAddress === null || trim($data->giftAddress) === '') {
            $ids[] = '651e49c7';
        }

        // RSVP is feature-hidden by user; guestbook widget lives inside gift section
        // in the outline? actually guestbook 166df0d2 is inside 4fdefee section? checked: yes.
        // If rsvp disabled we hide widget only; if gifts hidden too, section hidden by featureHiddenIds.
        if (! ($data->features['rsvp'] ?? false)) {
            $ids[] = '166df0d2';
        }

        return array_values(array_unique($ids));
    }
}
