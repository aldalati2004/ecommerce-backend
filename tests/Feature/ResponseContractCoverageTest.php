<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\PaymentMethod;
use App\Models\ProductImages;
use App\Models\Specification;
use App\Models\Store;
use App\Models\VariantSpecifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\Audit\Support\AuditFixtures;
use Tests\TestCase;

class ResponseContractCoverageTest extends TestCase
{
    use AuditFixtures, RefreshDatabase;

    public function test_admin_address_and_user_responses(): void
    {
        $this->actAsSuperAdmin();
        $buyer = $this->auditUser(['phone' => '+963944123456'])->assignRole(Role::findOrCreate('user', 'web'));
        $buyer->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now()])->save();
        $this->postJson("/api/storeAddressAdmin/{$buyer->id}/address", [
            'address_line' => 'Test street', 'city' => 'Test city', 'country' => 'SY', 'postal_code' => '1000',
        ])->assertCreated()->assertJsonStructure(['message']);
        $address = Address::query()->where('user_id', $buyer->id)->sole();
        $this->getJson('/api/shAddressAdmin')->assertOk()->assertJsonPath('data.0.id', $address->id);
        $this->getJson("/api/{$address->id}/shAddressAdmin")->assertOk()->assertJsonPath('id', $address->id);
        $this->putJson("/api/updateAdressByAdmin/{$address->id}/admin", ['city' => 'New city'])
            ->assertOk()->assertJsonPath('address.city', 'New city');
        $this->deleteJson("/api/delAdressByAdmin/{$address->id}/admin")->assertOk()->assertJsonStructure(['message']);
        $this->getJson('/api/userAdmin')->assertOk()->assertJsonFragment(['id' => $buyer->id]);
        $this->getJson("/api/userAdmin/{$buyer->id}")->assertOk()->assertJsonFragment(['id' => $buyer->id]);
        $this->deleteJson("/api/userAdmin/{$buyer->id}")->assertOk()->assertJsonStructure(['message']);
    }

    public function test_admin_brand_and_category_responses(): void
    {
        $this->actAsSuperAdmin();
        $brand = $this->postJson('/api/storeBrand', ['name' => 'Review brand', 'description' => 'Brand description'])
            ->assertCreated()->json('brand.id');
        $category = $this->postJson('/api/storeCategory', ['name' => 'Review category', 'description' => 'Category description'])
            ->assertCreated()->json('category.id');
        $this->getJson('/api/indexBrand')->assertOk()->assertJsonPath('data.0.id', $brand);
        $this->getJson("/api/showBrand/{$brand}")->assertOk()->assertJsonPath('id', $brand);
        $this->getJson('/api/indexCategory')->assertOk()->assertJsonPath('data.0.id', $category);
        $this->getJson("/api/showCategory/{$category}")->assertOk()->assertJsonPath('id', $category);
        $this->putJson("/api/updateBrand/{$brand}", ['name' => 'Renamed brand'])->assertOk();
        $this->putJson("/api/updateCategory/{$category}", ['name' => 'Renamed category'])->assertCreated();
        $this->deleteJson("/api/destroyBrand/{$brand}")->assertOk()->assertJsonStructure(['message']);
        $this->deleteJson("/api/destroyCategoyr/{$category}")->assertOk()->assertJsonStructure(['message']);
    }

    public function test_admin_currency_payment_method_and_shipping_responses(): void
    {
        $this->actAsSuperAdmin();
        $currency = $this->postJson('/api/Admincurrencies', ['code' => 'EUR', 'name' => 'Euro', 'rate' => '0.91'])
            ->assertCreated()->json('currency.id');
        $this->putJson("/api/Admincurrencies/{$currency}", ['rate' => '0.92'])->assertOk();
        $this->getJson('/api/Admincurrencies')->assertOk()->assertJsonFragment(['code' => 'EUR']);
        $this->getJson("/api/Admincurrencies/{$currency}")->assertOk()->assertJsonFragment(['code' => 'EUR']);
        $this->getJson("/api/Admincurrencies/{$currency}/history")->assertOk()->assertJsonPath('data.0.currency_id', $currency);
        $this->deleteJson("/api/Admincurrencies/{$currency}")->assertOk()->assertJsonStructure(['message']);

        $paymentMethod = PaymentMethod::create(['name' => 'Manual review payment', 'is_active' => true]);
        $this->getJson('/api/paymentmethod')->assertOk()->assertJsonFragment(['id' => $paymentMethod->id]);
        $this->getJson("/api/paymentmethod/{$paymentMethod->id}")->assertOk()->assertJsonPath('id', $paymentMethod->id);
        $this->deleteJson("/api/paymentmethod/{$paymentMethod->id}")->assertOk()->assertJsonStructure(['message']);

        $this->postJson('/api/storeShippingMByAdmin', ['name' => 'Audit express', 'cost' => '7.50', 'estimated_days' => 1])
            ->assertCreated()->assertJsonStructure(['message']);
        $shipping = $this->getJson('/api/getAllShippingMethodsByAdmin')->assertOk()
            ->assertJsonPath('data.0.name', 'Audit express')->json('data.0.id');
        $this->getJson("/api/getShippingMethodByAdmin/{$shipping}")->assertOk()->assertJsonPath('id', $shipping);
        $this->putJson("/api/updateSHMethByAdmin/{$shipping}/admin", ['cost' => '8.50'])->assertCreated();
        $this->deleteJson("/api/delShMethByAdmin/{$shipping}/admin")->assertCreated();
    }

    public function test_admin_product_variant_and_image_responses(): void
    {
        $this->actAsSuperAdmin();
        $this->auditSeedCurrency();
        [$existingVariant, $inventory, $existingProduct] = $this->auditVariant();
        [$thumbnail] = $this->attachProductDetails($existingProduct->id, $existingVariant->id);
        $this->getJson("/api/Admininventory/{$inventory->id}")->assertOk()
            ->assertJsonPath('productvariant.product.thumbnail.id', $thumbnail);
        $product = $this->postJson('/api/Product', [
            'name' => 'Review product', 'category_id' => $existingProduct->category_id,
            'brand_id' => $existingProduct->brand_id, 'description' => 'Product description',
        ])->assertCreated()->json('product.id');
        $this->getJson('/api/Product')->assertOk()->assertJsonFragment(['product id' => $product]);
        $this->getJson("/api/Product/{$existingProduct->id}")->assertOk()->assertJsonPath('id', $existingProduct->id);
        $this->putJson("/api/Product/{$product}", ['name' => 'Renamed product'])->assertOk();

        $variant = $this->postJson('/api/storevariant', ['product_id' => $product, 'sku' => 'REVIEW', 'price' => '30.50'])
            ->assertOk()->json('variant.id');
        $this->getJson('/api/showVariant')->assertOk()->assertJsonFragment(['sku' => 'REVIEW']);
        $this->getJson("/api/showVariant/{$existingVariant->id}")->assertOk()->assertJsonFragment(['sku' => $existingVariant->sku]);
        $this->putJson("/api/updateVariant/{$variant}", ['price' => '31.50'])->assertOk()->assertJsonPath('variant.id', $variant);
        $this->deleteJson("/api/deletevariant/{$variant}")->assertCreated()->assertJsonStructure(['message']);

        Storage::fake('public');
        $image = $this->post('/api/addimage', [
            'product_id' => $product, 'image' => UploadedFile::fake()->image('fixture.png'), 'is_primary' => true,
        ], ['Accept' => 'application/json'])->assertCreated()->json('image.id');
        $this->putJson("/api/updateimage/{$image}", ['is_primary' => false])->assertOk()->assertJsonStructure(['message']);
        $this->deleteJson("/api/deleteimage/{$image}")->assertOk()->assertJsonStructure(['message']);
        $this->deleteJson("/api/Product/{$product}")->assertOk()->assertJsonStructure(['message']);
    }

    public function test_admin_specification_and_order_responses(): void
    {
        $this->actAsSuperAdmin();
        $this->auditSeedCurrency();
        [$variant] = $this->auditVariant();
        $specification = $this->postJson('/api/AdminSpecification', ['name' => 'Finish'])->assertCreated()->json('specification.id');
        $this->getJson('/api/AdminSpecification')->assertOk()->assertJsonPath('data.0.id', $specification);
        $this->getJson("/api/AdminSpecification/{$specification}")->assertOk()->assertJsonPath('id', $specification);
        $this->putJson("/api/AdminSpecification/{$specification}", ['name' => 'Material'])->assertOk();
        $this->postJson('/api/Adminvariantspecification', [
            'product_variant_id' => $variant->id, 'specification_id' => $specification, 'value' => 'Steel',
        ])->assertCreated()->assertJsonFragment(['value' => 'Steel']);
        $id = VariantSpecifications::query()->sole()->id;
        $this->getJson('/api/Adminvariantspecification')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson("/api/Adminvariantspecification/{$id}")->assertOk()->assertJsonPath('id', $id);
        $this->putJson("/api/Adminvariantspecification/{$id}", ['value' => 'Aluminum'])->assertOk();
        $this->deleteJson("/api/Adminvariantspecification/{$id}")->assertOk();
        $this->deleteJson("/api/AdminSpecification/{$specification}")->assertOk();
        $buyer = $this->auditUser();
        $order = $this->auditOrder($buyer);
        $this->getJson("/api/saleOrder/{$order->id}")->assertOk()->assertJsonPath('shipment', null);
        $order->shipment()->forceCreate([
            'status' => 'delivered', 'carrier' => 'Test courier', 'tracking_number' => 'FIXTURE',
            'estimated_delivery_date' => now()->toDateString(),
            'ready_at' => now(), 'shipped_at' => now(), 'out_for_delivery_at' => now(), 'delivered_at' => now(),
        ]);
        $order->returns()->create([
            'sale_order_item_id' => $order->sale_order_items()->sole()->id, 'quantity' => 1,
            'reason' => 'Test return', 'status' => 'requested', 'currency_code' => 'USD',
        ]);
        $this->getJson("/api/saleOrder/{$order->id}")->assertOk()
            ->assertJsonPath('shipment.tracking_number', 'FIXTURE')
            ->assertJsonPath('returns.0.reason', 'Test return');
        $this->getJson('/api/saleOrder')->assertOk()->assertJsonPath('data.0.shipment.tracking_number', 'FIXTURE');
        $adminCancellation = $this->auditOrder($buyer, ['invoice' => false]);
        $adminCancellation->shipment()->forceCreate(['status' => 'unstarted']);
        $this->patchJson("/api/saleOrder/{$adminCancellation->id}/cancel")->assertOk()
            ->assertJsonPath('order.shipment.status', 'cancelled');
        $this->asUser($buyer)->getJson('/api/my-orders')->assertOk()->assertJsonFragment(['tracking_number' => 'FIXTURE']);
        $pending = $this->auditOrder($buyer, ['invoice' => false]);
        $pending->shipment()->forceCreate(['status' => 'unstarted']);
        $this->patchJson("/api/my-orders/{$pending->id}/cancel")->assertOk()
            ->assertJsonPath('shipment.status', 'cancelled');
    }

    public function test_public_catalog_lookup_responses(): void
    {
        $this->auditSeedCurrency();
        [$variant, , $product] = $this->auditVariant();
        [$image, $specification, $value] = $this->attachProductDetails($product->id, $variant->id);
        $shipping = $this->auditShipping();
        $store = Store::where('slug', 'default')->firstOrFail();
        $this->getJson('/api/stores')->assertOk()->assertJsonFragment(['slug' => $store->slug]);
        foreach ([
            '/api/viewbrandPublic' => 'data',
            "/api/viewbrandPublic/{$product->brand_id}" => 'id',
            "/api/viewCategoryPublic/{$product->category_id}" => 'id',
            "/api/productsPublic/{$product->id}" => 'id',
            '/api/productsImagePublic' => 'data',
            "/api/productsImagePublic/{$product->id}/images/{$image}" => 'id',
            '/api/publicproductVariants?include_images=1' => 'data',
            '/api/shippingmethodpublic' => 'data',
            "/api/shippingmethodpublic/{$shipping->id}" => 'id',
            '/api/Publicspecification' => 'data',
            "/api/Publicspecification/{$specification}" => 'id',
            '/api/Publicspecificationvariant' => 'data',
            "/api/Publicspecificationvariant/{$value}" => 'id',
        ] as $path => $key) {
            $this->getJson($path)->assertOk()->assertJsonStructure([$key]);
        }
    }

    public function test_customer_existing_cart_item_and_account_deletion_responses(): void
    {
        $this->auditSeedCurrency();
        $buyer = $this->auditUser()->assignRole(Role::findOrCreate('user', 'web'));
        [$variant] = $this->auditVariant();
        $this->auditCart($buyer, $variant, 1);
        $this->asUser($buyer)->postJson('/api/Cartuser', ['product_variant_id' => $variant->id, 'quantity' => 2])
            ->assertOk()->assertJsonFragment(['quantity' => 3]);
        $this->getJson('/api/userme')->assertOk()->assertJsonPath('id', $buyer->id);
        $this->deleteJson('/api/userme')->assertOk()->assertJsonStructure(['message']);
    }

    private function actAsSuperAdmin(): void
    {
        $this->asUser($this->auditUser()->assignRole(Role::findOrCreate('super_admin', 'web')));
    }

    private function attachProductDetails(int $product, int $variant): array
    {
        $image = ProductImages::create(['product_id' => $product, 'path' => 'photos/test.png', 'is_primary' => true]);
        $specification = Specification::create(['name' => 'Finish']);
        $value = VariantSpecifications::create([
            'product_variant_id' => $variant, 'specification_id' => $specification->id, 'value' => 'Steel',
        ]);

        return [$image->id, $specification->id, $value->id];
    }
}
