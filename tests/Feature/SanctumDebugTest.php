<?php
namespace Tests\Feature;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SanctumDebugTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_token_sees_sanctum()
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $token = $user->createToken('test', ['reader']);
        $plainText = $token->plainTextToken;

        // Check token in DB
        $tokenRow = \Illuminate\Support\Facades\DB::table('personal_access_tokens')
            ->where('id', $token->accessToken->id)->first();
        echo "\nTOKEN_ID: {$tokenRow->id}";
        echo "\nTOKEN_ABILITIES: {$tokenRow->abilities}";
        echo "\nPLAINTEXT: {$plainText}";

        // Try request using call() directly
        $response = $this->call('GET', '/api/admin/loans', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $plainText,
            'HTTP_ACCEPT' => 'application/json',
        ]);

        echo "\nSTATUS: " . $response->getStatusCode();
        echo "\nBODY: " . $response->getContent();
    }
}
