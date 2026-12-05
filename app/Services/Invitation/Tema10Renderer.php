<?php

namespace App\Services\Invitation;

use App\Data\GalleryViewData;
use App\Data\InvitationViewData;

class Tema10Renderer extends AbstractTemplateRenderer
{
    protected function key(): string
    {
        return 'tema10';
    }

    protected function apply(string $html, InvitationViewData $data): string
    {
        $label = $data->coupleLabel();
        foreach (['40820cec', '42636fa9'] as $id) {
            $html = $this->heading($html, $id, $label);
        }
        $html = $this->heading($html, '2197258c', 'THE WEDDING');
        $html = $this->heading($html, '58d1df05', 'JOIN US TO CELEBRATE THE WEDDING OF');
        $html = $this->heading($html, '367766e6', $this->heroDate($data));
        if ($data->primaryEvent()) {
            $html = $this->rewriter->setLinkHref($html, '71d751a6', $this->googleCalendarUrl($data));
        }

        $html = $this->rewriter->setDividerText($html, '3afb5e40', $this->formattedDate($data->saveTheDate));
        $html = $this->rewriter->setAnimatedHeadline($html, '20bd8342', '_ '.$label.' _');
        $html = $this->rewriter->setAnimatedHeadline($html, '282304', '_ '.$this->formattedDate($data->saveTheDate).' _');
        $html = $this->heading($html, '5d282d5e', 'SPECIAL INVITATION :');
        $html = $this->setTema10Guest($html, $data->guestName);

        $html = $this->rewriter->setTextWidget($html, '6d7d7755', $data->quote);
        $html = $this->rewriter->setTextWidget($html, '7a00fce', $data->quoteSource);

        $html = $this->applyCouple($html, $data, [
            'bride_names' => ['b0fcfa9'],
            'groom_names' => ['62fcd688'],
            'bride_parents' => ['25e8b148'],
            'groom_parents' => ['74aff9de'],
            'bride_instagram' => ['65324532'],
            'groom_instagram' => ['6d0eff9f'],
        ], false);
        // The parents are text-editor widgets, so they need the line helper
        // rather than setHeading(). Each must follow the same person as the
        // name widget directly above it: 62fcd688 is the first visual slot
        // (paired with 74aff9de) and b0fcfa9 the second (paired with
        // 25e8b148). applyCouple() binds those slots to $second and $first
        // respectively, so the parents must use the same order or a name ends
        // up above another person's parents.
        $html = $this->rewriter->setTextWidgetLines($html, '74aff9de', [$this->parentsLine($data->secondPerson(), false)]);
        $html = $this->rewriter->setTextWidgetLines($html, '25e8b148', [$this->parentsLine($data->firstPerson(), false)]);
        if (! $data->sample) {
            [$first] = $data->orderedPeople();
            $role = $data->coupleOrder()->isMaleFirst() ? 'groom' : 'bride';
            // The design has a single couple portrait, not one photo per
            // person, so it uses the cover photo. Falls back to the person's
            // own photo when the customer uploaded no cover.
            $portrait = $this->tema10CouplePortrait($data) ?? $first->photo;
            $html = $this->rewriter->setImageSource($html, 'd40c571', $portrait, $data->photoPosition($role), $role, null);
        }

        $html = $this->applyTema10Events($html, $data);
        $html = $this->applyTema10Stories($html, $data);
        $html = $this->applyGallery($html, $data, '765f65c8');
        $html = $this->applyTema10Gifts($html, $data);
        $html = $this->applyTema10LiveStream($html, $data);
        $html = $this->applyTema10CountdownBackground($html, $data);

        $html = $this->rewriter->setTextWidget($html, '20fff3f6', $data->invitationMessage);
        $html = $this->heading($html, '44b62858', 'See You on Our Big Day');
        $html = $this->heading($html, '494303db', $label);

        return $this->applyCountdown($html, $data, '~(wpkoi-elements-countdown-items" data-date=")[^"]*(")~i');
    }

    /**
     * The countdown section ships with a photo slideshow. Its background comes
     * from Foto Pendukung, falling back to the gallery, so the section keeps
     * the photo the design expects instead of an empty dark band. Only the
     * slideshow images change; every other setting stays as the template
     * authored it.
     */
    private function applyTema10CountdownBackground(string $html, InvitationViewData $data): string
    {
        if ($data->sample) {
            return $html;
        }

        // An explicitly stored slot always wins.
        if (($data->backgrounds['countdown'] ?? []) !== []) {
            return $html;
        }

        $photos = array_values(array_filter(
            $data->supportingPhotos,
            static fn ($photo): bool => is_string($photo) && trim($photo) !== '',
        ));
        $focalGroup = 'supporting';

        if ($photos === []) {
            $photos = array_values(array_filter(array_map(
                static fn (GalleryViewData $photo): string => trim($photo->url),
                $data->galleries,
            )));
            $focalGroup = 'galleries';
        }

        if ($photos === []) {
            return $html;
        }

        return $this->rewriter->setBackgroundGallery(
            $html,
            '4ec64ab1',
            $photos,
            $data->photoPosition('backgrounds', 'countdown'),
            $focalGroup,
            null,
        );
    }

    /**
     * The design shows one couple portrait, not a photo per person. The cover
     * upload is the natural source; null lets the caller fall back.
     */
    private function tema10CouplePortrait(InvitationViewData $data): ?string
    {
        $candidates = array_merge(
            $data->backgrounds['cover'] ?? [],
            $data->photoGallery['cover'] ?? [],
        );

        foreach ($candidates as $url) {
            if (is_string($url) && trim($url) !== '') {
                return trim($url);
            }
        }

        return null;
    }

    private function heroDate(InvitationViewData $data): string
    {
        $event = $data->primaryEvent();
        if (! $event) {
            return $data->saveTheDate;
        }

        // No "LOKASI" placeholder: the venue prefix only appears when the
        // customer actually set a location.
        $place = $this->locationName($event);
        $date = $event->day.' '.$event->month.' '.$event->year;

        return $place !== '' ? strtoupper($place).' | '.$date : $date;
    }

    private function setTema10Guest(string $html, string $guestName): string
    {
        $inner = $this->rewriter->widgetInner($html, '685d9e4b');
        if ($inner === null) {
            return $html;
        }
        $escaped = $this->e($guestName);
        $inner = preg_replace('~(<span[^>]*id="to"[^>]*>).*?(</span>)~is', '$1'.$escaped.'$2', $inner, 1) ?? $inner;
        $inner = preg_replace('~<script\b[^>]*>.*?</script>~is', '', $inner, 1) ?? $inner;

        return $this->rewriter->replaceWidgetInner($html, '685d9e4b', $inner);
    }

    private function applyTema10Events(string $html, InvitationViewData $data): string
    {
        $primary = $data->events[0] ?? null;
        if ($primary) {
            $html = $this->rewriter->setCounter($html, '37c86b9e', (int) $primary->day);
            $html = $this->heading($html, '6b12f1a', strtoupper($primary->month.' '.$primary->year));
        }

        $slots = [
            ['title' => '239c94e7', 'datetime' => 'be00460', 'location_name' => '46f5f07', 'location' => '358bda72', 'map' => '6bd73b35'],
            ['title' => '43bc266f', 'datetime' => '627bffcb', 'location_name' => '5b7bcd3e', 'location' => '3531e18a', 'map' => '31c44d89'],
        ];

        foreach ($slots as $index => $slot) {
            $event = $data->events[$index] ?? null;
            if (! $event) {
                continue;
            }
            $html = $this->heading($html, $slot['title'], $event->title);
            $html = $this->rewriter->setTextWidgetLines($html, $slot['datetime'], [$this->longDate($event), $event->timeLabel]);
            // No "LOKASI ACARA" placeholder when the customer set no venue.
            $html = $this->heading($html, $slot['location_name'], $this->locationName($event));
            $location = trim((string) $event->address) !== '' ? $event->address : '';
            if (trim((string) $event->description) !== '') {
                $location .= ($location !== '' ? "\n\n" : '').$event->description;
            }
            $html = $this->rewriter->setTextWidget($html, $slot['location'], $location);
            $html = $this->rewriter->setLinkHref($html, $slot['map'], $event->mapsUrl);
        }

        return $html;
    }

    private function applyTema10Stories(string $html, InvitationViewData $data): string
    {
        $slots = [
            ['title' => '2c75eb80', 'description' => '56c01db3', 'year' => '1589dc79'],
            ['title' => '5efcf95e', 'description' => '211562e8', 'year' => '3bd7dbd2'],
            ['title' => '73ef0a6a', 'description' => '32cb9a94', 'year' => '38947b8d'],
        ];

        foreach ($slots as $index => $slot) {
            $story = $data->stories[$index] ?? null;
            if (! $story) {
                continue;
            }
            $html = $this->heading($html, $slot['title'], $story->title);
            $html = $this->rewriter->setTextWidget($html, $slot['description'], $story->description);
            $year = trim((string) $story->storyDate) !== '' ? $story->storyDate : $story->title;
            $html = $this->heading($html, $slot['year'], $year);
        }

        return $html;
    }

    private function applyTema10Gifts(string $html, InvitationViewData $data): string
    {
        $address = $this->giftAddress($data);
        $html = $this->rewriter->setTextWidgetLines($html, '72de714', [$address !== '' ? 'Alamat Pengiriman Kado: '.$address : '']);

        $options = [];
        foreach ($data->giftAccounts as $account) {
            if (trim($account->accountNumber) === '') {
                continue;
            }
            if (count($options) >= 4) {
                break;
            }
            $label = trim($account->label.' A/n '.$account->accountName);
            $options[] = ['label' => $label, 'value' => $account->accountNumber];
        }
        $html = $this->rewriter->setBankSelect($html, '4aa24557', $options);

        return $html;
    }

    private function applyTema10LiveStream(string $html, InvitationViewData $data): string
    {
        $url = $data->primaryEvent()?->liveStreamUrl;
        if ($url) {
            $html = $this->rewriter->setLinkHref($html, '3cb967e3', $url);
        }

        return $html;
    }

    protected function featureHiddenIds(): array
    {
        return [
            'story' => ['4dd0b33e'],
            'gallery' => ['7ca63adf'],
            'gift' => ['38b9ee2d'],
            'rsvp' => ['6cc4b5e7'],
            'countdown' => ['4ec64ab1'],
            'quote' => ['4134415a'],
            'live_stream' => ['227e4265', '3cb967e3'],
        ];
    }

    protected function backgroundIds(): array
    {
        return [
            'countdown' => '4ec64ab1',
        ];
    }

    /**
     * Cover, hero, couple and closing photos are CSS-only backgrounds.
     */
    protected function cssBackgroundIds(): array
    {
        return [
            'cover' => '4d5db52a',
            'cover_inner' => '23113b48',
            'groom' => '1096bd48',
            'gift' => '38b9ee2d',
            'closing' => '3442dd67',
        ];
    }

    protected function giftWidgetIds(): array
    {
        return ['button' => '4aa24557', 'panel' => '4aa24557'];
    }

    protected function removedWidgetIds(InvitationViewData $data): array
    {
        return ['4226643', 'bb34956'];
    }

    protected function emptyWidgetIds(InvitationViewData $data): array
    {
        $ids = [];
        [$first, $second] = $data->orderedPeople();
        foreach (['40820cec', '42636fa9', '494303db'] as $id) {
            if ($data->coupleLabel() === '') {
                $ids[] = $id;
            }
        }
        if (trim($data->guestName) === '') {
            $ids[] = '685d9e4b';
        }
        if (trim($data->quote) === '') {
            $ids[] = '6d7d7755';
        }
        if (trim($data->quoteSource) === '') {
            $ids[] = '7a00fce';
        }
        if (trim($data->invitationMessage) === '') {
            $ids[] = '20fff3f6';
        }
        if (! $data->musicUrl || ! ($data->features['music'] ?? false)) {
            $ids[] = '3addbc76';
        }
        if (trim($first->fullName) === '') {
            $ids[] = '62fcd688';
        }
        if (trim($second->fullName) === '') {
            $ids[] = 'b0fcfa9';
        }
        if ($this->personParentsEmpty($first)) {
            $ids[] = '74aff9de';
        }
        if ($this->personParentsEmpty($second)) {
            $ids[] = '25e8b148';
        }
        if (trim((string) $first->instagram) === '') {
            $ids[] = '6d0eff9f';
        }
        if (trim((string) $second->instagram) === '') {
            $ids[] = '65324532';
        }
        if (! $first->photo && $this->tema10CouplePortrait($data) === null) {
            $ids[] = 'd40c571';
        }

        $eventSlots = [
            ['title' => '239c94e7', 'datetime' => 'be00460', 'location_name' => '46f5f07', 'location' => '358bda72', 'map' => '6bd73b35'],
            ['title' => '43bc266f', 'datetime' => '627bffcb', 'location_name' => '5b7bcd3e', 'location' => '3531e18a', 'map' => '31c44d89'],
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
            if (trim((string) $event->address) === '' && trim((string) $event->description) === '') {
                $ids[] = $slot['location'];
            }
        }

        foreach ([['title' => '2c75eb80', 'description' => '56c01db3', 'year' => '1589dc79'], ['title' => '5efcf95e', 'description' => '211562e8', 'year' => '3bd7dbd2'], ['title' => '73ef0a6a', 'description' => '32cb9a94', 'year' => '38947b8d']] as $index => $slot) {
            $story = $data->stories[$index] ?? null;
            if (! $story) {
                $ids = array_merge($ids, array_values($slot));

                continue;
            }
            if (trim($story->description) === '') {
                $ids[] = $slot['description'];
            }
        }

        if ($data->giftAccounts === []) {
            $ids[] = '4aa24557';
        }
        if (trim((string) $data->giftAddress) === '') {
            $ids[] = '72de714';
        }
        if (! $data->primaryEvent()?->liveStreamUrl) {
            $ids[] = '227e4265';
            $ids[] = '3cb967e3';
        }
        if (! $data->primaryEvent()) {
            $ids[] = '71d751a6';
        }

        return array_values(array_unique($ids));
    }
}
