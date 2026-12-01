<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'riskexchange-api');
    }

    public function test_demo_user_can_login_and_manage_insured_party_policy_and_claim(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'demo@riskexchange.demo',
            'password' => 'Password123!',
        ])->assertOk();

        $token = $login->json('data.token');
        $headers = ['Authorization' => 'Bearer ' . $token];

        // 1. Create Insured Party
        $partyResponse = $this->withHeaders($headers)->postJson('/api/v1/insured-parties', [
            'name' => 'Aether Aerospace Systems Pte Ltd',
            'type' => 'INSUREDPARTY',
            'city' => 'Singapore',
            'email' => 'risk@aetheraero.demo',
        ])->assertCreated();

        $partyXId = $partyResponse->json('data.x_id');
        $this->assertNotEmpty($partyXId);

        // 2. Submit Verification Request
        $this->withHeaders($headers)->postJson("/api/v1/insured-parties/{$partyXId}/verification-request", [
            'document_type' => 'ACRA Business Profile',
            'document_number' => 'UEN-202600112A',
        ])->assertCreated();

        // 3. Create Policy using master bootstrap data
        $master = $this->withHeaders($headers)->getJson('/api/v1/master/bootstrap')->assertOk();
        $riskGroupId = $master->json('data.risk_groups.0.id');
        $riskTypeId = $master->json('data.risk_types.0.id');
        $currencyId = $master->json('data.currencies.0.id');
        $causeId = $master->json('data.causes_of_loss.0.id');

        $policyResponse = $this->withHeaders($headers)->postJson('/api/v1/policies', [
            'policy_no' => 'POL-TEST-2026-999',
            'policy_type' => 'Direct',
            'client_id' => $partyXId,
            'risk_group_id' => $riskGroupId,
            'risk_type_id' => $riskTypeId,
            'currency_id' => $currencyId,
            'period_from' => '2026-01-01',
            'period_to' => '2026-12-31',
            'sum_insured' => 5000000,
            'gross_premium' => 25000,
            'status' => 'active',
        ])->assertCreated();

        $policyXId = $policyResponse->json('data.x_id');

        // 4. Register Claim & Reserve Entry
        $claimResponse = $this->withHeaders($headers)->postJson('/api/v1/claims', [
            'claim_no' => 'CLM-TEST-2026-999',
            'policy_id' => $policyXId,
            'cause_of_loss_id' => $causeId,
            'date_of_loss' => '2026-06-15',
            'date_advised' => '2026-06-16',
            'status' => 'open',
            'claim_amount' => 120000,
            'reserve_amount' => 100000,
            'deductible_amount' => 10000,
            'loss_description' => 'Simulated hangar equipment water damage.',
        ])->assertCreated();

        $claimXId = $claimResponse->json('data.x_id');

        $this->withHeaders($headers)->postJson("/api/v1/claims/{$claimXId}/reserves", [
            'entry_type' => 'Partial Settlement',
            'reserve_delta' => -30000,
            'paid_amount' => 30000,
            'notes' => 'Interim payout',
        ])->assertCreated()
            ->assertJsonPath('data.claim.reserve_amount', 70000)
            ->assertJsonPath('data.claim.paid_amount', 30000);
    }

    public function test_non_admin_is_blocked_from_admin_endpoints(): void
    {
        $clientLogin = $this->postJson('/api/v1/auth/login', [
            'email' => 'demo@riskexchange.demo',
            'password' => 'Password123!',
        ])->assertOk();

        $this->withToken($clientLogin->json('data.token'))
            ->getJson('/api/v1/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_can_approve_verification(): void
    {
        $adminLogin = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@riskexchange.demo',
            'password' => 'Password123!',
        ])->assertOk();

        $adminToken = $adminLogin->json('data.token');

        $verifications = $this->withToken($adminToken)
            ->getJson('/api/v1/admin/verifications?bucket=pending')
            ->assertOk();

        $firstXId = $verifications->json('data.requests.data.0.x_id');
        $this->assertNotEmpty($firstXId);

        $this->withToken($adminToken)
            ->postJson("/api/v1/admin/verifications/{$firstXId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'verified')
            ->assertJsonPath('data.company.is_verified', true);
    }
}
