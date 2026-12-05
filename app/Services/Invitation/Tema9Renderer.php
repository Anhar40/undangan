<?php

namespace App\Services\Invitation;

use App\Data\GalleryViewData;
use App\Data\GiftAccountViewData;
use App\Data\InvitationViewData;

class Tema9Renderer extends AbstractTemplateRenderer
{
    protected function key(): string
    {
        return 'tema9';
    }

    protected function apply(string $html, InvitationViewData $data): string
    {
        $label = $data->coupleLabel();
        foreach (['3cce721', '11cf6571'] as $id) {
            $html = $this->heading($html, $id, $label);
        }

        // Story section repeats each partner's short name above their photo.
        [$storyFirst, $storySecond] = $data->orderedPeople();
        $html = $this->heading($html, '6455868e', $this->initial($storyFirst));
        $html = $this->heading($html, '2230d285', $this->initial($storySecond));
        $html = $this->heading($html, '4678f942', $storyFirst->displayName());
        $html = $this->heading($html, '44dcbb79', $storySecond->displayName());
        $html = $this->heading($html, '414192dc', 'The Wedding Of');
        $html = $this->heading($html, '6751699b', 'The Wedding Of');
        $html = $this->heading($html, 'cde42cd', 'Dear');
        $html = $this->heading($html, '24e8fd52', $data->guestName);
        $html = $this->heading($html, '19b6b201', $data->invitationMessage);

        $primary = $data->primaryEvent();
        if ($primary) {
            $html = $this->rewriter->setLinkHref($html, '7616681d', $this->googleCalendarUrl($data));
        }

        // The first pair in the markup (photo 6140a2e4, names 5f3432fe,
        // parents 2c1fd0e8, instagram 3fbaf837) must receive the first ordered
        // person so names, parents, social links and photos stay on the same
        // card. The helper keys are legacy visual-slot names, not genders.
        if ($data->sample) {
            // Demo pages keep the template's own portraits in place, so the
            // slots follow the template's native gender order (male card
            // first) instead of the app's female-first default.
            $coupleIds = [
                'bride_names' => ['362514a4'],
                'groom_names' => ['5f3432fe'],
                'bride_parents' => ['285eadaf'],
                'groom_parents' => ['2c1fd0e8'],
                'bride_instagram' => ['1bb62dc2'],
                'groom_instagram' => ['3fbaf837'],
            ];
        } else {
            $coupleIds = [
                'bride_names' => ['5f3432fe'],
                'groom_names' => ['362514a4'],
                'bride_parents' => ['2c1fd0e8'],
                'groom_parents' => ['285eadaf'],
                'bride_instagram' => ['3fbaf837'],
                'groom_instagram' => ['1bb62dc2'],
            ];
        }
        $html = $this->applyCouple($html, $data, $coupleIds, false);

        if (! $data->sample) {
            [$first, $second] = $data->orderedPeople();
            $firstRole = $data->coupleOrder()->isMaleFirst() ? 'groom' : 'bride';
            $secondRole = $firstRole === 'groom' ? 'bride' : 'groom';
            $html = $this->rewriter->setImageSource($html, '6140a2e4', $first->photo, $data->photoPosition($firstRole), $firstRole, null);
            $html = $this->rewriter->setImageSource($html, '5613fe21', $second->photo, $data->photoPosition($secondRole), $secondRole, null);
        }

        $html = $this->applyTema9Events($html, $data);
        $html = $this->applyTema9Stories($html, $data);
        $html = $this->applyGallery($html, $data, '6e9c0569');
        $html = $this->applyTema9Gifts($html, $data);
        $html = $this->applyTema9ClosingPhoto($html, $data);

        $html = $this->heading($html, 'ce05196', 'Quotes');
        $html = $this->applyTema9Quote($html, $data);

        return $this->applyCountdown($html, $data, '~(wpkoi-elements-countdown-items" data-date=")[^"]*(")~i');
    }

    /**
     * The quote section has one heading for the verse and no separate widget
     * for its source, so the customer's source line is appended inside the
     * same heading. The section keeps the template's typography and layout;
     * only the text differs.
     */
    private function applyTema9Quote(string $html, InvitationViewData $data): string
    {
        $quote = trim((string) $data->quote);
        $source = trim((string) $data->quoteSource);

        if ($source === '') {
            return $this->heading($html, 'df68f2a', $quote);
        }

        $content = $quote === ''
            ? $this->e($source)
            : $this->e($quote).'<br>'.$this->e($source);

        return $this->richHeading($html, 'df68f2a', $content);
    }

    /**
     * Event and closing photos use the customer's supporting photos first and
     * the gallery grid as a fallback, never the template's sample couple.
     *
     * @return array<int, string>
     */
    private function tema9SupportingPhotos(InvitationViewData $data): array
    {
        $photos = array_values(array_filter(array_map(
            static fn ($path): string => is_string($path) ? trim($path) : '',
            $data->supportingPhotos,
        )));

        if ($photos !== []) {
            return $photos;
        }

        return array_values(array_filter(array_map(
            static fn (GalleryViewData $photo): string => trim($photo->url),
            $data->galleries,
        )));
    }

    private function applyTema9ClosingPhoto(string $html, InvitationViewData $data): string
    {
        if ($data->sample) {
            return $html;
        }

        $photos = array_values(array_filter(array_map(
            static fn ($path): string => is_string($path) ? trim($path) : '',
            $data->backgrounds['closing'] ?? $data->backgrounds['cover'] ?? [],
        )));

        if ($photos === []) {
            $photos = $this->tema9SupportingPhotos($data);
        }

        if ($photos === []) {
            return $html;
        }

        return $this->rewriter->setImageSource(
            $html,
            '4d1c4a6e',
            $photos[0],
            $data->photoPosition('backgrounds', 'closing'),
            'backgrounds',
            'closing',
        );
    }

    private function applyTema9Events(string $html, InvitationViewData $data): string
    {
        $slots = [
            ['title' => '2b8d0ce8', 'list' => '128fd993', 'map' => '20a70627', 'photo' => '39143844'],
            ['title' => '3b7642d9', 'list' => '7c279e84', 'map' => '9ca6c08', 'photo' => '1e17a79a'],
        ];

        $photos = $this->tema9SupportingPhotos($data);

        foreach ($slots as $index => $slot) {
            $event = $data->events[$index] ?? null;
            if (! $event) {
                continue;
            }
            $html = $this->heading($html, $slot['title'], $event->title);
            $dateText = ucfirst($event->dayName).', '.$event->day.' '.$event->month.' '.$event->year;
            $timeText = trim($event->timeLabel);
            $loc = trim($event->locationLabel);
            $html = $this->rewriter->setIconListItems($html, $slot['list'], [$dateText, $timeText, $loc]);
            // Keep the template's sample Google Maps URL out of the output when
            // the customer has not filled a map link; the widget itself is
            // hidden by emptyWidgetIds().
            $html = $this->rewriter->setLinkHref($html, $slot['map'], $event->mapsUrl ?: '#');

            if (! $data->sample && isset($photos[$index])) {
                $html = $this->rewriter->setImageSource(
                    $html,
                    $slot['photo'],
                    $photos[$index],
                    $data->photoPosition('supporting', $index),
                    'supporting',
                    $index,
                );
            }
        }

        return $html;
    }

    private function applyTema9Stories(string $html, InvitationViewData $data): string
    {
        $slots = [
            ['id' => '3f2ecb11'],
            ['id' => '2891c2db'],
            ['id' => '6c364184'],
        ];

        foreach ($slots as $index => $slot) {
            $story = $data->stories[$index] ?? null;
            if (! $story) {
                continue;
            }
            $html = $this->rewriter->setIconBoxContent($html, $slot['id'], $story->title, $story->description);
        }

        return $html;
    }

    private function applyTema9Gifts(string $html, InvitationViewData $data): string
    {
        $slots = [
            ['copy' => '12c51a1b', 'name' => '16dfaeb', 'image' => '3aa8ce81'],
            ['copy' => '1ab6fced', 'name' => '484b590e', 'image' => '129b7b73'],
            ['copy' => '32f351a', 'name' => '195b249', 'image' => '63a9021'],
        ];

        $accounts = array_values(array_filter(
            $data->giftAccounts,
            static fn (GiftAccountViewData $account): bool => trim($account->accountNumber) !== '',
        ));

        foreach ($slots as $index => $slot) {
            $account = $accounts[$index] ?? null;
            if (! $account) {
                foreach ($slot as $id) {
                    $html = $this->rewriter->setElementAttributeByDataId($html, $id, 'style', 'display:none');
                }

                continue;
            }
            $display = $account->accountNumber !== '' ? $account->accountNumber : $account->label;
            $html = $this->rewriter->setCopyText($html, $slot['copy'], $account->accountNumber !== '' ? $account->accountNumber : $account->label, $display);
            // The bank logo is the template's own artwork and has no customer
            // slot, so a real invitation prints the account label (bank or
            // e-wallet name) above the account holder instead.
            $nameLine = $account->accountName !== '' ? 'A/n '.$account->accountName : $account->label;
            $label = trim($account->label);

            if (! $data->sample && $label !== '' && $account->accountName !== '') {
                $html = $this->richHeading(
                    $html,
                    $slot['name'],
                    $this->e($label).'<br>'.$this->e($nameLine),
                );
            } else {
                $html = $this->heading($html, $slot['name'], $nameLine);
            }
            if ($account->qrUrl) {
                $html = $this->rewriter->setImageSource($html, $slot['image'], $account->qrUrl);
            } else {
                $html = $this->rewriter->setElementAttributeByDataId($html, $slot['image'], 'style', 'display:none');
            }
        }

        $address = trim((string) $data->giftAddress);
        if ($address !== '') {
            $html = $this->rewriter->setCopyText($html, '7acf5fb0', $address, $address);
        } else {
            $html = $this->rewriter->setElementAttributeByDataId($html, '7acf5fb0', 'style', 'display:none');
        }

        // "Konfirmasi Amplop" opens the couple's WhatsApp chat. Without a
        // configured number the template's sample number must not be shown.
        $contactUrl = is_array($data->whatsapp) ? trim((string) ($data->whatsapp['url'] ?? '')) : '';
        if ($contactUrl !== '') {
            $html = $this->rewriter->setLinkHref($html, '2c9663b0', $contactUrl);
        } else {
            $html = $this->rewriter->setElementAttributeByDataId($html, '2c9663b0', 'style', 'display:none');
        }

        return $html;
    }

    protected function featureHiddenIds(): array
    {
        return [
            'story' => ['194ddf4e'],
            'gallery' => ['c11cdd2'],
            'gift' => ['7840b419'],
            'rsvp' => ['67d8a79b'],
            'countdown' => ['2d31cd51'],
            'quote' => ['5c16bc65'],
        ];
    }

    protected function backgroundIds(): array
    {
        return [];
    }

    /**
     * Only the cover containers carry a photo in the template's own
     * stylesheet. The event cards (504dd498 / 59017939) paint a decorative
     * paper texture there; their photos live in the image widgets handled by
     * applyTema9Events(), so overriding those backgrounds would replace the
     * card texture with a full-bleed photo and make the text unreadable.
     */
    protected function cssBackgroundIds(): array
    {
        return [
            'cover' => '118cf119',
            'cover_inner' => '1169709a',
        ];
    }

    protected function giftWidgetIds(): array
    {
        return ['button' => '12c51a1b', 'panel' => '7840b419'];
    }

    protected function removedWidgetIds(InvitationViewData $data): array
    {
        return [];
    }

    protected function emptyWidgetIds(InvitationViewData $data): array
    {
        $ids = [];
        [$first, $second] = $data->orderedPeople();
        // Slot ids follow the same pairing as apply(): the demo page keeps the
        // template's native male-first cards, real invitations follow the
        // chosen couple order.
        $firstCard = $data->sample ? '362514a4' : '5f3432fe';
        $secondCard = $data->sample ? '5f3432fe' : '362514a4';
        $firstParents = $data->sample ? '285eadaf' : '2c1fd0e8';
        $secondParents = $data->sample ? '2c1fd0e8' : '285eadaf';
        $firstInstagram = $data->sample ? '1bb62dc2' : '3fbaf837';
        $secondInstagram = $data->sample ? '3fbaf837' : '1bb62dc2';
        if ($data->coupleLabel() === '') {
            $ids[] = '3cce721';
            $ids[] = '11cf6571';
        }
        if (trim($data->guestName) === '') {
            $ids[] = '24e8fd52';
            // The "Dear" label sits directly above the guest name; with no
            // guest name it would read as a dangling placeholder.
            $ids[] = 'cde42cd';
        }
        if (trim($data->invitationMessage) === '') {
            $ids[] = '19b6b201';
        }
        if (trim((string) $data->quote) === '' && trim((string) $data->quoteSource) === '') {
            $ids[] = 'df68f2a';
            $ids[] = 'ce05196';
        }
        if (! $data->musicUrl || ! ($data->features['music'] ?? false)) {
            $ids[] = '20786329';
        }
        if (trim($first->fullName) === '') {
            $ids[] = $firstCard;
            $ids[] = '4678f942';
            $ids[] = '6455868e';
        }
        if (trim($second->fullName) === '') {
            $ids[] = $secondCard;
            $ids[] = '44dcbb79';
            $ids[] = '2230d285';
        }
        if ($this->personParentsEmpty($first)) {
            $ids[] = $firstParents;
        }
        if ($this->personParentsEmpty($second)) {
            $ids[] = $secondParents;
        }
        if (! $first->photo) {
            $ids[] = '6140a2e4';
        }
        if (! $second->photo) {
            $ids[] = '5613fe21';
        }
        if (! $first->instagram) {
            $ids[] = $firstInstagram;
        }
        if (! $second->instagram) {
            $ids[] = $secondInstagram;
        }

        $eventSlots = [
            ['title' => '2b8d0ce8', 'list' => '128fd993', 'map' => '20a70627', 'photo' => '39143844'],
            ['title' => '3b7642d9', 'list' => '7c279e84', 'map' => '9ca6c08', 'photo' => '1e17a79a'],
        ];
        $eventPhotos = $this->tema9SupportingPhotos($data);
        foreach ($eventSlots as $index => $slot) {
            $event = $data->events[$index] ?? null;
            if (! $event) {
                $ids = array_merge($ids, array_values($slot));

                continue;
            }
            if (! $event->mapsUrl) {
                $ids[] = $slot['map'];
            }
            if (! isset($eventPhotos[$index])) {
                $ids[] = $slot['photo'];
            }
        }

        if ($this->tema9SupportingPhotos($data) === [] && ($data->backgrounds['closing'] ?? []) === []) {
            $ids[] = '4d1c4a6e';
        }

        foreach (['3f2ecb11', '2891c2db', '6c364184'] as $index => $id) {
            if (! isset($data->stories[$index])) {
                $ids[] = $id;
            }
        }

        if ($data->giftAccounts === [] && trim((string) $data->giftAddress) === '') {
            // section hidden by featureHiddenIds
        }

        return array_values(array_unique($ids));
    }
}
