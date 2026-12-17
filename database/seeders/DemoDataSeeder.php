<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ClientReminder;
use App\Models\FieldReport;
use App\Models\ReportMeeting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@yasratex.dz')->first();
        $sara = User::where('email', 'sara@yasratex.dz')->first();
        $karim = User::where('email', 'karim@yasratex.dz')->first();
        $lina = User::where('email', 'lina@yasratex.dz')->first();

        $c1 = Client::updateOrCreate(
            ['name' => 'Hôtel El Aurassi'],
            [
                'client_type' => Client::TYPE_HOTEL,
                'city' => 'Alger',
                'address' => '2 Bd Frantz Fanon',
                'stars' => 5,
                'rooms_count' => 455,
                'has_pool' => true,
                'has_restaurant' => true,
                'has_event_hall' => true,
                'contact_name' => 'Karim Benali',
                'phone' => '021 74 82 52',
                'email' => 'achats@elaurassi.dz',
                'assigned_agent_id' => $sara?->id,
                'status' => Client::STATUS_ACTIF,
                'notes' => 'Client prioritaire, livraisons le matin.',
            ]
        );

        $c2 = Client::updateOrCreate(
            ['name' => 'Hôtel Le Phare'],
            [
                'client_type' => Client::TYPE_HOTEL,
                'city' => 'Oran',
                'address' => 'Corniche Oranaise',
                'stars' => 4,
                'rooms_count' => 120,
                'has_pool' => true,
                'has_restaurant' => true,
                'has_event_hall' => false,
                'contact_name' => 'Nadia Mansouri',
                'phone' => '041 33 10 20',
                'email' => 'direction@lephare-oran.dz',
                'assigned_agent_id' => $sara?->id,
                'status' => Client::STATUS_ACTIF,
            ]
        );

        $c3 = Client::updateOrCreate(
            ['name' => 'SARL Atlas Textile'],
            [
                'client_type' => Client::TYPE_ENTREPRISE,
                'city' => 'Tlemcen',
                'address' => 'Zone Industrielle',
                'contact_name' => 'Mourad Khelifi',
                'phone' => '043 27 71 00',
                'email' => 'contact@atlastextile.dz',
                'assigned_agent_id' => $sara?->id,
                'status' => Client::STATUS_POTENTIEL,
            ]
        );

        $c4 = Client::updateOrCreate(
            ['name' => 'Hôtel Cirta Palace'],
            [
                'client_type' => Client::TYPE_HOTEL,
                'city' => 'Constantine',
                'address' => '1 Av. Rahmani Achour',
                'stars' => 5,
                'rooms_count' => 180,
                'has_pool' => true,
                'has_restaurant' => true,
                'has_event_hall' => true,
                'contact_name' => 'Samir Bouzid',
                'phone' => '031 92 45 10',
                'email' => 'achats@cirtapalace.dz',
                'assigned_agent_id' => $karim?->id,
                'status' => Client::STATUS_ACTIF,
            ]
        );

        $c5 = Client::updateOrCreate(
            ['name' => 'Résidence Les Oliviers'],
            [
                'client_type' => Client::TYPE_HOTEL,
                'city' => 'Béjaïa',
                'address' => 'Route de Gouraya',
                'stars' => 3,
                'rooms_count' => 64,
                'has_pool' => false,
                'has_restaurant' => true,
                'has_event_hall' => false,
                'contact_name' => 'Amel Haddad',
                'phone' => '034 11 22 33',
                'email' => 'amel@lesoliviers.dz',
                'assigned_agent_id' => $karim?->id,
                'status' => Client::STATUS_POTENTIEL,
            ]
        );

        $c6 = Client::updateOrCreate(
            ['name' => 'Clinique El Azhar'],
            [
                'client_type' => Client::TYPE_AUTRE,
                'city' => 'Alger',
                'address' => 'Dely Ibrahim',
                'contact_name' => 'Dr. Yacine',
                'phone' => '023 30 40 50',
                'email' => 'logistique@elazhar.dz',
                'assigned_agent_id' => $lina?->id,
                'status' => Client::STATUS_ACTIF,
            ]
        );

        Client::updateOrCreate(
            ['name' => 'Ancien Hôtel du Port'],
            [
                'client_type' => Client::TYPE_HOTEL,
                'city' => 'Annaba',
                'stars' => 3,
                'rooms_count' => 45,
                'contact_name' => 'Farid Z.',
                'assigned_agent_id' => $lina?->id,
                'status' => Client::STATUS_INACTIF,
            ]
        );

        if (FieldReport::count() === 0 && $sara && $karim && $lina) {
            $r1 = FieldReport::create([
                'number' => 'RAP-001',
                'employee_id' => $sara->id,
                'client_id' => $c1->id,
                'report_date' => now()->subDays(3)->toDateString(),
                'title' => 'Suivi Hôtel El Aurassi',
                'notes' => 'Présentation de la nouvelle collection linge de lit & spa.',
                'status' => FieldReport::STATUS_VALIDE,
                'validated_by' => $admin?->id,
                'validated_at' => now()->subDays(2),
            ]);
            ReportMeeting::create([
                'field_report_id' => $r1->id,
                'client_id' => $c1->id,
                'meeting_at' => now()->subDays(3)->setTime(9, 30),
                'details' => 'Validation des échantillons percale 200x200.',
                'notes' => 'Commande confirmée.',
                'total_income' => 185000,
            ]);
            ReportMeeting::create([
                'field_report_id' => $r1->id,
                'client_id' => $c1->id,
                'meeting_at' => now()->subDays(3)->setTime(15, 0),
                'details' => 'Signature du bon de commande et remise proforma.',
                'notes' => 'Livraison souhaitée semaine prochaine.',
                'total_income' => 95000,
            ]);

            $r2 = FieldReport::create([
                'number' => 'RAP-002',
                'employee_id' => $sara->id,
                'client_id' => $c2->id,
                'report_date' => now()->toDateString(),
                'title' => 'Visite Hôtel Le Phare',
                'notes' => 'Rencontre avec la direction pour le renouvellement saisonnier.',
                'status' => FieldReport::STATUS_A_VALIDER,
            ]);
            ReportMeeting::create([
                'field_report_id' => $r2->id,
                'client_id' => $c2->id,
                'meeting_at' => now()->setTime(10, 0),
                'details' => 'Devis serviettes 500g et peignoirs.',
                'notes' => 'En attente de retour.',
                'total_income' => 120000,
            ]);

            $r3 = FieldReport::create([
                'number' => 'RAP-003',
                'employee_id' => $sara->id,
                'client_id' => $c3->id,
                'report_date' => now()->subDay()->toDateString(),
                'title' => 'Prospection Atlas Textile',
                'notes' => 'Brouillon en cours de rédaction.',
                'status' => FieldReport::STATUS_BROUILLON,
            ]);
            ReportMeeting::create([
                'field_report_id' => $r3->id,
                'client_id' => $c3->id,
                'meeting_at' => now()->subDay()->setTime(11, 0),
                'details' => 'Premier contact commercial.',
                'total_income' => 0,
            ]);

            $r4 = FieldReport::create([
                'number' => 'RAP-004',
                'employee_id' => $karim->id,
                'client_id' => $c4->id,
                'report_date' => now()->toDateString(),
                'title' => 'Tournée Constantine — Cirta Palace',
                'notes' => 'Négociation contrat annuel.',
                'status' => FieldReport::STATUS_A_VALIDER,
            ]);
            ReportMeeting::create([
                'field_report_id' => $r4->id,
                'client_id' => $c4->id,
                'meeting_at' => now()->setTime(14, 0),
                'details' => 'Présentation gamme 5 étoiles.',
                'notes' => 'Très intéressé.',
                'total_income' => 310000,
            ]);

            $r5 = FieldReport::create([
                'number' => 'RAP-005',
                'employee_id' => $karim->id,
                'client_id' => $c5->id,
                'report_date' => now()->subDays(4)->toDateString(),
                'title' => 'Visite Les Oliviers',
                'notes' => 'Manque les détails tarifaires.',
                'status' => FieldReport::STATUS_A_CORRIGER,
                'correction_reason' => 'Merci de préciser le montant total et joindre la proforma.',
            ]);
            ReportMeeting::create([
                'field_report_id' => $r5->id,
                'client_id' => $c5->id,
                'meeting_at' => now()->subDays(4)->setTime(16, 0),
                'details' => 'Évaluation des besoins en draps.',
                'total_income' => 45000,
            ]);

            $r6 = FieldReport::create([
                'number' => 'RAP-006',
                'employee_id' => $lina->id,
                'client_id' => $c6->id,
                'report_date' => now()->addDays(2)->toDateString(),
                'title' => 'RDV Clinique El Azhar',
                'notes' => 'Linge médical et draps blancs.',
                'status' => FieldReport::STATUS_A_VALIDER,
            ]);
            ReportMeeting::create([
                'field_report_id' => $r6->id,
                'client_id' => $c6->id,
                'meeting_at' => now()->addDays(2)->setTime(10, 30),
                'details' => 'Présentation devis linge hospitalier.',
                'total_income' => 140000,
            ]);
        }

        if (ClientReminder::count() === 0) {
            ClientReminder::create([
                'client_id' => $c2->id,
                'user_id' => $sara?->id,
                'remind_at' => now()->toDateString(),
                'note' => 'Relancer pour la commande trimestrielle.',
            ]);
            ClientReminder::create([
                'client_id' => $c4->id,
                'user_id' => $karim?->id,
                'remind_at' => now()->subDay()->toDateString(),
                'note' => 'Confirmer la date de livraison.',
            ]);
            ClientReminder::create([
                'client_id' => $c6->id,
                'user_id' => $lina?->id,
                'remind_at' => now()->addDays(3)->toDateString(),
                'note' => 'Envoyer la facture proforma finale.',
            ]);
        }
    }
}
