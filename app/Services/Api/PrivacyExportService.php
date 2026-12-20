<?php
namespace App\Services\Api;

use App\Models\AssignmentSubmission;
use App\Models\ClinicAppointment;
use App\Models\DigitalLicense;
use App\Models\Lead;
use App\Models\Order;
use App\Models\PropertyViewingRequest;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Support\Facades\Schema;

/**
 * Customer data export (v7, privacy): everything tied to the logged-in
 * user by user_id (plus leads matching their own account email). Secrets
 * are never included: no password/token hashes, no license keys, no
 * internal notes, no other customers' rows.
 */
class PrivacyExportService
{
    /** @return array<string,mixed> */
    public static function export(User $user): array
    {
        $data = [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                'phone' => $user->phone, 'created_at' => $user->created_at?->toIso8601String(),
            ],
            'orders' => Order::withoutGlobalScopes()->where('user_id', $user->id)
                ->with('items')->latest('id')->get()->map(fn (Order $o) => [
                    'number' => $o->number, 'status' => $o->status, 'total' => (int) $o->total,
                    'paid_amount' => (int) $o->paid_amount, 'created_at' => $o->created_at?->toIso8601String(),
                    'items' => $o->items->map(fn ($i) => [
                        'title' => $i->title, 'price' => (int) $i->price, 'quantity' => (int) $i->quantity,
                    ])->all(),
                ])->all(),
        ];
        if (Schema::hasTable('user_subscriptions')) {
            $data['subscriptions'] = UserSubscription::withoutGlobalScopes()
                ->where('user_id', $user->id)->with('plan')->get()->map(fn ($s) => [
                    'plan' => $s->plan?->name, 'status' => $s->status,
                    'current_period_end' => $s->current_period_end?->toIso8601String(),
                ])->all();
        }
        if (Schema::hasTable('digital_licenses')) {
            $data['licenses'] = DigitalLicense::withoutGlobalScopes()
                ->where('user_id', $user->id)->get()->map(fn ($l) => [
                    'key_prefix' => $l->key_prefix, 'status' => $l->status,
                    'activations_count' => (int) $l->activations_count,
                    'expires_at' => $l->expires_at?->toIso8601String(),
                ])->all();
        }
        if (Schema::hasTable('clinic_appointments')) {
            $data['clinic_appointments'] = ClinicAppointment::withoutGlobalScopes()
                ->where('user_id', $user->id)->get()->map(fn ($a) => [
                    'doctor_id' => $a->doctor_id, 'status' => $a->status,
                    'starts_at' => $a->starts_at?->toIso8601String(),
                ])->all();
        }
        if (Schema::hasTable('assignment_submissions')) {
            $data['assignment_submissions'] = AssignmentSubmission::withoutGlobalScopes()
                ->where('user_id', $user->id)->get()->map(fn ($s) => [
                    'assignment_id' => $s->assignment_id, 'status' => $s->status,
                    'score' => $s->score, 'submitted_at' => $s->submitted_at?->toIso8601String(),
                ])->all();
        }
        if (Schema::hasTable('property_viewing_requests')) {
            $data['property_viewings'] = PropertyViewingRequest::withoutGlobalScopes()
                ->where('user_id', $user->id)->get()->map(fn ($v) => [
                    'property_id' => $v->property_id, 'status' => $v->status,
                    'preferred_at' => $v->preferred_at?->toIso8601String(),
                ])->all();
        }
        if (Schema::hasTable('leads') && $user->email) {
            $data['leads'] = Lead::withoutGlobalScopes()->where('email', $user->email)
                ->get()->map(fn (Lead $l) => [
                    'source' => $l->source, 'subject' => $l->subject,
                    'created_at' => $l->created_at?->toIso8601String(),
                ])->all();
        }
        if (Schema::hasTable('wallet_transactions')) {
            $data['wallet'] = [
                'balance' => $user->walletBalance(),
                'transactions' => $user->walletTransactions()->get()
                    ->map(fn ($t) => ['amount' => (int) ($t->amount ?? 0),
                        'created_at' => $t->created_at?->toIso8601String()])->all(),
            ];
        }
        return $data;
    }
}
