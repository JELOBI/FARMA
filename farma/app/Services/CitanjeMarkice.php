<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\OverloadedException;
use Anthropic\Core\Exceptions\PaymentRequiredException;
use Anthropic\Core\Exceptions\RateLimitException;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Čita broj sa ušne markice sa fotografije pomoću Claude modela (vision).
 *
 * Testirano na stvarnim fotografijama: prljave, iskošene i naopako okrenute
 * markice Claude Haiku čita tačno, za ~2–5 s i djelić centa po slici.
 * Rezultat se uvijek provjerava protiv baze (OvcaPretraga) — AI samo predlaže broj.
 */
class CitanjeMarkice
{
    private const UPUTSTVO = <<<'TXT'
        Na fotografiji je ovca sa ušnim markicama. Žuta markica ima službeni broj u obliku
        "BA" + cifre (npr. "BA 4 2 01733669"), a zelena markica (ako postoji) kratak interni broj.
        Okrugle RFID markice sa dugim brojem (npr. 900247…) zanemari.
        Pročitaj brojeve tačno onako kako su otisnuti — markica može biti okrenuta naopako ili iskošena.
        Ako neku cifru ne možeš pouzdano pročitati, postavi siguran na false. Ne nagađaj.
        TXT;

    private const SEMA = [
        'type' => 'object',
        'properties' => [
            'cips'    => ['type' => ['string', 'null'], 'description' => 'Broj sa žute markice bez razmaka, npr. BA4201733669'],
            'interni' => ['type' => ['string', 'null'], 'description' => 'Broj sa zelene markice'],
            'siguran' => ['type' => 'boolean'],
        ],
        'required' => ['cips', 'interni', 'siguran'],
        'additionalProperties' => false,
    ];

    public static function ukljuceno(): bool
    {
        return filled(config('farma.ai_kljuc'));
    }

    /**
     * @return array{cips: ?string, interni: ?string, siguran: bool}
     * @throws RuntimeException poruka je za korisnika (bosanski)
     */
    public function procitaj(string $slika, string $mimeTip): array
    {
        if (!self::ukljuceno()) {
            throw new RuntimeException('AI čitanje nije uključeno (nema API ključa).');
        }
        $this->provjeriDnevniLimit();

        $model  = config('farma.ai_model');
        $client = new Client(
            apiKey: config('farma.ai_kljuc'),
            requestOptions: [
                'transporter' => new GuzzleClient(['timeout' => (float) config('farma.ai_timeout_sekundi')]),
                'maxRetries'  => 1,
            ],
        );

        try {
            $odgovor = $client->messages->create(
                model: $model,
                maxTokens: 2000,
                outputConfig: [
                    'effort' => 'low',
                    'format' => ['type' => 'json_schema', 'schema' => self::SEMA],
                ],
                messages: [[
                    'role'    => 'user',
                    'content' => [
                        ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => $mimeTip, 'data' => base64_encode($slika)]],
                        ['type' => 'text', 'text' => self::UPUTSTVO],
                    ],
                ]],
            );
        } catch (AuthenticationException $e) {
            $this->zabiljeziGresku($e);
            throw new RuntimeException('AI čitanje: neispravan API ključ — javite administratoru.');
        } catch (PaymentRequiredException $e) {
            $this->zabiljeziGresku($e);
            throw new RuntimeException('AI čitanje: nema kredita na Anthropic računu — javite administratoru.');
        } catch (RateLimitException | OverloadedException $e) {
            throw new RuntimeException('AI servis je trenutno zauzet — pokušajte ponovo za par sekundi.');
        } catch (APIStatusException $e) {
            $this->zabiljeziGresku($e);
            throw new RuntimeException('AI čitanje nije uspjelo (' . $e->getType() . ').');
        } catch (APIConnectionException $e) {
            throw new RuntimeException('Nema veze sa AI servisom — provjerite internet i pokušajte ponovo.');
        }

        Log::info('AI markica', [
            'korisnik' => auth()->id(),
            'model'    => $model,
            'ulaz'     => $odgovor->usage->inputTokens,
            'izlaz'    => $odgovor->usage->outputTokens,
        ]);

        if ($odgovor->stopReason !== 'end_turn') {
            // npr. 'refusal' ili 'max_tokens' — ništa pouzdano nije pročitano
            return ['cips' => null, 'interni' => null, 'siguran' => false];
        }

        $json = null;
        foreach ($odgovor->content as $blok) {
            if ($blok->type === 'text') {
                $json = json_decode($blok->text, true);
                break;
            }
        }

        return [
            'cips'    => $this->ocistiCips($json['cips'] ?? null),
            'interni' => $this->ocistiInterni($json['interni'] ?? null),
            'siguran' => (bool) ($json['siguran'] ?? false),
        ];
    }

    private function ocistiCips(?string $cips): ?string
    {
        $c = strtoupper(preg_replace('/[\s\-.]+/', '', (string) $cips));

        return preg_match('/^[A-Z]{0,3}\d{6,14}$/', $c) ? $c : null;
    }

    private function ocistiInterni(?string $broj): ?string
    {
        $b = preg_replace('/\D+/', '', (string) $broj);

        return ($b !== '' && strlen($b) <= 6) ? $b : null;
    }

    private function provjeriDnevniLimit(): void
    {
        $kljuc = 'ai_markica_' . now()->toDateString();
        Cache::add($kljuc, 0, now()->endOfDay());

        if (Cache::increment($kljuc) > config('farma.ai_dnevni_limit')) {
            throw new RuntimeException('Dostignut je dnevni limit AI čitanja — unesite broj ručno.');
        }
    }

    private function zabiljeziGresku(APIStatusException $e): void
    {
        Log::warning('AI markica greška', ['tip' => $e->getType(), 'poruka' => $e->getMessage()]);
    }
}
