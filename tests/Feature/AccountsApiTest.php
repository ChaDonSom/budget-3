<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_api_requires_auth_and_lists_the_users_accounts()
    {
        $this->getJson('/api/accounts')->assertUnauthorized();

        $user = User::factory()->create();
        Account::factory()->create(['user_id' => $user->id, 'name' => 'Checking']);
        Sanctum::actingAs($user);

        $this->getJson('/api/accounts')->assertOk()->assertSee('Checking');
    }
}
