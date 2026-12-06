<?php

namespace App\Services\Invitation;

use App\Enums\InvitationStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TemplateSwitchService
{
    public function __construct(private readonly TemplateSnapshotService $snapshots) {}

    /**
     * The most expensive template an invitation may still move to.
     *
     * An active invitation has already been paid for, so its recorded price is
     * the package it bought: it may switch to any template priced the same or
     * lower. The price itself never drops on a switch, so the customer can
     * always return to the package they paid for. Unpaid invitations reprice
     * with the new template and therefore have no ceiling.
     */
    public function paidCeiling(Invitation $invitation): ?int
    {
        return $invitation->status === InvitationStatus::Active
            ? (int) $invitation->price
            : null;
    }

    /** Whether the customer may move this invitation to that template. */
    public function canSwitchTo(Invitation $invitation, Template $template): bool
    {
        if (! $template->isActive() || ! $this->isSwitchableStatus($invitation->status)) {
            return false;
        }

        if ((int) $template->id === (int) $invitation->template_id) {
            return false;
        }

        $ceiling = $this->paidCeiling($invitation);

        return $ceiling === null || (int) $template->price <= $ceiling;
    }

    /**
     * Replace an invitation's frozen template with a new snapshot. Invitation
     * content, slug, publication state and payment history are never touched.
     */
    public function switch(Invitation $invitation, Template $template, ?User $actor = null): Invitation
    {
        if (! $template->isActive()) {
            throw ValidationException::withMessages([
                'template' => 'Template ini tidak tersedia.',
            ]);
        }

        if (! $this->isSwitchableStatus($invitation->status)) {
            throw ValidationException::withMessages([
                'template' => 'Template tidak dapat diganti pada status undangan ini.',
            ]);
        }

        if ((int) $invitation->template_id === (int) $template->id) {
            return $invitation;
        }

        $previousName = (string) $invitation->template_name;
        $previousVersion = (string) $invitation->template_version;
        $snapshot = $this->snapshots->make($template);

        DB::transaction(function () use ($invitation, $template, $snapshot, $actor): void {
            // Lock the row so a concurrent webhook cannot activate the
            // invitation between the price check and the template write.
            $locked = Invitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if (! $this->isSwitchableStatus($locked->status)) {
                throw ValidationException::withMessages([
                    'template' => 'Template tidak dapat diganti pada status undangan ini.',
                ]);
            }

            $ceiling = $this->paidCeiling($locked);

            if ($ceiling !== null && (int) $template->price > $ceiling) {
                throw ValidationException::withMessages([
                    'template' => 'Template '.$template->name.' lebih mahal dari paket yang sudah Anda bayar. '
                        .'Pilih template dengan harga sama atau lebih murah, atau hubungi admin untuk upgrade.',
                ]);
            }

            $isPaid = $locked->status === InvitationStatus::Active;

            $update = [
                'template_id' => $template->id,
                'template_name' => $template->name,
                'template_version' => $template->version,
                'template_path' => $template->template_path,
                'template_snapshot' => $snapshot,
            ];

            // An active invitation keeps the price it was bought at; that is
            // the ceiling which still allows switching back later. Only unpaid
            // invitations take the new template's price.
            if (! $isPaid) {
                $update['price'] = $template->price;
            }

            $locked->update($update);

            if (! $isPaid) {
                $this->cancelStaleOrders($locked, $actor);
            }
        });

        if ($actor !== null) {
            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'invitation.template_switched',
                'subject_type' => 'invitation',
                'subject_id' => $invitation->id,
                'description' => 'Customer mengganti template undangan '.$invitation->slug
                    .' dari '.($previousName !== '' ? $previousName : 'template sebelumnya')
                    .($previousVersion !== '' ? ' v'.$previousVersion : '')
                    .' menjadi '.$template->name.' v'.$template->version,
                'ip_address' => request()->ip(),
            ]);
        }

        return $invitation->refresh();
    }

    private function isSwitchableStatus(?InvitationStatus $status): bool
    {
        return in_array($status, [
            InvitationStatus::Draft,
            InvitationStatus::Preview,
            InvitationStatus::PendingPayment,
            InvitationStatus::Active,
        ], true);
    }

    /**
     * A pending order was created for the previous price. When the new
     * template costs something else, that order must never be paid (or used
     * to activate at the old amount), so it is cancelled locally. The
     * verification service refuses a late settlement for such an order.
     * An order that already bills the current price stays usable.
     */
    private function cancelStaleOrders(Invitation $invitation, ?User $actor): void
    {
        $price = (int) $invitation->price;
        $cancelled = 0;

        $pending = $invitation->transactions()
            ->where('transaction_status', PaymentStatus::Pending->value)
            ->get();

        foreach ($pending as $transaction) {
            if ($this->orderBillsPrice($transaction, $price)) {
                continue;
            }

            $response = is_array($transaction->midtrans_response)
                ? $transaction->midtrans_response
                : [];

            $transaction->update([
                'transaction_status' => PaymentStatus::Cancel,
                'midtrans_response' => array_replace_recursive($response, [
                    'cancelled_for_template_change' => true,
                    'cancelled_at' => now()->toIso8601String(),
                ]),
            ]);

            $cancelled++;
        }

        if ($cancelled === 0 || $actor === null) {
            return;
        }

        ActivityLog::create([
            'user_id' => $actor->id,
            'action' => 'payment.cancelled_for_template_switch',
            'subject_type' => 'invitation',
            'subject_id' => $invitation->id,
            'description' => 'Template undangan '.$invitation->slug
                .' diganti; '.$cancelled.' order lama dengan harga berbeda dibatalkan.',
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Compare against the amount the order was created for, before any voucher
     * discount, so a voucher order is not mistaken for a stale one.
     */
    private function orderBillsPrice(Transaction $transaction, int $price): bool
    {
        $amount = $transaction->original_amount !== null
            ? (string) $transaction->original_amount
            : (string) $transaction->gross_amount;

        return bccomp($amount, (string) $price, 2) === 0;
    }
}
