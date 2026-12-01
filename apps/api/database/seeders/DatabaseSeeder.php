<?php

namespace Database\Seeders;

use App\Models\CauseOfLoss;
use App\Models\Claim;
use App\Models\Company;
use App\Models\CompanyUserAccess;
use App\Models\CompanyVerificationRequest;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Industry;
use App\Models\ModuleComment;
use App\Models\Policy;
use App\Models\RiskGroup;
use App\Models\RiskType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (Demo Platform Admin, Client Risk Manager, Broker, and Inactive Sample User)
        $admin = User::create([
            'name' => 'Elena Vance',
            'email' => 'admin@riskexchange.demo',
            'password' => 'Password123!',
            'phone' => '+65 6123 8800',
            'job_title' => 'Platform Compliance Director',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $demoUser = User::create([
            'name' => 'Marcus Chen',
            'email' => 'demo@riskexchange.demo',
            'password' => 'Password123!',
            'phone' => '+65 9412 3301',
            'job_title' => 'Chief Risk Officer',
            'role' => 'client',
            'is_active' => true,
        ]);

        $brokerUser = User::create([
            'name' => 'Sarah Jenkins',
            'email' => 'broker@riskexchange.demo',
            'password' => 'Password123!',
            'phone' => '+44 20 7946 0821',
            'job_title' => 'Senior Account Executive',
            'role' => 'broker',
            'is_active' => true,
        ]);

        $analystUser = User::create([
            'name' => 'Daniel Tan',
            'email' => 'daniel.tan@northstar.demo',
            'password' => 'Password123!',
            'phone' => '+65 9801 4412',
            'job_title' => 'Insurance & Claims Analyst',
            'role' => 'client',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Claire Mercer',
            'email' => 'claire.mercer@legacy.demo',
            'password' => 'Password123!',
            'phone' => '+1 415 555 0149',
            'job_title' => 'Former Risk Coordinator',
            'role' => 'client',
            'is_active' => false,
        ]);

        // 2. Currencies
        $usd = Currency::create(['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'exchange_rate_to_usd' => 1.0, 'is_active' => true]);
        $sgd = Currency::create(['code' => 'SGD', 'name' => 'Singapore Dollar', 'symbol' => 'S$', 'exchange_rate_to_usd' => 0.74, 'is_active' => true]);
        $eur = Currency::create(['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'exchange_rate_to_usd' => 1.08, 'is_active' => true]);
        $gbp = Currency::create(['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'exchange_rate_to_usd' => 1.27, 'is_active' => true]);
        Currency::create(['code' => 'IDR', 'name' => 'Indonesian Rupiah', 'symbol' => 'Rp', 'exchange_rate_to_usd' => 0.000063, 'is_active' => true]);
        Currency::create(['code' => 'JPY', 'name' => 'Japanese Yen', 'symbol' => '¥', 'exchange_rate_to_usd' => 0.0067, 'is_active' => true]);

        // 3. Countries & Industries
        $sg = Country::create(['code' => 'SG', 'name' => 'Singapore']);
        $id = Country::create(['code' => 'ID', 'name' => 'Indonesia']);
        $uk = Country::create(['code' => 'GB', 'name' => 'United Kingdom']);
        $us = Country::create(['code' => 'US', 'name' => 'United States']);
        $jp = Country::create(['code' => 'JP', 'name' => 'Japan']);
        Country::create(['code' => 'MY', 'name' => 'Malaysia']);
        Country::create(['code' => 'AU', 'name' => 'Australia']);
        Country::create(['code' => 'DE', 'name' => 'Germany']);

        $indMfg = Industry::create(['code' => 'MFG', 'name' => 'Precision Manufacturing']);
        $indLog = Industry::create(['code' => 'LOG', 'name' => 'Maritime & Logistics']);
        $indEnergy = Industry::create(['code' => 'ENE', 'name' => 'Clean Energy & Utilities']);
        $indRetail = Industry::create(['code' => 'RET', 'name' => 'Retail & Consumer Goods']);
        $indBio = Industry::create(['code' => 'BIO', 'name' => 'Biotechnology & Life Sciences']);
        Industry::create(['code' => 'FIN', 'name' => 'Financial Services']);

        // 4. Risk Groups, Risk Types & Causes of Loss
        $rgProperty = RiskGroup::create(['code' => 'PROP', 'name' => 'Property & Engineering', 'description' => 'Commercial property, industrial all risks, and machinery breakdown.']);
        $rgMarine = RiskGroup::create(['code' => 'MAR', 'name' => 'Marine & Transit', 'description' => 'Marine cargo, hull & machinery, and inland transit coverage.']);
        $rgCasualty = RiskGroup::create(['code' => 'CAS', 'name' => 'Casualty & Liability', 'description' => 'General liability, product liability, and employer protection.']);
        $rgFinLines = RiskGroup::create(['code' => 'FIN', 'name' => 'Financial & Cyber Lines', 'description' => 'Directors & Officers, cyber resilience, and professional indemnity.']);

        $rtPar = RiskType::create(['risk_group_id' => $rgProperty->id, 'code' => 'PAR', 'name' => 'Property All Risks']);
        $rtIar = RiskType::create(['risk_group_id' => $rgProperty->id, 'code' => 'IAR', 'name' => 'Industrial All Risks']);
        $rtBi = RiskType::create(['risk_group_id' => $rgProperty->id, 'code' => 'BI', 'name' => 'Business Interruption']);
        $rtCargo = RiskType::create(['risk_group_id' => $rgMarine->id, 'code' => 'MCG', 'name' => 'Marine Cargo Open Cover']);
        $rtHull = RiskType::create(['risk_group_id' => $rgMarine->id, 'code' => 'MHM', 'name' => 'Marine Hull & Machinery']);
        $rtCgl = RiskType::create(['risk_group_id' => $rgCasualty->id, 'code' => 'CGL', 'name' => 'Commercial General Liability']);
        $rtProd = RiskType::create(['risk_group_id' => $rgCasualty->id, 'code' => 'PRD', 'name' => 'Product Recall & Liability']);
        $rtDo = RiskType::create(['risk_group_id' => $rgFinLines->id, 'code' => 'DNO', 'name' => 'Directors & Officers Liability']);
        $rtCyber = RiskType::create(['risk_group_id' => $rgFinLines->id, 'code' => 'CYB', 'name' => 'Enterprise Cyber Risk']);

        $colFire = CauseOfLoss::create(['risk_group_id' => $rgProperty->id, 'code' => 'FIRE', 'name' => 'Fire & Smoke Damage']);
        $colFlood = CauseOfLoss::create(['risk_group_id' => $rgProperty->id, 'code' => 'FLOOD', 'name' => 'Flood & Storm Surge']);
        $colMach = CauseOfLoss::create(['risk_group_id' => $rgProperty->id, 'code' => 'MACH', 'name' => 'Electrical / Mechanical Breakdown']);
        $colCargoWet = CauseOfLoss::create(['risk_group_id' => $rgMarine->id, 'code' => 'WET', 'name' => 'Seawater Ingress / Wet Damage']);
        $colTransit = CauseOfLoss::create(['risk_group_id' => $rgMarine->id, 'code' => 'TRN', 'name' => 'Transit Collision & Handling Damage']);
        $colThirdParty = CauseOfLoss::create(['risk_group_id' => $rgCasualty->id, 'code' => 'TPI', 'name' => 'Third-Party Bodily Injury / Property Damage']);
        $colCyber = CauseOfLoss::create(['risk_group_id' => $rgFinLines->id, 'code' => 'RAN', 'name' => 'Ransomware / Network Intrusion']);

        // 5. Brokers & Underwriters
        $brokerApex = Company::create([
            'code' => 'BRK-APEX',
            'name' => 'Apex Global Insurance Brokers',
            'type' => Company::TYPE_BROKER,
            'country_id' => $sg->id,
            'contact_name' => 'Sarah Jenkins',
            'email' => 'placements@apexbrokers.demo',
            'phone' => '+65 6500 2100',
            'city' => 'Singapore',
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $brokerPacific = Company::create([
            'code' => 'BRK-PAC',
            'name' => 'Pacific Rim Risk Advisors',
            'type' => Company::TYPE_BROKER,
            'country_id' => $uk->id,
            'contact_name' => 'Liam O\'Connor',
            'email' => 'desk@pacificrisk.demo',
            'phone' => '+44 20 7111 4500',
            'city' => 'London',
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $uwMeridian = Company::create([
            'code' => 'UWR-MER',
            'name' => 'Meridian Re & General',
            'type' => Company::TYPE_UNDERWRITER,
            'country_id' => $sg->id,
            'contact_name' => 'Underwriting Desk',
            'email' => 'commercial@meridianre.demo',
            'city' => 'Singapore',
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $uwContinental = Company::create([
            'code' => 'UWR-CON',
            'name' => 'Continental Shield Assurance',
            'type' => Company::TYPE_UNDERWRITER,
            'country_id' => $uk->id,
            'contact_name' => 'Specialty Lines',
            'email' => 'specialty@continentalshield.demo',
            'city' => 'London',
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $uwHarbor = Company::create([
            'code' => 'UWR-HAR',
            'name' => 'Harborlight Specialty Syndicate',
            'type' => Company::TYPE_UNDERWRITER,
            'country_id' => $us->id,
            'contact_name' => 'Marine & Energy Desk',
            'email' => 'marine@harborlight.demo',
            'city' => 'New York',
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        // 6. Insured Party Hierarchy (Holdings -> Groups -> Insured Parties)
        $holdingNorthstar = Company::create([
            'code' => 'HLD-NSI',
            'name' => 'Northstar Industrial Holdings Ltd.',
            'type' => Company::TYPE_HOLDING,
            'owner_id' => $demoUser->id,
            'industry_id' => $indMfg->id,
            'country_id' => $sg->id,
            'contact_name' => 'Marcus Chen',
            'email' => 'risk@northstar-holdings.demo',
            'phone' => '+65 6200 1000',
            'address1' => '10 Marina Boulevard, Tower 2 #24-01',
            'city' => 'Singapore',
            'post_code' => '018983',
            'no_of_employees' => 4200,
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $holdingHorizon = Company::create([
            'code' => 'HLD-HPX',
            'name' => 'Horizon Pacific Group Holdings',
            'type' => Company::TYPE_HOLDING,
            'owner_id' => $demoUser->id,
            'industry_id' => $indRetail->id,
            'country_id' => $id->id,
            'contact_name' => 'Marcus Chen',
            'email' => 'treasury@horizonpacific.demo',
            'city' => 'Jakarta',
            'no_of_employees' => 2800,
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $groupMfg = Company::create([
            'code' => 'GRP-NSM',
            'name' => 'Northstar Manufacturing Division',
            'type' => Company::TYPE_GROUP,
            'parent_id' => $holdingNorthstar->id,
            'owner_id' => $demoUser->id,
            'industry_id' => $indMfg->id,
            'country_id' => $sg->id,
            'contact_name' => 'Daniel Tan',
            'email' => 'mfg-risk@northstar.demo',
            'city' => 'Singapore',
            'no_of_employees' => 1850,
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $groupLogistics = Company::create([
            'code' => 'GRP-NSL',
            'name' => 'Northstar Maritime & Logistics',
            'type' => Company::TYPE_GROUP,
            'parent_id' => $holdingNorthstar->id,
            'owner_id' => $demoUser->id,
            'industry_id' => $indLog->id,
            'country_id' => $sg->id,
            'contact_name' => 'Marcus Chen',
            'email' => 'logistics-risk@northstar.demo',
            'city' => 'Singapore',
            'no_of_employees' => 950,
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $ipPrecision = Company::create([
            'code' => 'IP-NPC',
            'name' => 'Northstar Precision Components Pte Ltd',
            'type' => Company::TYPE_INSURED_PARTY,
            'parent_id' => $groupMfg->id,
            'owner_id' => $demoUser->id,
            'industry_id' => $indMfg->id,
            'country_id' => $sg->id,
            'contact_name' => 'Marcus Chen',
            'email' => 'compliance@northstar-precision.demo',
            'phone' => '+65 6740 8820',
            'address1' => '28 Jurong Port Road, Industrial Tech Park',
            'city' => 'Singapore',
            'post_code' => '619102',
            'no_of_employees' => 640,
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $ipMaritime = Company::create([
            'code' => 'IP-NMF',
            'name' => 'Northstar Maritime Freight Ltd',
            'type' => Company::TYPE_INSURED_PARTY,
            'parent_id' => $groupLogistics->id,
            'owner_id' => $demoUser->id,
            'industry_id' => $indLog->id,
            'country_id' => $sg->id,
            'contact_name' => 'Daniel Tan',
            'email' => 'fleet@northstar-freight.demo',
            'phone' => '+65 6812 9900',
            'address1' => '15 Harbourfront Quay, Suite 08-12',
            'city' => 'Singapore',
            'post_code' => '098633',
            'no_of_employees' => 410,
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $ipCleanTech = Company::create([
            'code' => 'IP-NCE',
            'name' => 'Northstar CleanTech Energy Corp',
            'type' => Company::TYPE_INSURED_PARTY,
            'parent_id' => $groupMfg->id,
            'owner_id' => $demoUser->id,
            'industry_id' => $indEnergy->id,
            'country_id' => $jp->id,
            'contact_name' => 'Kenji Sato',
            'email' => 'legal@northstar-cleantech.demo',
            'phone' => '+81 3 5550 1920',
            'address1' => '4-1-1 Marunouchi, Chiyoda-ku',
            'city' => 'Tokyo',
            'post_code' => '100-0005',
            'no_of_employees' => 310,
            'is_verified' => false,
            'verification_status' => 'pending',
        ]);

        $ipHorizonRetail = Company::create([
            'code' => 'IP-HPR',
            'name' => 'Horizon Pacific Retail Corp',
            'type' => Company::TYPE_INSURED_PARTY,
            'parent_id' => $holdingHorizon->id,
            'owner_id' => $demoUser->id,
            'industry_id' => $indRetail->id,
            'country_id' => $id->id,
            'contact_name' => 'Rina Wijaya',
            'email' => 'risk@horizon-retail.demo',
            'phone' => '+62 21 5080 3311',
            'address1' => 'Jl. Jend. Sudirman Kav. 52-53',
            'city' => 'Jakarta',
            'post_code' => '12190',
            'no_of_employees' => 1120,
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $ipSummitBio = Company::create([
            'code' => 'IP-SBL',
            'name' => 'Summit BioLabs Inc.',
            'type' => Company::TYPE_INSURED_PARTY,
            'parent_id' => $holdingHorizon->id,
            'owner_id' => $demoUser->id,
            'industry_id' => $indBio->id,
            'country_id' => $us->id,
            'contact_name' => 'Dr. Hannah Brooks',
            'email' => 'operations@summitbiolabs.demo',
            'phone' => '+1 617 555 0198',
            'address1' => '245 Kendall Square, Suite 400',
            'city' => 'Boston',
            'post_code' => '02142',
            'no_of_employees' => 230,
            'is_verified' => false,
            'verification_status' => 'pending',
        ]);

        // Team access & verification requests
        foreach ([$holdingNorthstar, $holdingHorizon, $groupMfg, $groupLogistics, $ipPrecision, $ipMaritime, $ipCleanTech, $ipHorizonRetail, $ipSummitBio] as $entity) {
            CompanyUserAccess::create([
                'company_id' => $entity->id,
                'user_id' => $demoUser->id,
                'access_role' => 'Owner',
                'status' => 'active',
            ]);
        }
        CompanyUserAccess::create(['company_id' => $ipPrecision->id, 'user_id' => $analystUser->id, 'access_role' => 'Admin', 'status' => 'active']);
        CompanyUserAccess::create(['company_id' => $ipPrecision->id, 'user_id' => $brokerUser->id, 'access_role' => 'Partner', 'status' => 'active']);
        CompanyUserAccess::create(['company_id' => $ipMaritime->id, 'user_id' => $analystUser->id, 'access_role' => 'Member', 'status' => 'active']);

        CompanyVerificationRequest::create([
            'company_id' => $ipPrecision->id,
            'requested_by' => $demoUser->id,
            'reviewed_by' => $admin->id,
            'document_type' => 'Certificate of Incorporation (ACRA BizFile)',
            'document_number' => 'UEN-201908421K',
            'document_file_name' => 'northstar-precision-acra-2026.pdf',
            'notes' => 'Annual corporate registry filing verified.',
            'status' => 'verified',
            'reviewed_at' => Carbon::now()->subMonths(2),
        ]);

        CompanyVerificationRequest::create([
            'company_id' => $ipCleanTech->id,
            'requested_by' => $demoUser->id,
            'document_type' => 'Corporate Commercial Registry Extract',
            'document_number' => 'JP-TYO-9921044',
            'document_file_name' => 'cleantech-tokyo-registry.pdf',
            'notes' => 'Submitted for Solar Turbine & Storage facility coverage placement.',
            'status' => 'pending',
        ]);

        CompanyVerificationRequest::create([
            'company_id' => $ipSummitBio->id,
            'requested_by' => $demoUser->id,
            'document_type' => 'Certificate of Good Standing & Tax EIN',
            'document_number' => 'US-MA-8834120',
            'document_file_name' => 'summit-biolabs-good-standing.pdf',
            'notes' => 'New subsidiary onboarding for Product Liability & Cyber policies.',
            'status' => 'pending',
        ]);

        // 7. Policies (8 rich policies including 2 due for renewal within 60 days)
        $today = Carbon::today();

        $pol1 = Policy::create([
            'policy_no' => 'POL-2026-IAR-001',
            'cover_note_no' => 'CN-2026-8841',
            'policy_type' => 'Brokered',
            'client_id' => $ipPrecision->id,
            'broker_id' => $brokerApex->id,
            'risk_group_id' => $rgProperty->id,
            'risk_type_id' => $rtIar->id,
            'currency_id' => $usd->id,
            'exchange_rate' => 1.0,
            'period_from' => $today->copy()->subMonths(6)->toDateString(),
            'period_to' => $today->copy()->addMonths(6)->toDateString(),
            'sum_insured' => 45000000.00,
            'total_limit' => 25000000.00,
            'gross_premium' => 148500.00,
            'net_premium' => 132000.00,
            'deductible_summary' => 'USD 50,000 each and every loss; USD 150,000 for Natural Catastrophe & Flood.',
            'account_executive' => 'Sarah Jenkins',
            'location' => 'Jurong Industrial Tech Park, Singapore',
            'remarks' => 'Includes CNC cleanroom machinery & automatic sprinkler endorsement.',
            'status' => 'active',
            'created_by' => $demoUser->id,
        ]);
        $pol1->insurers()->create(['underwriter_id' => $uwMeridian->id, 'role' => 'Lead', 'share_percentage' => 60, 'reference_no' => 'MER-IAR-26-441']);
        $pol1->insurers()->create(['underwriter_id' => $uwContinental->id, 'role' => 'Co-Insurer', 'share_percentage' => 40, 'reference_no' => 'CON-IAR-26-119']);
        $pol1->installments()->create(['installment_no' => 1, 'due_date' => $today->copy()->subMonths(5)->toDateString(), 'amount' => 74250.00, 'payment_status' => 'paid', 'paid_at' => $today->copy()->subMonths(5)->toDateString(), 'remarks' => 'First semi-annual tranche settled']);
        $pol1->installments()->create(['installment_no' => 2, 'due_date' => $today->copy()->addDays(25)->toDateString(), 'amount' => 74250.00, 'payment_status' => 'pending', 'remarks' => 'Second semi-annual tranche']);
        $pol1->assets()->create(['asset_name' => 'Cleanroom Assembly Line A1', 'category' => 'Machinery & Plant', 'location' => 'Building A, Jurong', 'declared_value' => 18500000.00]);
        $pol1->assets()->create(['asset_name' => 'Finished Semiconductor Inventory', 'category' => 'Stock & Inventory', 'location' => 'Warehouse B, Jurong', 'declared_value' => 12000000.00]);

        $pol2 = Policy::create([
            'policy_no' => 'POL-2026-MCG-002',
            'cover_note_no' => 'CN-2026-9012',
            'policy_type' => 'Brokered',
            'client_id' => $ipMaritime->id,
            'broker_id' => $brokerPacific->id,
            'risk_group_id' => $rgMarine->id,
            'risk_type_id' => $rtCargo->id,
            'currency_id' => $usd->id,
            'exchange_rate' => 1.0,
            'period_from' => $today->copy()->subMonths(11)->toDateString(),
            'period_to' => $today->copy()->addDays(28)->toDateString(), // Due for renewal in 28 days!
            'sum_insured' => 28000000.00,
            'total_limit' => 5000000.00,
            'gross_premium' => 92400.00,
            'net_premium' => 84000.00,
            'deductible_summary' => 'USD 15,000 per transit occurrence (Institute Cargo Clauses A).',
            'account_executive' => 'Liam O\'Connor',
            'location' => 'Asia-Pacific & Europe Maritime Corridors',
            'remarks' => 'Open cover subject to monthly shipment bordereaux.',
            'status' => 'active',
            'created_by' => $demoUser->id,
        ]);
        $pol2->insurers()->create(['underwriter_id' => $uwHarbor->id, 'role' => 'Lead', 'share_percentage' => 75, 'reference_no' => 'HAR-MCG-8812']);
        $pol2->insurers()->create(['underwriter_id' => $uwMeridian->id, 'role' => 'Co-Insurer', 'share_percentage' => 25, 'reference_no' => 'MER-MCG-2210']);

        $pol3 = Policy::create([
            'policy_no' => 'POL-2026-PAR-003',
            'cover_note_no' => 'CN-2026-7730',
            'policy_type' => 'Brokered',
            'client_id' => $ipHorizonRetail->id,
            'broker_id' => $brokerApex->id,
            'risk_group_id' => $rgProperty->id,
            'risk_type_id' => $rtPar->id,
            'currency_id' => $sgd->id,
            'exchange_rate' => 0.74,
            'period_from' => $today->copy()->subMonths(10)->toDateString(),
            'period_to' => $today->copy()->addDays(42)->toDateString(), // Due for renewal in 42 days!
            'sum_insured' => 32000000.00,
            'total_limit' => 32000000.00,
            'gross_premium' => 110000.00,
            'net_premium' => 99000.00,
            'deductible_summary' => 'SGD 25,000 EEL; 10% of claim minimum SGD 100,000 for Riot/Flood.',
            'account_executive' => 'Sarah Jenkins',
            'location' => 'Jakarta Distribution Hub & 14 Flagship Stores',
            'status' => 'active',
            'created_by' => $demoUser->id,
        ]);
        $pol3->insurers()->create(['underwriter_id' => $uwMeridian->id, 'role' => 'Lead', 'share_percentage' => 100, 'reference_no' => 'MER-PAR-9931']);

        $pol4 = Policy::create([
            'policy_no' => 'POL-2026-DNO-004',
            'cover_note_no' => 'CN-2026-6620',
            'policy_type' => 'Direct',
            'client_id' => $ipPrecision->id,
            'risk_group_id' => $rgFinLines->id,
            'risk_type_id' => $rtDo->id,
            'currency_id' => $usd->id,
            'exchange_rate' => 1.0,
            'period_from' => $today->copy()->subMonths(3)->toDateString(),
            'period_to' => $today->copy()->addMonths(9)->toDateString(),
            'sum_insured' => 15000000.00,
            'total_limit' => 15000000.00,
            'gross_premium' => 64000.00,
            'net_premium' => 64000.00,
            'deductible_summary' => 'USD 100,000 Side B & Side C Corporate Reimbursement.',
            'account_executive' => 'Marcus Chen',
            'location' => 'Worldwide excluding USA/Canada',
            'status' => 'active',
            'created_by' => $demoUser->id,
        ]);
        $pol4->insurers()->create(['underwriter_id' => $uwContinental->id, 'role' => 'Lead', 'share_percentage' => 100, 'reference_no' => 'CON-DNO-26-501']);

        $pol5 = Policy::create([
            'policy_no' => 'POL-2026-CYB-005',
            'cover_note_no' => 'CN-2026-5104',
            'policy_type' => 'Brokered',
            'client_id' => $ipSummitBio->id,
            'broker_id' => $brokerPacific->id,
            'risk_group_id' => $rgFinLines->id,
            'risk_type_id' => $rtCyber->id,
            'currency_id' => $usd->id,
            'exchange_rate' => 1.0,
            'period_from' => $today->copy()->subMonths(2)->toDateString(),
            'period_to' => $today->copy()->addMonths(10)->toDateString(),
            'sum_insured' => 10000000.00,
            'total_limit' => 10000000.00,
            'gross_premium' => 78500.00,
            'net_premium' => 70650.00,
            'deductible_summary' => 'USD 50,000 per cyber incident; 8-hour waiting period for network BI.',
            'account_executive' => 'Liam O\'Connor',
            'location' => 'Boston Research Campus & Cloud Infrastructure',
            'status' => 'active',
            'created_by' => $demoUser->id,
        ]);
        $pol5->insurers()->create(['underwriter_id' => $uwContinental->id, 'role' => 'Lead', 'share_percentage' => 100, 'reference_no' => 'CON-CYB-7741']);

        $pol6 = Policy::create([
            'policy_no' => 'POL-2026-CGL-006',
            'cover_note_no' => 'CN-2026-4410',
            'policy_type' => 'Brokered',
            'client_id' => $ipCleanTech->id,
            'broker_id' => $brokerApex->id,
            'risk_group_id' => $rgCasualty->id,
            'risk_type_id' => $rtCgl->id,
            'currency_id' => $eur->id,
            'exchange_rate' => 1.08,
            'period_from' => $today->copy()->subMonths(4)->toDateString(),
            'period_to' => $today->copy()->addMonths(8)->toDateString(),
            'sum_insured' => 12000000.00,
            'total_limit' => 12000000.00,
            'gross_premium' => 42000.00,
            'net_premium' => 37800.00,
            'deductible_summary' => 'EUR 10,000 Third-Party Property Damage.',
            'account_executive' => 'Sarah Jenkins',
            'location' => 'Tokyo & Osaka Solar Grid Sites',
            'status' => 'active',
            'created_by' => $demoUser->id,
        ]);
        $pol6->insurers()->create(['underwriter_id' => $uwMeridian->id, 'role' => 'Lead', 'share_percentage' => 100, 'reference_no' => 'MER-CGL-6109']);

        // 8. Claims + Reserve Ledger + Comments
        $claim1 = Claim::create([
            'claim_no' => 'CLM-2026-001',
            'insurer_claim_no' => 'MER-CLM-89102',
            'loss_adj_claim_no' => 'LA-SG-4410',
            'policy_id' => $pol1->id,
            'client_id' => $ipPrecision->id,
            'cause_of_loss_id' => $colMach->id,
            'currency_id' => $usd->id,
            'date_of_loss' => $today->copy()->subDays(34)->toDateString(),
            'date_advised' => $today->copy()->subDays(32)->toDateString(),
            'location' => 'Building A, Jurong Industrial Tech Park',
            'insured_pic' => 'Daniel Tan',
            'loss_adjuster_name' => 'Vanguard Loss Adjusters Pte Ltd',
            'status' => 'open',
            'claim_amount' => 420000.00,
            'reserve_amount' => 360000.00,
            'deductible_amount' => 50000.00,
            'paid_amount' => 95000.00,
            'loss_description' => 'Power surge caused stator winding burnout on CNC Precision Line A1 transformer and chiller unit.',
            'claim_detail' => 'Preliminary forensic engineering report confirms sudden electrical arcing; interim payment approved for emergency stator rewind.',
            'created_by' => $demoUser->id,
        ]);
        $claim1->reserves()->create(['entry_type' => 'Initial Reserve', 'reserve_delta' => 400000.00, 'paid_amount' => 0, 'notes' => 'Initial technical reserve based on OEM repair quote.', 'recorded_by' => $demoUser->id]);
        $claim1->reserves()->create(['entry_type' => 'Partial Settlement', 'reserve_delta' => -40000.00, 'paid_amount' => 95000.00, 'notes' => 'Interim payment released for emergency chiller replacement.', 'recorded_by' => $brokerUser->id]);

        $claim2 = Claim::create([
            'claim_no' => 'CLM-2026-002',
            'insurer_claim_no' => 'HAR-CLM-55210',
            'policy_id' => $pol2->id,
            'client_id' => $ipMaritime->id,
            'cause_of_loss_id' => $colCargoWet->id,
            'currency_id' => $usd->id,
            'date_of_loss' => $today->copy()->subDays(18)->toDateString(),
            'date_advised' => $today->copy()->subDays(16)->toDateString(),
            'location' => 'Port of Rotterdam Terminal 4',
            'insured_pic' => 'Marcus Chen',
            'loss_adjuster_name' => 'Maritime Survey Associates',
            'status' => 'under_review',
            'claim_amount' => 185000.00,
            'reserve_amount' => 170000.00,
            'deductible_amount' => 15000.00,
            'paid_amount' => 0,
            'loss_description' => 'Heavy weather caused container seal breach and seawater ingress to 14 pallets of electronic actuators.',
            'claim_detail' => 'Joint survey completed; awaiting salvage valuation from Rotterdam surveyor.',
            'created_by' => $demoUser->id,
        ]);
        $claim2->reserves()->create(['entry_type' => 'Initial Reserve', 'reserve_delta' => 170000.00, 'paid_amount' => 0, 'notes' => 'Net of USD 15,000 policy deductible.', 'recorded_by' => $demoUser->id]);

        $claim3 = Claim::create([
            'claim_no' => 'CLM-2026-003',
            'policy_id' => $pol3->id,
            'client_id' => $ipHorizonRetail->id,
            'cause_of_loss_id' => $colFlood->id,
            'currency_id' => $sgd->id,
            'date_of_loss' => $today->copy()->subDays(6)->toDateString(),
            'date_advised' => $today->copy()->subDays(5)->toDateString(),
            'location' => 'Jakarta Distribution Hub Gate 3',
            'insured_pic' => 'Rina Wijaya',
            'status' => 'notification',
            'claim_amount' => 240000.00,
            'reserve_amount' => 200000.00,
            'deductible_amount' => 25000.00,
            'paid_amount' => 0,
            'loss_description' => 'Monsoon flash flooding entered lower warehouse bay damaging packaged seasonal stock.',
            'claim_detail' => 'FNOL logged; loss adjuster appointment pending insurer confirmation.',
            'created_by' => $demoUser->id,
        ]);

        $claim4 = Claim::create([
            'claim_no' => 'CLM-2026-004',
            'insurer_claim_no' => 'CON-CYB-CLM-104',
            'policy_id' => $pol5->id,
            'client_id' => $ipSummitBio->id,
            'cause_of_loss_id' => $colCyber->id,
            'currency_id' => $usd->id,
            'date_of_loss' => $today->copy()->subDays(4)->toDateString(),
            'date_advised' => $today->copy()->subDays(3)->toDateString(),
            'location' => 'Boston Lab Staging Cluster',
            'insured_pic' => 'Dr. Hannah Brooks',
            'loss_adjuster_name' => 'Incident Response Panel LLC',
            'status' => 'notification',
            'claim_amount' => 140000.00,
            'reserve_amount' => 90000.00,
            'deductible_amount' => 50000.00,
            'paid_amount' => 0,
            'loss_description' => 'Unauthorized credential replay triggered containment isolation on non-clinical telemetry server.',
            'claim_detail' => 'Forensic triage initiated under panel IR retainer.',
            'created_by' => $demoUser->id,
        ]);

        $claim5 = Claim::create([
            'claim_no' => 'CLM-2026-005',
            'insurer_claim_no' => 'MER-CLM-77019',
            'loss_adj_claim_no' => 'LA-SG-3980',
            'policy_id' => $pol1->id,
            'client_id' => $ipPrecision->id,
            'cause_of_loss_id' => $colFire->id,
            'currency_id' => $usd->id,
            'date_of_loss' => $today->copy()->subDays(95)->toDateString(),
            'date_advised' => $today->copy()->subDays(94)->toDateString(),
            'location' => 'Paint Booth Exhaust Duct, Jurong',
            'insured_pic' => 'Daniel Tan',
            'loss_adjuster_name' => 'Vanguard Loss Adjusters Pte Ltd',
            'status' => 'settled',
            'claim_amount' => 132000.00,
            'reserve_amount' => 0,
            'deductible_amount' => 50000.00,
            'paid_amount' => 82000.00,
            'loss_description' => 'Localized solvent ignition in exhaust filtration ducting extinguished by automatic suppression.',
            'claim_detail' => 'Final discharge voucher signed and full settlement remitted.',
            'created_by' => $demoUser->id,
        ]);
        $claim5->reserves()->create(['entry_type' => 'Final Settlement', 'reserve_delta' => 0, 'paid_amount' => 82000.00, 'notes' => 'Full & final settlement net of USD 50k deductible.', 'recorded_by' => $brokerUser->id]);

        ModuleComment::create([
            'commentable_type' => 'policy',
            'commentable_id' => $pol1->id,
            'user_id' => $brokerUser->id,
            'body' => 'Co-insurance slip signed by Meridian Re (60%) and Continental Shield (40%). Second installment reminder scheduled.',
        ]);

        ModuleComment::create([
            'commentable_type' => 'claim',
            'commentable_id' => $claim1->id,
            'user_id' => $demoUser->id,
            'body' => 'Uploaded OEM chiller repair invoice and forensic electrical report for adjuster sign-off.',
        ]);
    }
}
