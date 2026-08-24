<?php

namespace Tests\Feature;

use App\Modules\User\Models\User;
use App\Modules\Payment\Models\Wallet;
use App\Modules\Payment\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Wallet $wallet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->wallet = Wallet::factory()->create([
            'user_id' => $this->user->id,
            'balance' => 100000,
            'locked_balance' => 0,
        ]);
    }

    public function test_index_returns_all_transactions_without_filter()
    {
        WalletTransaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'type' => 'withdraw',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index'));

        $response->assertStatus(200);
        $response->assertViewHas('transactions');
        $this->assertCount(5, $response->viewData('transactions'));
    }

    public function test_index_filters_by_type()
    {
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'withdraw',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'deposit_lock',
            'status' => 'success',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index', ['type' => 'topup']));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('topup', $transactions->first()->type);
    }

    public function test_index_filters_by_status()
    {
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'pending',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'failed',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index', ['status' => 'pending']));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('pending', $transactions->first()->status);
    }

    public function test_index_filters_by_type_and_status_combined()
    {
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'withdraw',
            'status' => 'pending',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'withdraw',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index', [
            'type' => 'withdraw',
            'status' => 'pending',
        ]));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('withdraw', $transactions->first()->type);
        $this->assertEquals('pending', $transactions->first()->status);
    }

    public function test_index_returns_empty_collection_for_invalid_type()
    {
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index', ['type' => 'invalid_type']));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(0, $transactions);
    }

    public function test_index_ignores_empty_filter_params()
    {
        WalletTransaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);

        // Empty string params should be ignored (same as no filter)
        $response = $this->actingAs($this->user)->get(route('user.wallet.index', [
            'type' => '',
            'status' => '',
        ]));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(3, $transactions);
    }
}
