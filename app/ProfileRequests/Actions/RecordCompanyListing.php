<?php

declare(strict_types=1);

namespace App\ProfileRequests\Actions;

use App\Models\Portal\Company;
use App\Models\User;
use App\ProfileRequests\Enums\RequestEventType;
use App\ProfileRequests\Enums\RequestSource;
use App\ProfileRequests\Enums\RequestStatus;
use App\ProfileRequests\Enums\RequestType;
use App\ProfileRequests\Models\ProfileRequest;
use App\ProfileRequests\Models\RequestEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Selbsteintragung einer Firma in die Inbox eintragen (Wunsch von Enes,
 * 07.12.2026).
 *
 * Neue Einträge über /eintragen und den Eintrag-Wizard entstehen inaktiv und
 * wurden bisher nur in der Verwaltung des Portals freigeschaltet. Jetzt
 * stehen sie zusätzlich als Vorgang „Neueintrag" in der zentralen Inbox,
 * wo Enes sie freischaltet ({@see ApproveListing}) oder ablehnt
 * ({@see RejectRequest} — die Firma bleibt dann inaktiv).
 *
 * Gleiches Muster wie {@see RecordClaimRequest}: Status `classified`, weil
 * Portal, Betrieb und Typ strukturiert vorliegen; idempotent über
 * `external_ref` = `listing:<company_id>`. Keine Sofortmeldung: Die Mail an
 * die Administratoren verschickt der {@see \App\Services\NewCompanyNotifier}
 * schon — eine zweite wäre doppelt.
 *
 * Ein Fehler hier darf das Eintragen nie aufhalten: die Firma steht dann
 * trotzdem und ist in der Verwaltung freischaltbar.
 */
class RecordCompanyListing
{
    public function __invoke(Company $company, User $owner, ?int $tenantId = null): ?ProfileRequest
    {
        $tenantId ??= tenant() !== null ? (int) tenant()->getKey() : null;
        $ref = 'listing:'.$company->getKey();

        try {
            $vorhanden = ProfileRequest::query()
                ->where('tenant_id', $tenantId)
                ->where('type', RequestType::LISTING)
                ->where('external_ref', $ref)
                ->first();

            if ($vorhanden instanceof ProfileRequest) {
                return $vorhanden;
            }

            $request = DB::connection((new ProfileRequest)->getConnectionName())->transaction(
                fn (): ProfileRequest => ProfileRequest::create([
                    'tenant_id' => $tenantId,
                    'company_id' => $company->getKey(),
                    'type' => RequestType::LISTING,
                    'source' => RequestSource::SIGNUP,
                    'status' => RequestStatus::CLASSIFIED,
                    'requester_name' => (string) $owner->name,
                    'requester_email' => (string) $owner->email,
                    'message' => $this->message($company),
                    'external_ref' => $ref,
                ])
            );
        } catch (Throwable $e) {
            Log::warning('profile-requests: Neueintrag nicht in die Inbox eingetragen', [
                'company_id' => $company->getKey(),
                'exception' => $e->getMessage(),
            ]);

            return null;
        }

        $request->recordEvent(RequestEventType::NOTE, [
            'note' => 'Neuer Eintrag über die Selbsteintragung. Er ist inaktiv, bis er freigeschaltet wird.',
        ], RequestEvent::ACTOR_REQUESTER);

        return $request;
    }

    /**
     * Die Angaben des Eintrags als lesbarer Text — die Inbox zeigt ihn unter
     * „Originaltext", Claude bekommt ihn beim Antwortentwurf als Zusammenhang.
     */
    private function message(Company $company): string
    {
        $zeilen = array_filter([
            'Neuer Eintrag: '.$company->name,
            trim($company->street.' '.$company->house_no) !== '' ? 'Straße: '.trim($company->street.' '.$company->house_no) : null,
            trim((string) $company->zipcode.' '.(string) ($company->city->name ?? '')) !== '' ? 'Ort: '.trim((string) $company->zipcode.' '.(string) ($company->city->name ?? '')) : null,
            $company->tel ? 'Telefon: '.$company->tel : null,
            $company->email ? 'E-Mail: '.$company->email : null,
            $company->website ? 'Website: '.$company->website : null,
            $company->description ? "Beschreibung:\n".$company->description : null,
        ]);

        return implode("\n", $zeilen);
    }
}
