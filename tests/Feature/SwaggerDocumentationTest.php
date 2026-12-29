<?php

namespace Tests\Feature;

use Tests\TestCase;

class SwaggerDocumentationTest extends TestCase
{
    public function test_swagger_documents_required_registration_phone_and_both_login_methods(): void
    {
        config(['l5-swagger.defaults.generate_always' => false]);
        $paths = $this->getJson('/docs/api-docs.json')->assertOk()->json('paths');
        $registration = $paths['/api/reg']['post']['requestBody']['content']['application/json']['schema'];
        $this->assertContains('phone', $registration['required']);

        $login = $paths['/api/login']['post']['requestBody']['content']['application/json'];
        $this->assertSame(['password'], $login['schema']['required']);
        $this->assertSame([['email'], ['phone']], array_column($login['schema']['oneOf'], 'required'));
        $this->assertArrayHasKey('email', $login['examples']['email']['value']);
        $this->assertArrayHasKey('phone', $login['examples']['phone']['value']);
    }

    public function test_swagger_serves_the_payment_workflow(): void
    {
        config(['l5-swagger.defaults.generate_always' => false]);

        $this->get('/api/doc')
            ->assertOk()
            ->assertSee('SwaggerUIBundle', false)
            ->assertSee('ShamCashCurrencyButtons', false)
            ->assertSee('id="branch-slug"', false)
            ->assertSee('/docs/api-docs.json', false);

        $spec = $this->getJson('/docs/api-docs.json')->assertOk()->json();
        $this->assertSame('http', $spec['components']['securitySchemes']['Bearer']['type']);
        $this->assertSame('boolean', $spec['components']['schemas']['PaymentMethod']['properties']['is_active']['type']);
        $this->assertSame(['USD', 'SYP'], $spec['components']['schemas']['PaymentMethod']['properties']['supported_currencies']['example']);

        $paths = $spec['paths'];
        $verifyEmail = $paths['/api/email/verify']['post'];
        $this->assertSame('verifyCustomerEmail', $verifyEmail['operationId']);
        $code = $verifyEmail['requestBody']['content']['application/json']['schema']['properties']['code'];
        $this->assertSame(12, $code['minLength']);
        $this->assertSame(12, $code['maxLength']);
        $this->assertMatchesRegularExpression('/'.$code['pattern'].'/', $code['example']);
        $this->assertDoesNotMatchRegularExpression('/'.$code['pattern'].'/', '012345');
        $this->assertSame('resendCustomerEmailCode', $paths['/api/email/resend']['post']['operationId']);
        $this->assertSame('listOrderNotifications', $paths['/api/notifications']['get']['operationId']);
        $this->assertSame('readOrderNotification', $paths['/api/notifications/{id}/read']['patch']['operationId']);
        $this->assertSame('readAllOrderNotifications', $paths['/api/notifications/read-all']['patch']['operationId']);
        $this->assertSame('quoteCheckout', $paths['/api/checkout/quote']['get']['operationId']);
        $address = collect($paths['/api/checkout/quote']['get']['parameters'])->firstWhere('name', 'address_id');
        $this->assertFalse($address['required']);
        $quote = $spec['components']['schemas']['ReviewedUserSaleOrdersQuote']['properties'];
        $this->assertSame('string', $quote['address_token']['type']);
        $this->assertSame('object', $quote['reviewed_address']['type']);
        foreach (['/api/saleOrder', '/api/sham-cash/checkout'] as $endpoint) {
            $schema = $paths[$endpoint]['post']['requestBody']['content']['application/json']['schema'];
            $this->assertSame('string', $schema['properties']['expected_address_token']['type']);
            $this->assertNotContains('expected_address_token', $schema['required']);
        }
        $this->assertSame('updateOrderShipment', $paths['/api/saleOrder/{id}/shipment']['patch']['operationId']);
        $this->assertSame('requestOrderReturn', $paths['/api/my-orders/{id}/returns']['post']['operationId']);
        $this->assertSame('updateOrderReturn', $paths['/api/saleOrder/{id}/returns/{returnId}']['patch']['operationId']);
        $list = $paths['/api/paymeth']['get']['responses']['200']['content']['application/json']['schema'];
        $this->assertSame('#/components/schemas/PaymentMethod', $list['items']['$ref']);
        $checkout = $paths['/api/saleOrder']['post']['requestBody']['content']['application/json']['schema'];
        $this->assertSame('integer', $checkout['properties']['payment_method_id']['type']);
        $this->assertNotContains('Sham-Cash', $paths['/api/saleOrder']['post']['tags']);

        $shamCashCheckout = $paths['/api/sham-cash/checkout']['post'];
        $currencyHeader = collect($shamCashCheckout['parameters'])->firstWhere('name', 'X-Currency');
        $this->assertSame(['USD', 'SYP'], $currencyHeader['schema']['enum']);
        $this->assertTrue($currencyHeader['schema']['x-sham-cash-currency-buttons']);
        $this->assertContains('Sham-Cash', $paths['/api/sham-cash/currencies']['get']['tags']);

        $records = $paths['/api/payments']['get'];
        $this->assertContains('filter[currency_code]', array_column($records['parameters'], 'name'));
        $recordDetails = $paths['/api/payments/{id}']['get']['responses']['200']['content']['application/json']['schema'];
        $this->assertSame('#/components/schemas/AdminPaymentRecord', $recordDetails['$ref']);
        $underpayment = $spec['components']['schemas']['ShamCashUnderpayment']['properties'];
        $this->assertArrayHasKey('required_amount', $underpayment);
        $this->assertArrayHasKey('shortfall', $underpayment);
        $review = $spec['components']['schemas']['ShamCashTransferReview']['properties'];
        $this->assertSame(['underpaid', 'overpaid', 'currency_mismatch', 'matched'], $review['reason']['enum']);

        $confirm = $paths['/api/payments/{id}/confirm']['patch'];
        $this->assertArrayHasKey('403', $confirm['responses']);
        $this->assertArrayHasKey('422', $confirm['responses']);

        $upload = $paths['/api/admin/payment-methods/sham-cash/qr']['post']['requestBody']['content'];
        $this->assertSame('binary', $upload['multipart/form-data']['schema']['properties']['qr_image']['format']);
        $this->assertArrayHasKey('get', $paths['/api/my-orders/{order}/sham-cash']);
        $submit = $paths['/api/my-orders/{order}/sham-cash/reference']['post'];
        $this->assertSame('submitShamCashReference', $submit['operationId']);
        $this->assertContains('Sham-Cash', $submit['tags']);
        $reference = $submit['requestBody']['content']['application/json']['schema'];
        $this->assertSame(['transfer_reference'], $reference['required']);
        $this->assertTrue($reference['properties']['expected_transfer_reference']['nullable']);
        $this->assertArrayHasKey(409, $submit['responses']);
        $approval = $confirm['requestBody']['content']['application/json'];
        $this->assertSame(['amount', 'currency_code'], $approval['schema']['required']);
        $this->assertArrayHasKey('transfer_reference', $approval['examples']['sham_cash']['value']);
        $this->assertArrayNotHasKey('transfer_reference', $approval['examples']['cash']['value']);
        $this->assertSame('createStoreBranch', $paths['/api/admin/stores/{store}/branches']['post']['operationId']);
        $staff = $paths['/api/admin/stores/{store}/staff']['post'];
        $this->assertSame('createStoreStaff', $staff['operationId']);
        $this->assertSame(['branch_manager', 'branch_accountant', 'store_staff'],
            $staff['requestBody']['content']['application/json']['schema']['properties']['role']['enum']);
        $this->assertSame('listBranchInvoices', $paths['/api/Admininvoices']['get']['operationId']);
        $cashier = $paths['/api/admin/stores/{store}/staff/{user}']['put']['requestBody']['content']['application/json']['schema'];
        $this->assertSame(['branch_id'], $cashier['required']);
        $shamCash = $paths['/api/payment-sandbox/sham-cash/{order}/confirm']['post'];
        $this->assertArrayHasKey('422', $shamCash['responses']);
        $simulation = $paths['/api/admin/payment-sandbox/visa']['post']['requestBody']['content']['application/json']['schema'];
        $this->assertSame(['success', 'failure'], $simulation['properties']['scenario']['enum']);
    }
}
