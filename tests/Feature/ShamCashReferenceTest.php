<?php

namespace Tests\Feature;

use App\Models\OrderNotification;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class ShamCashReferenceTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_first_submission_and_correction_reject_stale_tabs_without_side_effects(): void
    {
        $customer = $this->auditUser();
        $order = $this->auditShamCashOrder($customer);
        $url = "/api/my-orders/{$order->id}/sham-cash/reference";
        $this->asUser($customer);
        $first = ['transfer_reference' => 'op-100', 'expected_transfer_reference' => null];
        $this->postJson($url, $first)->assertOk()->assertJsonPath('transfer_reference', 'OP-100')
            ->assertJsonPath('verification_status', 'awaiting_verification');
        $this->postJson($url, $first)->assertConflict();
        $this->postJson($url, ['transfer_reference' => 'STALE', 'expected_transfer_reference' => null])->assertConflict();
        $this->assertSame('OP-100', $order->payment->fresh()->transfer_reference);
        $this->assertSame(1, OrderNotification::where('type', 'transfer_submitted')->count());
        $correction = ['transfer_reference' => 'op-200', 'expected_transfer_reference' => 'op-100'];
        $this->postJson($url, $correction)->assertOk()->assertJsonPath('transfer_reference', 'OP-200');
        $before = $order->payment->fresh()->getAttributes();
        $this->postJson($url, ['transfer_reference' => 'op-300'] + $correction, ['X-Locale' => 'ar'])
            ->assertConflict()->assertJsonPath('message', trans('payment.sham_cash_reference_conflict', [], 'ar'));
        $this->assertSame($before, $order->payment->fresh()->getAttributes());
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(2, OrderNotification::where('type', 'transfer_submitted')->count());
        $this->assertDatabaseEmpty('invoices');
    }

    public function test_omission_keeps_legacy_corrections_and_duplicate_rules(): void
    {
        $customer = $this->auditUser();
        $order = $this->auditShamCashOrder($customer);
        $other = $this->auditShamCashOrder($customer, 'IN-USE');
        $url = "/api/my-orders/{$order->id}/sham-cash/reference";
        $this->asUser($customer);
        foreach (['LEGACY', 'CORRECTED', 'CORRECTED'] as $value) {
            $this->postJson($url, ['transfer_reference' => $value])->assertOk()->assertJsonPath('transfer_reference', $value);
        }
        $this->postJson($url, ['transfer_reference' => 'NEW', 'expected_transfer_reference' => ['bad']])
            ->assertUnprocessable()->assertJsonValidationErrors('expected_transfer_reference');
        $this->postJson($url, ['transfer_reference' => 'in-use', 'expected_transfer_reference' => 'CORRECTED'])
            ->assertUnprocessable()->assertJsonValidationErrors('transfer_reference');
        $this->assertSame('CORRECTED', $order->payment->fresh()->transfer_reference);
        $this->assertSame('IN-USE', $other->payment->fresh()->transfer_reference);
        $this->assertSame(2, OrderNotification::where('type', 'transfer_submitted')->count());
    }

    public function test_review_and_confirmation_close_corrections_even_when_reference_still_matches(): void
    {
        $customer = $this->auditUser();
        $staff = $this->auditAdmin(['confirm payment']);
        $order = $this->auditShamCashOrder($customer, 'CHECK-1');
        $url = "/api/my-orders/{$order->id}/sham-cash";
        $confirm = "/api/payments/{$order->payment->id}/confirm";
        $match = ['transfer_reference' => 'CHECK-1', 'amount' => '110.00', 'currency_code' => 'USD'];
        $edit = ['transfer_reference' => 'CHANGE', 'expected_transfer_reference' => 'CHECK-1'];
        $this->asUser($staff)->patchJson($confirm, ['amount' => '100.00'] + $match)->assertUnprocessable();
        $this->asUser($customer)->postJson($url.'/reference', $edit)->assertConflict();
        $this->postJson($url.'/reference', ['transfer_reference' => 'CHANGE'])->assertUnprocessable();
        $this->getJson($url)->assertJsonPath('verification_status', 'underpaid')
            ->assertJsonPath('transfer_reference', 'CHECK-1')->assertJsonPath('invoice', null);
        $this->assertDatabaseEmpty('invoices');
        $invoice = $this->asUser($staff)->patchJson($confirm, $match)->assertOk()->json('invoice.id');
        $this->asUser($customer)->postJson($url.'/reference', $edit)->assertConflict();
        $this->postJson($url.'/reference', ['transfer_reference' => 'CHANGE'])->assertUnprocessable();
        $this->getJson($url)->assertJsonPath('verification_status', 'paid')
            ->assertJsonPath('transfer_reference', 'CHECK-1')->assertJsonPath('invoice.id', $invoice);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertSame(1, OrderNotification::where('type', 'payment_confirmed')->count());
        $this->assertSame(0, OrderNotification::where('type', 'transfer_submitted')->count());
    }

    public function test_conflict_check_does_not_disclose_another_customer_or_store_payment(): void
    {
        $customer = $this->auditUser();
        $order = $this->auditShamCashOrder($customer, 'PRIVATE');
        $store = Store::create(['name' => 'Another store', 'slug' => 'another']);
        $store->branches()->create(['name' => 'Main', 'slug' => 'main']);
        $url = "/api/my-orders/{$order->id}/sham-cash/reference";
        foreach (['PRIVATE', null] as $expected) {
            $edit = ['transfer_reference' => 'CHANGED', 'expected_transfer_reference' => $expected];
            $this->asUser($this->auditUser())->postJson($url, $edit)->assertNotFound();
            $this->asUser($customer)->postJson($url, $edit, ['X-Store' => 'another'])->assertNotFound();
        }
        $this->assertSame('PRIVATE', $order->payment->fresh()->transfer_reference);
        $this->assertDatabaseEmpty('order_notifications');
    }
}
