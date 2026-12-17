<?php

namespace App\Exports;

use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientsExcelExport
{
    public function download(Request $request): StreamedResponse
    {
        $clients = $this->buildQuery($request)
            ->with('assignedAgent')
            ->withCount('meetings')
            ->orderBy('name')
            ->get();

        $filename = 'clients-' . now()->format('Y-m-d_His') . '.xls';

        return response()->streamDownload(function () use ($clients) {
            echo $this->buildSpreadsheetXml($clients);
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function buildQuery(Request $request): Builder
    {
        $query = Client::query();

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $status = $request->input('status');
        if ($status && in_array($status, Client::STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($type = $request->input('client_type')) {
            $query->where('client_type', $type);
        }

        if ($agentId = $request->input('agent_id')) {
            $query->where('assigned_agent_id', $agentId);
        }

        return $query;
    }

    private function buildSpreadsheetXml($clients): string
    {
        $headers = [
            'ID', 'Nom', 'Type', 'Ville', 'Adresse', 'Étoiles', 'Chambres',
            'Piscine', 'Restaurant', 'Salle des fêtes', 'Contact', 'Téléphone',
            'Email', 'Agent assigné', 'Statut', 'Nb RDV', 'Notes', 'Créé le',
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
            . 'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";
        $xml .= '<Styles>'
            . '<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#0B7A6E" ss:Pattern="Solid"/></Style>'
            . '</Styles>' . "\n";
        $xml .= '<Worksheet ss:Name="Clients"><Table>' . "\n";

        // Header row
        $xml .= '<Row>';
        foreach ($headers as $h) {
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $this->esc($h) . '</Data></Cell>';
        }
        $xml .= "</Row>\n";

        // Data rows
        foreach ($clients as $c) {
            $row = [
                $c->id,
                $c->name,
                $c->client_type,
                $c->city,
                $c->address ?? '',
                $c->stars ?? '',
                $c->rooms_count ?? '',
                $c->has_pool ? 'Oui' : 'Non',
                $c->has_restaurant ? 'Oui' : 'Non',
                $c->has_event_hall ? 'Oui' : 'Non',
                $c->contact_name ?? '',
                $c->phone ?? '',
                $c->email ?? '',
                $c->assignedAgent?->name ?? '',
                $c->status,
                $c->meetings_count,
                $c->notes ?? '',
                $c->created_at?->format('d/m/Y') ?? '',
            ];

            $xml .= '<Row>';
            foreach ($row as $idx => $val) {
                $type = in_array($idx, [0, 5, 6, 15], true) && is_numeric($val) ? 'Number' : 'String';
                $xml .= '<Cell><Data ss:Type="' . $type . '">' . $this->esc((string) $val) . '</Data></Cell>';
            }
            $xml .= "</Row>\n";
        }

        $xml .= '</Table></Worksheet></Workbook>';

        return $xml;
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
