<?php

declare(strict_types=1);

namespace App\ProfileRequests\Actions;

use App\Models\Portal\Company;
use App\Models\User;
use App\ProfileRequests\Enums\RequestType;
use App\ProfileRequests\Models\ProfileRequest;
use App\ProfileRequests\Support\TenantCompanyResolver;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Neueintrag freischalten ({@see RecordCompanyListing}).
 *
 * Setzt `companies.is_active` im Portal auf true — derselbe Schalter wie in
 * der Verwaltung. Die Freischalt-Mail an den Inhaber verschickt der
 * {@see \App\Observers\CompanyActivationObserver} wie bei jedem anderen
 * Freischaltweg; hier steht deshalb keine eigene.
 *
 * Danach ist der Vorgang erledigt (`applied`). Der Automat lässt das nur aus
 * `verified` zu, deshalb vorher die Handprüfung über
 * {@see ApplyChanges::ensureVerified()} — wer im Panel freischaltet, hat den
 * Eintrag gesehen.
 */
class ApproveListing
{
    public function __construct(
        private readonly TenantCompanyResolver $resolver,
        private readonly ApplyChanges $applyChanges,
    ) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function __invoke(ProfileRequest $request, ?User $actor = null): array
    {
        if ($request->type !== RequestType::LISTING) {
            return ['ok' => false, 'message' => 'Das ist kein Neueintrag.'];
        }

        if (! $request->isOpen()) {
            return ['ok' => false, 'message' => 'Dieser Vorgang ist bereits abgeschlossen.'];
        }

        if ($request->tenant_id === null || $request->company_id === null) {
            return ['ok' => false, 'message' => 'Ohne Portal und Betrieb lässt sich nichts freischalten.'];
        }

        try {
            $name = $this->resolver->runFor((int) $request->tenant_id, function () use ($request): ?string {
                $company = Company::find($request->company_id);

                if ($company === null) {
                    return null;
                }

                if (! $company->is_active) {
                    $company->is_active = true;
                    $company->save();
                }

                return (string) $company->name;
            });
        } catch (Throwable $e) {
            Log::warning('profile-requests: Neueintrag nicht freigeschaltet', [
                'request_id' => $request->id,
                'exception' => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Freischalten ist fehlgeschlagen — Einzelheiten im Log.'];
        }

        if ($name === null) {
            return ['ok' => false, 'message' => 'Der Betrieb ist im Portal nicht (mehr) vorhanden.'];
        }

        $this->applyChanges->ensureVerified($request, $actor);

        $request->apply($actor, [
            'action' => 'listing_activated',
            'company_id' => (int) $request->company_id,
        ]);

        return ['ok' => true, 'message' => "Freigeschaltet: {$name} ist jetzt öffentlich."];
    }
}
